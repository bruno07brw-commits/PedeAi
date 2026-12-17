<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\StoreSetting;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PaymentCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        config([
            'pedeai.delivery_fee' => 5.0,
            'pedeai.payments.gateway' => 'simulated',
            'pedeai.payments.allow_simulation' => true,
        ]);

        StoreSetting::current()->update([
            'delivery_fee' => 5,
            'min_order' => 0,
            'manual_mode' => 'auto',
            'closed_until' => null,
        ]);

        $category = Category::create(['name' => 'Lanches', 'slug' => 'lanches']);
        $this->product = Product::create([
            'category_id' => $category->id,
            'name' => 'X-Burger',
            'price' => 20.00,
        ]);
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'customer_name' => 'Maria Souza',
            'customer_phone' => '(88) 98888-7777',
            'street' => 'Rua A',
            'number' => '10',
            'neighborhood' => 'Centro',
            'payment_method' => 'cash',
            'items' => [['product_id' => $this->product->id, 'quantity' => 2]],
        ], $override);
    }

    private function cardPayload(string $number = '4242 4242 4242 4242', array $override = []): array
    {
        return $this->payload(array_merge([
            'payment_method' => 'credit_card',
            'card' => [
                'number' => $number,
                'name' => 'MARIA SOUZA',
                'expiry' => '12/'.now()->addYears(2)->format('y'),
                'cvv' => '737',
            ],
        ], $override));
    }

    private function makeCoupon(array $attributes = []): Coupon
    {
        return Coupon::create(array_merge([
            'code' => 'PROMO10',
            'type' => 'percent',
            'value' => 10,
            'min_order' => 0,
            'per_customer_limit' => 1,
            'is_active' => true,
        ], $attributes));
    }

    public function test_totals_are_calculated_by_the_backend(): void
    {
        $this->makeCoupon();

        // Subtotal 40 - 10% (4) + taxa 5 = 41. Valores enviados pelo navegador são ignorados.
        $this->postJson(route('checkout.quote'), [
            'items' => [['product_id' => $this->product->id, 'quantity' => 2]],
            'coupon_code' => 'promo10',
            'total' => 1,
            'discount' => 999,
        ])
            ->assertOk()
            ->assertJsonPath('subtotal', 40)
            ->assertJsonPath('discount', 4)
            ->assertJsonPath('delivery_fee', 5)
            ->assertJsonPath('total', 41);
    }

    public function test_invalid_coupons_are_rejected(): void
    {
        $this->makeCoupon(['code' => 'OFF', 'is_active' => false]);
        $this->makeCoupon(['code' => 'EXPIRADO', 'expires_at' => now()->subDay()]);
        $this->makeCoupon(['code' => 'FUTURO', 'starts_at' => now()->addDay()]);
        $this->makeCoupon(['code' => 'CARO', 'min_order' => 100]);

        foreach (['INEXISTENTE', 'OFF', 'EXPIRADO', 'FUTURO', 'CARO'] as $code) {
            $this->postJson(route('checkout.quote'), [
                'items' => [['product_id' => $this->product->id, 'quantity' => 2]],
                'coupon_code' => $code,
            ])->assertStatus(422);
        }
    }

    public function test_usage_limit_and_per_customer_limit_are_enforced(): void
    {
        // Limite total de 1 uso
        $this->makeCoupon(['code' => 'UNICO', 'usage_limit' => 1, 'per_customer_limit' => null]);

        $this->postJson(route('orders.store'), $this->payload(['coupon_code' => 'UNICO']))->assertCreated();

        $this->postJson(route('orders.store'), $this->payload([
            'customer_phone' => '(88) 97777-6666',
            'coupon_code' => 'UNICO',
        ]))->assertStatus(422);

        // Limite de 1 uso por cliente (mesmo telefone)
        $this->makeCoupon(['code' => 'UMPORPESSOA', 'per_customer_limit' => 1]);

        $this->postJson(route('orders.store'), $this->payload([
            'customer_phone' => '(88) 91111-2222',
            'coupon_code' => 'UMPORPESSOA',
        ]))->assertCreated();

        $this->postJson(route('orders.store'), $this->payload([
            'customer_phone' => '(88) 91111-2222',
            'coupon_code' => 'UMPORPESSOA',
        ]))->assertStatus(422);

        $this->postJson(route('orders.store'), $this->payload([
            'customer_phone' => '(88) 93333-4444',
            'coupon_code' => 'UMPORPESSOA',
        ]))->assertCreated();
    }

    public function test_cash_order_with_change_creates_a_pending_payment(): void
    {
        $this->postJson(route('orders.store'), $this->payload([
            'needs_change' => true,
            'change_for' => '50,00',
        ]))->assertCreated();

        $payment = Payment::firstOrFail();

        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertTrue($payment->needs_change);
        $this->assertEquals('45.00', $payment->amount);
        $this->assertEquals('50.00', $payment->change_for);
        $this->assertEquals(5.0, $payment->changeToBring());
        $this->assertEquals('45.00', Order::firstOrFail()->total);
    }

    public function test_change_must_be_greater_than_the_total(): void
    {
        $this->postJson(route('orders.store'), $this->payload([
            'needs_change' => true,
            'change_for' => '40',
        ]))->assertStatus(422);

        $this->assertSame(0, Order::count());
    }

    public function test_approved_card_is_paid_and_stores_no_sensitive_data(): void
    {
        $this->postJson(route('orders.store'), $this->cardPayload())->assertCreated();

        $payment = Payment::firstOrFail();

        $this->assertSame(PaymentStatus::Approved, $payment->status);
        $this->assertSame('4242', $payment->card_last4);
        $this->assertNotNull($payment->paid_at);

        $dump = json_encode(DB::table('payments')->get()).json_encode(DB::table('orders')->get());
        $this->assertStringNotContainsString('4242424242424242', $dump);
        $this->assertStringNotContainsString('4242 4242 4242 4242', $dump);
        $this->assertFalse(Schema::hasColumn('payments', 'card_number'));
        $this->assertFalse(Schema::hasColumn('payments', 'cvv'));
    }

    public function test_invalid_card_number_is_rejected(): void
    {
        $this->postJson(route('orders.store'), $this->cardPayload('4242 4242 4242 4241'))->assertStatus(422);

        $this->assertSame(0, Order::count());
    }

    public function test_declined_card_cancels_the_order_and_releases_the_coupon(): void
    {
        $coupon = $this->makeCoupon();

        $this->postJson(route('orders.store'), $this->cardPayload('4000 0000 0000 0002', ['coupon_code' => 'PROMO10']))
            ->assertStatus(422)
            ->assertJson(['payment_declined' => true]);

        $this->assertSame(OrderStatus::Cancelled, Order::firstOrFail()->status);
        $this->assertSame(PaymentStatus::Declined, Payment::firstOrFail()->status);
        $this->assertSame(0, $coupon->fresh()->used_count);
    }

    public function test_same_idempotency_key_creates_only_one_order(): void
    {
        $payload = $this->payload(['idempotency_key' => 'tentativa-123']);

        $first = $this->postJson(route('orders.store'), $payload)->assertCreated();
        $second = $this->postJson(route('orders.store'), $payload)->assertOk();

        $this->assertSame(1, Order::count());
        $this->assertSame(1, Payment::count());
        $this->assertSame($first->json('order.id'), $second->json('order.id'));
    }

    public function test_pix_order_waits_for_payment_before_it_can_be_accepted(): void
    {
        $this->postJson(route('orders.store'), $this->payload(['payment_method' => 'pix']))->assertCreated();

        $order = Order::firstOrFail();
        $payment = $order->payment;

        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertNotNull($payment->pix_code);

        try {
            $order->transitionTo(OrderStatus::Preparing);
            $this->fail('O pedido não deveria ser aceito antes do pagamento.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('pagamento', $e->getMessage());
        }

        $this->postJson(route('tracking.pay.simulate', $order->tracking_token))->assertOk();

        $order->refresh()->transitionTo(OrderStatus::Preparing);

        $this->assertSame(PaymentStatus::Approved, $payment->fresh()->status);
        $this->assertSame(OrderStatus::Preparing, $order->fresh()->status);
    }

    public function test_cash_payment_is_approved_when_the_order_is_delivered(): void
    {
        $this->postJson(route('orders.store'), $this->payload())->assertCreated();

        $order = Order::firstOrFail();
        $order->transitionTo(OrderStatus::Preparing);
        $order->transitionTo(OrderStatus::OutForDelivery);
        $order->transitionTo(OrderStatus::Delivered);

        $payment = $order->payment->fresh();

        $this->assertSame(PaymentStatus::Approved, $payment->status);
        $this->assertNotNull($payment->paid_at);
    }

    public function test_cancelling_a_paid_order_refunds_it_and_releases_the_coupon(): void
    {
        $coupon = $this->makeCoupon();

        $this->postJson(route('orders.store'), $this->cardPayload('4242 4242 4242 4242', ['coupon_code' => 'PROMO10']))->assertCreated();

        $this->assertSame(1, $coupon->fresh()->used_count);

        $order = Order::firstOrFail();
        $order->transitionTo(OrderStatus::Cancelled, 'Cliente desistiu');

        $payment = $order->payment->fresh();

        $this->assertSame(PaymentStatus::Refunded, $payment->status);
        $this->assertNotNull($payment->refunded_at);
        $this->assertEquals($payment->amount, $payment->refunded_amount);
        $this->assertSame(0, $coupon->fresh()->used_count);
    }
}
