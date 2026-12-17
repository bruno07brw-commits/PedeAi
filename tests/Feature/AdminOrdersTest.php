<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminOrdersTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        config([
            'pedeai.payments.gateway' => 'simulated',
        ]);

        StoreSetting::current()->update([
            'timezone' => 'America/Sao_Paulo',
            'manual_mode' => 'open',
            'closed_until' => null,
            'delivery_fee' => 5,
            'min_order' => 0,
        ]);

        $category = Category::create([
            'name' => 'Lanches',
            'slug' => 'lanches',
        ]);

        $this->product = Product::create([
            'category_id' => $category->id,
            'name' => 'X-Burger',
            'price' => 20.00,
        ]);
    }

    private function makeAdmin(): User
    {
        $admin = User::factory()->create();

        $admin->forceFill([
            'is_admin' => true,
        ])->save();

        return $admin;
    }

    private function createOrder(
        string $name = 'Maria Souza',
        string $phone = '(88) 98888-7777'
    ): Order {
        $this->postJson(route('orders.store'), [
            'customer_name' => $name,
            'customer_phone' => $phone,
            'street' => 'Rua de Teste',
            'number' => '10',
            'neighborhood' => 'Centro',
            'payment_method' => 'cash',
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'quantity' => 2,
                ],
            ],
        ])->assertCreated();

        return Order::query()
            ->latest('id')
            ->firstOrFail();
    }

    public function test_guest_cannot_access_orders(): void
    {
        $this->get(route('admin.orders.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_regular_user_cannot_access_updates(): void
    {
        $this->actingAs(User::factory()->create())
            ->getJson(route('admin.orders.updates'))
            ->assertForbidden();
    }

    public function test_guest_cannot_access_updates(): void
    {
        $response = $this->getJson(
            route('admin.orders.updates')
        );

        $this->assertContains(
            $response->getStatusCode(),
            [302, 401, 403]
        );
    }

    public function test_admin_can_access_orders(): void
    {
        $this->actingAs($this->makeAdmin())
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('Central de pedidos');
    }

    public function test_updates_work_with_empty_database(): void
    {
        $this->actingAs($this->makeAdmin())
            ->getJson(route('admin.orders.updates'))
            ->assertOk()
            ->assertJsonPath('latest_id', 0)
            ->assertJsonPath('new_orders', 0);
    }

    public function test_updates_detect_first_order(): void
    {
        $order = $this->createOrder();

        $this->actingAs($this->makeAdmin())
            ->getJson(route('admin.orders.updates', [
                'after_id' => 0,
            ]))
            ->assertOk()
            ->assertJsonPath('latest_id', $order->id)
            ->assertJsonPath('new_orders', 1);
    }

    public function test_updates_detect_only_new_orders(): void
    {
        $first = $this->createOrder(
            'Maria Souza',
            '(88) 98888-7777'
        );

        $second = $this->createOrder(
            'Joao Silva',
            '(88) 97777-6666'
        );

        $this->actingAs($this->makeAdmin())
            ->getJson(route('admin.orders.updates', [
                'after_id' => $first->id,
            ]))
            ->assertOk()
            ->assertJsonPath('latest_id', $second->id)
            ->assertJsonPath('new_orders', 1);
    }

    public function test_updates_do_not_repeat_old_orders(): void
    {
        $order = $this->createOrder();

        $this->actingAs($this->makeAdmin())
            ->getJson(route('admin.orders.updates', [
                'after_id' => $order->id,
            ]))
            ->assertOk()
            ->assertJsonPath('new_orders', 0);
    }

    public function test_updates_reject_invalid_id(): void
    {
        $this->actingAs($this->makeAdmin())
            ->getJson(route('admin.orders.updates', [
                'after_id' => -1,
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('after_id');
    }

    public function test_admin_can_search_by_customer(): void
    {
        $this->createOrder('Maria Souza');

        $this->createOrder(
            'Joao Silva',
            '(88) 97777-6666'
        );

        $this->actingAs($this->makeAdmin())
            ->get(route('admin.orders.index', [
                'search' => 'Maria',
            ]))
            ->assertOk()
            ->assertSee('Maria Souza')
            ->assertDontSee('Joao Silva');
    }

    public function test_admin_can_search_by_order_number(): void
    {
        $first = $this->createOrder('Maria Souza');

        $this->createOrder(
            'Joao Silva',
            '(88) 97777-6666'
        );

        $this->actingAs($this->makeAdmin())
            ->get(route('admin.orders.index', [
                'search' => '#'.$first->id,
            ]))
            ->assertOk()
            ->assertSee('Maria Souza')
            ->assertDontSee('Joao Silva');
    }

    public function test_admin_can_filter_by_status(): void
    {
        $this->createOrder('Maria Souza');

        $second = $this->createOrder(
            'Joao Silva',
            '(88) 97777-6666'
        );

        $second->transitionTo(OrderStatus::Preparing);

        $this->actingAs($this->makeAdmin())
            ->get(route('admin.orders.index', [
                'status' => 'preparing',
            ]))
            ->assertOk()
            ->assertSee('Joao Silva')
            ->assertDontSee('Maria Souza');
    }

    public function test_admin_can_filter_by_payment(): void
    {
        $this->createOrder();

        $this->actingAs($this->makeAdmin())
            ->get(route('admin.orders.index', [
                'payment' => 'cash',
            ]))
            ->assertOk()
            ->assertSee('Maria Souza');
    }

    public function test_admin_can_filter_by_period(): void
    {
        $old = $this->createOrder('Pedido Antigo');

        $old->forceFill([
            'created_at' => now()->subDays(40),
        ])->save();

        $this->createOrder(
            'Pedido Recente',
            '(88) 97777-6666'
        );

        $this->actingAs($this->makeAdmin())
            ->get(route('admin.orders.index', [
                'period' => '7',
            ]))
            ->assertOk()
            ->assertSee('Pedido Recente')
            ->assertDontSee('Pedido Antigo');
    }

    public function test_admin_can_access_order_details(): void
    {
        $order = $this->createOrder();

        $this->actingAs($this->makeAdmin())
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Maria Souza')
            ->assertSee('X-Burger');
    }
}
