<?php

namespace Tests\Feature;

use App\Enums\DeliveryStatus;
use App\Enums\OrderStatus;
use App\Models\Delivery;
use App\Models\DeliveryPerson;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeliveryFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function makeCourier(string $name = 'Carlos Silva', bool $approved = true, bool $available = true): DeliveryPerson
    {
        $user = User::factory()->create(['name' => $name]);

        return DeliveryPerson::create([
            'user_id' => $user->id,
            'phone' => '88999990000',
            'vehicle_type' => 'moto',
            'is_available' => $available,
            'is_approved' => $approved,
        ]);
    }

    private function makeOrder(OrderStatus $status = OrderStatus::Preparing): Order
    {
        $order = Order::create([
            'customer_name' => 'Maria Souza',
            'customer_phone' => '88988887777',
            'customer_address' => 'Rua Secreta, 10 - Centro',
            'payment_method' => 'cash',
            'status' => $status,
            'subtotal' => 24.90,
            'delivery_fee' => 5.00,
            'total' => 29.90,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => null,
            'product_name' => 'X-Burger',
            'unit_price' => 24.90,
            'quantity' => 1,
            'total' => 24.90,
        ]);

        return $order;
    }

    private function makeAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }

    public function test_guest_is_redirected_to_courier_login(): void
    {
        $this->get(route('courier.dashboard'))->assertRedirect(route('courier.login'));
    }

    public function test_unapproved_courier_cannot_access_panel(): void
    {
        $courier = $this->makeCourier(approved: false);

        $this->actingAs($courier->user)
            ->get(route('courier.dashboard'))
            ->assertRedirect(route('courier.login'));
    }

    public function test_only_preparing_orders_can_be_published(): void
    {
        $order = $this->makeOrder(OrderStatus::Pending);

        $this->expectException(DomainException::class);

        Delivery::publish($order);
    }

    public function test_full_delivery_flow_updates_order_and_timestamps(): void
    {
        $courier = $this->makeCourier();
        $order = $this->makeOrder();
        $delivery = Delivery::publish($order);

        // Aceitar
        $this->actingAs($courier->user)
            ->post(route('courier.deliveries.accept', $delivery))
            ->assertSessionHasNoErrors();

        $delivery->refresh();
        $this->assertSame(DeliveryStatus::Accepted, $delivery->status);
        $this->assertEquals($courier->id, $delivery->delivery_person_id);
        $this->assertNotNull($delivery->accepted_at);

        // Retirar: o pedido sai para entrega
        $this->actingAs($courier->user)
            ->post(route('courier.deliveries.pickup', $delivery))
            ->assertSessionHasNoErrors();

        $delivery->refresh();
        $this->assertSame(DeliveryStatus::PickedUp, $delivery->status);
        $this->assertNotNull($delivery->picked_up_at);
        $this->assertSame(OrderStatus::OutForDelivery, $order->fresh()->status);

        // Concluir: o pedido é entregue
        $this->actingAs($courier->user)
            ->post(route('courier.deliveries.complete', $delivery))
            ->assertSessionHasNoErrors();

        $delivery->refresh();
        $this->assertSame(DeliveryStatus::Delivered, $delivery->status);
        $this->assertNotNull($delivery->delivered_at);
        $this->assertSame(OrderStatus::Delivered, $order->fresh()->status);

        // O histórico do pedido registra quem mudou
        $history = $order->histories()->where('to_status', 'delivered')->first();
        $this->assertEquals($courier->user_id, $history->changed_by);
    }

    public function test_second_courier_cannot_accept_the_same_delivery(): void
    {
        $first = $this->makeCourier('Carlos Silva');
        $second = $this->makeCourier('Ana Lima');
        $delivery = Delivery::publish($this->makeOrder());

        $this->actingAs($first->user)->post(route('courier.deliveries.accept', $delivery));

        $this->actingAs($second->user)
            ->post(route('courier.deliveries.accept', $delivery))
            ->assertSessionHasErrors('delivery');

        $this->assertEquals($first->id, $delivery->fresh()->delivery_person_id);
    }

    public function test_unavailable_courier_cannot_accept(): void
    {
        $courier = $this->makeCourier(available: false);
        $delivery = Delivery::publish($this->makeOrder());

        $this->actingAs($courier->user)
            ->post(route('courier.deliveries.accept', $delivery))
            ->assertSessionHasErrors('delivery');

        $this->assertNull($delivery->fresh()->delivery_person_id);
    }

    public function test_courier_cannot_modify_another_couriers_delivery(): void
    {
        $owner = $this->makeCourier('Carlos Silva');
        $intruder = $this->makeCourier('Ana Lima');
        $delivery = Delivery::publish($this->makeOrder());

        $this->actingAs($owner->user)->post(route('courier.deliveries.accept', $delivery));

        $this->actingAs($intruder->user)
            ->post(route('courier.deliveries.pickup', $delivery))
            ->assertForbidden();

        $this->actingAs($intruder->user)
            ->post(route('courier.deliveries.complete', $delivery))
            ->assertForbidden();
    }

    public function test_available_list_hides_customer_personal_data(): void
    {
        $courier = $this->makeCourier();
        $order = $this->makeOrder();
        Delivery::publish($order);

        $this->actingAs($courier->user)
            ->get(route('courier.dashboard'))
            ->assertOk()
            ->assertSee('Pedido #'.$order->id)
            ->assertSee('Centro')
            ->assertDontSee('Rua Secreta')
            ->assertDontSee('Maria')
            ->assertDontSee('88988887777');
    }

    public function test_admin_cannot_force_status_while_delivery_is_active(): void
    {
        $admin = $this->makeAdmin();
        $order = $this->makeOrder();
        Delivery::publish($order);

        $this->actingAs($admin)
            ->patch(route('admin.orders.status', $order), ['status' => 'out_for_delivery'])
            ->assertSessionHasErrors('status');

        $this->assertSame(OrderStatus::Preparing, $order->fresh()->status);
    }

    public function test_cancelling_order_cancels_the_active_delivery(): void
    {
        $order = $this->makeOrder();
        $delivery = Delivery::publish($order);

        $order->transitionTo(OrderStatus::Cancelled, 'Cliente desistiu');

        $this->assertSame(DeliveryStatus::Cancelled, $delivery->fresh()->status);
    }

    public function test_tracking_page_shows_courier_first_name_without_personal_data(): void
    {
        $courier = $this->makeCourier('Carlos Silva');
        $order = $this->makeOrder();
        $delivery = Delivery::publish($order);

        $this->actingAs($courier->user)->post(route('courier.deliveries.accept', $delivery));

        $this->get($order->fresh()->tracking_url)
            ->assertOk()
            ->assertSee('Carlos')
            ->assertDontSee('Silva')
            ->assertDontSee('88999990000')
            ->assertDontSee('88988887777')
            ->assertDontSee('Rua Secreta');
    }
}
