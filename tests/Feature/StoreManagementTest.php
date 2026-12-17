<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\BusinessHour;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\SpecialDate;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\StoreHours;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StoreManagementTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        config(['pedeai.payments.gateway' => 'simulated']);

        StoreSetting::current()->update([
            'timezone' => 'America/Sao_Paulo',
            'manual_mode' => 'auto',
            'closed_until' => null,
            'closed_message' => null,
            'delivery_fee' => 5,
            'min_order' => 0,
        ]);

        $category = Category::create(['name' => 'Lanches', 'slug' => 'lanches']);
        $this->product = Product::create([
            'category_id' => $category->id,
            'name' => 'X-Burger',
            'price' => 20.00,
        ]);
    }

    private function storeStatus(string $dateTime): array
    {
        return app(StoreHours::class)->status(CarbonImmutable::parse($dateTime, 'America/Sao_Paulo'));
    }

    private function setHours(int $weekday, bool $open, ?string $opens = null, ?string $closes = null): void
    {
        BusinessHour::where('weekday', $weekday)->firstOrFail()->update([
            'is_open' => $open,
            'opens_at' => $opens,
            'closes_at' => $closes,
        ]);
    }

    private function makeAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }

    private function orderPayload(): array
    {
        return [
            'customer_name' => 'Maria Souza',
            'customer_phone' => '(88) 98888-7777',
            'street' => 'Rua A',
            'number' => '10',
            'neighborhood' => 'Centro',
            'payment_method' => 'cash',
            'items' => [['product_id' => $this->product->id, 'quantity' => 2]],
        ];
    }

    private function settingsPayload(array $override = []): array
    {
        return array_merge([
            'name' => 'Pizzaria do Zé',
            'description' => 'As melhores pizzas da cidade.',
            'primary_color' => '#1d4ed8',
            'secondary_color' => '#9333ea',
            'address' => 'Rua das Flores, 100',
            'phone' => '(88) 3333-4444',
            'whatsapp' => '(88) 99999-1111',
            'delivery_fee' => '7,50',
            'min_order' => '25',
            'eta_min' => 20,
            'eta_max' => 35,
            'timezone' => 'America/Fortaleza',
        ], $override);
    }

    public function test_schedule_opens_and_closes_the_store(): void
    {
        $this->setHours(1, true, '11:00', '23:00'); // segunda-feira, 14/12/2026

        $before = $this->storeStatus('2026-12-14 10:59');
        $this->assertFalse($before['is_open']);
        $this->assertSame('hoje às 11:00', $before['next_open']);

        $open = $this->storeStatus('2026-12-14 11:00');
        $this->assertTrue($open['is_open']);
        $this->assertSame('23:00', $open['closes_at']);

        $this->assertFalse($this->storeStatus('2026-12-14 23:00')['is_open']);
    }

    public function test_closed_weekday_keeps_the_store_closed(): void
    {
        $this->setHours(0, false); // domingo

        $status = $this->storeStatus('2026-12-13 12:00');

        $this->assertFalse($status['is_open']);
        $this->assertSame('Hoje não abrimos.', $status['message']);
    }

    public function test_hours_that_pass_midnight_are_supported(): void
    {
        $this->setHours(5, true, '18:00', '02:00'); // sexta
        $this->setHours(6, false);                  // sábado fechado

        $this->assertTrue($this->storeStatus('2026-12-12 01:00')['is_open']);   // madrugada de sábado
        $this->assertFalse($this->storeStatus('2026-12-12 03:00')['is_open']);
        $this->assertFalse($this->storeStatus('2026-12-11 17:59')['is_open']);
        $this->assertTrue($this->storeStatus('2026-12-11 18:00')['is_open']);
    }

    public function test_special_dates_override_the_weekly_schedule(): void
    {
        $this->setHours(5, true, '11:00', '23:00'); // sextas: 25/12/2026 e 24/12 é quinta

        SpecialDate::create(['date' => '2026-12-25', 'name' => 'Natal', 'is_open' => false]);
        SpecialDate::create(['date' => '2026-12-24', 'name' => 'Véspera', 'is_open' => true, 'opens_at' => '10:00', 'closes_at' => '14:00']);

        $natal = $this->storeStatus('2026-12-25 12:00');
        $this->assertFalse($natal['is_open']);
        $this->assertStringContainsString('Natal', $natal['message']);

        $this->assertTrue($this->storeStatus('2026-12-24 13:00')['is_open']);
        $this->assertFalse($this->storeStatus('2026-12-24 15:00')['is_open']);
    }

    public function test_manual_modes_and_temporary_closing_override_the_schedule(): void
    {
        $this->setHours(1, true, '11:00', '23:00');
        $settings = StoreSetting::current();

        $settings->update(['manual_mode' => 'closed', 'closed_message' => 'Falta de gás']);
        $closed = $this->storeStatus('2026-12-14 12:00');
        $this->assertFalse($closed['is_open']);
        $this->assertSame('Falta de gás', $closed['message']);

        $settings->update(['manual_mode' => 'open']);
        $this->assertTrue($this->storeStatus('2026-12-14 03:00')['is_open']);

        $settings->update([
            'manual_mode' => 'auto',
            'closed_until' => Carbon::parse('2026-12-14 13:00', 'America/Sao_Paulo'),
            'closed_message' => 'Reposição de estoque',
        ]);
        $this->assertFalse($this->storeStatus('2026-12-14 12:00')['is_open']);
        $this->assertTrue($this->storeStatus('2026-12-14 13:01')['is_open']);
    }

    public function test_toggle_button_closes_and_reopens_the_store(): void
    {
        $this->actingAs($this->makeAdmin());

        $this->post(route('admin.store.toggle'))->assertRedirect();
        $this->assertSame('closed', StoreSetting::current()->manual_mode);
        $this->assertFalse(app(StoreHours::class)->status()['is_open']);

        // Os horários mandam abrir (24 h): volta ao automático
        $this->post(route('admin.store.toggle'))->assertRedirect();
        $this->assertSame('auto', StoreSetting::current()->manual_mode);
        $this->assertTrue(app(StoreHours::class)->status()['is_open']);
    }

    public function test_orders_are_blocked_when_the_store_is_closed_but_the_menu_is_visible(): void
    {
        StoreSetting::current()->update(['manual_mode' => 'closed', 'closed_message' => 'Voltamos amanhã']);

        $this->postJson(route('orders.store'), $this->orderPayload())
            ->assertStatus(422)
            ->assertJsonFragment(['message' => 'A loja está fechada no momento. Voltamos amanhã.']);

        $this->assertSame(0, Order::count());

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('X-Burger')
            ->assertSee('Loja fechada');
    }

    public function test_orders_placed_before_closing_keep_working(): void
    {
        $this->postJson(route('orders.store'), $this->orderPayload())->assertCreated();

        StoreSetting::current()->update(['manual_mode' => 'closed']);

        $order = Order::firstOrFail();
        $order->transitionTo(OrderStatus::Preparing);

        $this->get($order->tracking_url)->assertOk();
        $this->getJson(route('tracking.status', $order->tracking_token))
            ->assertOk()
            ->assertJsonPath('status', 'preparing');
    }

    public function test_minimum_order_is_enforced_by_the_backend(): void
    {
        StoreSetting::current()->update(['min_order' => 100]);

        $this->postJson(route('orders.store'), $this->orderPayload())->assertStatus(422);
        $this->assertSame(0, Order::count());

        StoreSetting::current()->update(['min_order' => 40]); // subtotal = 2 x 20

        $this->postJson(route('orders.store'), $this->orderPayload())->assertCreated();
    }

    public function test_delivery_fee_comes_from_the_store_settings(): void
    {
        StoreSetting::current()->update(['delivery_fee' => 9]);

        $this->postJson(route('checkout.quote'), [
            'items' => [['product_id' => $this->product->id, 'quantity' => 1]],
        ])->assertOk()->assertJsonPath('delivery_fee', 9)->assertJsonPath('total', 29);
    }

    public function test_admin_updates_settings_and_the_customer_page_reflects_them(): void
    {
        $this->actingAs($this->makeAdmin())
            ->put(route('admin.store.settings.update'), $this->settingsPayload())
            ->assertRedirect(route('admin.store.settings'));

        $settings = StoreSetting::current();

        $this->assertSame('Pizzaria do Zé', $settings->name);
        $this->assertSame('5588999991111', $settings->whatsapp);
        $this->assertEquals('7.50', $settings->delivery_fee);
        $this->assertSame('America/Fortaleza', $settings->timezone);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Pizzaria do Zé')
            ->assertSee('--color-orange-600: #1d4ed8', false)
            ->assertSee('Entrega em 20–35 min')
            ->assertSee('Pedido mínimo R$ 25,00');
    }

    public function test_invalid_data_and_images_are_rejected(): void
    {
        $this->actingAs($this->makeAdmin());

        $this->put(route('admin.store.settings.update'), $this->settingsPayload(['primary_color' => 'vermelho']))
            ->assertSessionHasErrors('primary_color');

        $this->put(route('admin.store.settings.update'), $this->settingsPayload(['eta_min' => 40, 'eta_max' => 20]))
            ->assertSessionHasErrors('eta_max');

        $this->put(route('admin.store.settings.update'), $this->settingsPayload([
            'logo' => UploadedFile::fake()->create('logo.png', 10, 'image/png'), // não é uma imagem de verdade
        ]))->assertSessionHasErrors('logo');

        $this->put(route('admin.store.settings.update'), $this->settingsPayload([
            'cover' => UploadedFile::fake()->createWithContent('capa.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'),
        ]))->assertSessionHasErrors('cover');
    }

    public function test_valid_logo_is_stored_with_a_random_name(): void
    {
        if (! function_exists('imagecreatetruecolor')) {
            $this->markTestSkipped('A extensão GD não está instalada.');
        }

        Storage::fake('public');

        $this->actingAs($this->makeAdmin())
            ->put(route('admin.store.settings.update'), $this->settingsPayload([
                'logo' => UploadedFile::fake()->image('meu-logo.png', 300, 300),
            ]))
            ->assertSessionHasNoErrors();

        $path = StoreSetting::current()->logo_path;

        $this->assertNotNull($path);
        $this->assertStringNotContainsString('meu-logo', $path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_admin_pages_require_an_admin(): void
    {
        $this->get(route('admin.store.settings'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.store.hours'))->assertRedirect(route('admin.login'));

        $this->actingAs(User::factory()->create())
            ->get(route('admin.store.settings'))
            ->assertForbidden();

        $this->actingAs(User::factory()->create())
            ->post(route('admin.store.toggle'))
            ->assertForbidden();
    }

    public function test_public_status_endpoint(): void
    {
        $this->getJson(route('store.status'))
            ->assertOk()
            ->assertJsonStructure(['is_open', 'mode', 'message', 'next_open', 'closes_at']);
    }
}
