<?php

namespace Tests\Feature;

use App\Data\DemoStore;
use App\Models\Address;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\FulfillmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StoreFlowTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        app(DemoStore::class)->reset();
    }

    public function test_public_pages_render_cleanly(): void
    {
        $this->get('/')->assertOk()->assertSee('TB Sumber Jaya')->assertSee('Kayu Meranti');
        $this->get('/produk')->assertOk()->assertSee('Katalog');
        $this->get('/produk?q=Gresik')->assertOk()->assertSee('Semen')->assertSee('Rp 50.000')->assertDontSee('Kayu Meranti');
        $this->get('/produk?q=tidakada999')->assertOk()->assertSee('Produk tidak ditemukan');
        $this->get('/produk/semen')->assertOk()->assertSee('Rp 50.000');
        $this->get('/kontak')->assertOk()->assertSee('Ongkos Kirim per Jarak');
        $this->get('/privasi')->assertOk()->assertSee('Kebijakan Privasi');
        $this->get('/login')->assertOk()->assertSee('Masuk');
        $this->get('/register')->assertOk()->assertSee('Buat akun');
    }

    public function test_catalog_shows_one_card_per_product_and_only_sellable_variants(): void
    {
        $catalog = $this->get('/produk')->assertOk();
        $this->assertSame(1, substr_count($catalog->getContent(), '/produk/semen"'));

        $gresik = ProductVariant::whereHas('brand', fn ($query) => $query->where('name', 'Gresik'))->firstOrFail();
        $this->get('/produk/semen?varian='.$gresik->id)
            ->assertOk()
            ->assertSee('Gresik')
            ->assertSee('Dynamix')
            ->assertSee('Merdeka')
            ->assertSee('Rp 61.000');

        $this->get('/produk/besi-beton')->assertOk()->assertSee('10 mm')->assertDontSee('Tanpa Merek');

        ProductVariant::whereHas('brand', fn ($query) => $query->where('name', 'Dynamix'))->update(['is_active' => false]);
        $this->get('/produk/semen')->assertOk()->assertDontSee('Dynamix');

        $this->get('/produk/tidak-ada')->assertNotFound();
    }

    public function test_direct_checkout_orders_only_that_product_and_keeps_cart(): void
    {
        $gresik = $this->variantOf('Semen', 'Gresik');
        $merdeka = $this->variantOf('Semen', 'Merdeka');
        $pickupDate = array_key_first(app(FulfillmentService::class)->pickupDates());
        $this->post('/login', ['email' => 'user@mail.com', 'password' => 'user']);
        $this->post('/keranjang', ['variant_id' => $gresik->id, 'quantity' => 2]);
        $stockBefore = ProductVariant::withStock()->find($merdeka->id)->availableStock();

        $this->post('/checkout/langsung', ['variant_id' => $merdeka->id, 'quantity' => 3])
            ->assertRedirect('/checkout?langsung=1');

        $this->get('/checkout?langsung=1')
            ->assertOk()
            ->assertSee('Merdeka')
            ->assertDontSee('Gresik')
            ->assertSee('Kembali ke produk');

        $this->post('/checkout', [
            'fulfillment_method' => 'pickup',
            'pickup_name' => 'Pak Udin',
            'pickup_phone' => '0812-0000-1111',
            'pickup_date' => $pickupDate,
            'idempotency_key' => 'test-direct-001',
            'langsung' => 1,
        ])->assertRedirect();

        $order = Order::sole();
        $this->assertMatchesRegularExpression('/^TB-\d{8}-0001$/', $order->order_number);
        $this->assertSame('pickup', $order->fulfillment_method);
        $this->assertSame('Pak Udin', $order->recipient_name);
        $this->assertSame(0, $order->shipping_fee);
        $this->assertSame($pickupDate, $order->pickup_date->toDateString());
        $this->assertSame(3, $order->items()->sole()->quantity);
        $this->assertSame('awaiting_payment', $order->statusLogs()->sole()->status);
        $this->assertSame($stockBefore - 3, ProductVariant::withStock()->find($merdeka->id)->availableStock());
        $this->assertSame(2, CartItem::sole()->quantity);
        $this->assertNull(session('direct_checkout'));
    }

    public function test_cart_checkout_delivers_by_distance_saves_address_and_clears_cart(): void
    {
        $gresik = $this->variantOf('Semen', 'Gresik');
        $this->post('/login', ['email' => 'user@mail.com', 'password' => 'user']);
        $this->post('/keranjang', ['variant_id' => $gresik->id, 'quantity' => 2]);

        $this->get('/checkout')->assertOk()->assertSee('Jl. Cendana Blok B No. 7')->assertSee('Gratis ongkir');

        $payload = [
            'fulfillment_method' => 'delivery',
            'saved_address_id' => 'new',
            'recipient_name' => 'Rina Kusuma',
            'recipient_phone' => '0813-8821-4402',
            'street' => 'Jl. Proyek Baru No. 3, Beji',
            'latitude' => -6.33176,
            'longitude' => 106.83512,
            'address_label' => 'Proyek Beji',
            'idempotency_key' => 'test-delivery-001',
        ];
        $this->post('/checkout', $payload)->assertRedirect();
        $this->post('/checkout', $payload)->assertRedirect();

        $order = Order::sole();
        $this->assertSame('delivery', $order->fulfillment_method);
        $this->assertSame(20000, $order->shipping_fee);
        $this->assertEqualsWithDelta(8.0, (float) $order->shipping_distance_km, 0.05);
        $this->assertSame(-2, StockMovement::where('order_id', $order->id)->sole()->quantity);
        $this->assertSame(0, CartItem::count());
        $this->assertTrue(Address::where('label', 'Proyek Beji')->where('is_default', false)->exists());
    }

    public function test_checkout_rejects_far_address_and_closed_pickup_day(): void
    {
        $this->post('/login', ['email' => 'user@mail.com', 'password' => 'user']);
        $this->post('/keranjang', ['variant_id' => $this->variantOf('Semen', 'Gresik')->id, 'quantity' => 1]);

        $this->post('/checkout', [
            'fulfillment_method' => 'delivery',
            'saved_address_id' => 'new',
            'recipient_name' => 'Rina Kusuma',
            'recipient_phone' => '0813-8821-4402',
            'street' => 'Jl. Jauh Sekali No. 1, Jakarta',
            'latitude' => -6.2,
            'longitude' => 106.83512,
            'idempotency_key' => 'test-far-001',
        ])->assertSessionHas('error');

        $this->post('/checkout', [
            'fulfillment_method' => 'pickup',
            'pickup_name' => 'Rina Kusuma',
            'pickup_phone' => '0813-8821-4402',
            'pickup_date' => Carbon::today(FulfillmentService::TIMEZONE)->next(Carbon::SUNDAY)->toDateString(),
            'idempotency_key' => 'test-sunday-001',
        ])->assertSessionHasErrors('pickup_date');

        $this->assertSame(0, Order::count());
        $this->assertSame(1, Address::count());
        $this->assertSame(1, CartItem::count());
    }

    public function test_guest_is_redirected_to_login_when_adding_to_cart_and_returns_after_login(): void
    {
        $response = $this->from('/produk/semen')->post('/keranjang', [
            'product_id' => 1,
            'quantity' => 2,
        ]);

        $response->assertRedirect('/login');

        $login = $this->post('/login', [
            'email' => 'user@mail.com',
            'password' => 'user',
        ]);

        $login->assertRedirect('/produk/semen');
    }

    public function test_removed_cart_item_can_be_restored(): void
    {
        $gresik = $this->variantOf('Semen', 'Gresik');
        $this->post('/login', ['email' => 'user@mail.com', 'password' => 'user']);
        $this->post('/keranjang', ['variant_id' => $gresik->id, 'quantity' => 3]);
        $item = CartItem::sole();

        $this->delete("/keranjang/{$item->id}")
            ->assertSessionHas('cart_removed', ['variant_id' => $gresik->id, 'quantity' => 3]);
        $this->assertSame(0, CartItem::count());

        $this->get('/keranjang')->assertSee('Urungkan');
        $this->post('/keranjang', ['variant_id' => $gresik->id, 'quantity' => 3]);
        $this->assertSame(3, CartItem::sole()->quantity);
    }

    public function test_cart_rejects_overstock_and_skips_inactive_variants(): void
    {
        $gresik = $this->variantOf('Semen', 'Gresik');
        $merdeka = $this->variantOf('Semen', 'Merdeka');
        $this->post('/login', ['email' => 'user@mail.com', 'password' => 'user']);

        $this->post('/keranjang', ['variant_id' => $gresik->id, 'quantity' => 101])->assertSessionHas('error');
        $this->post('/keranjang', ['variant_id' => $gresik->id, 'quantity' => 2]);
        $this->post('/keranjang', ['variant_id' => $merdeka->id, 'quantity' => 1]);

        $merdeka->update(['is_active' => false]);

        $this->get('/keranjang')
            ->assertOk()
            ->assertSee('Tidak tersedia')
            ->assertSee('Rp 122.000');

        $this->post('/keranjang', ['variant_id' => $merdeka->id, 'quantity' => 1])->assertSessionHas('error');
    }

    public function test_buyer_full_checkout_payment_and_cancel_restores_stock(): void
    {
        $this->markTestSkipped('Pembayaran dan pembatalan masih membaca data JSON, dipindah ke database di langkah 7.');

        Storage::fake('local');

        $this->post('/login', [
            'email' => 'user@mail.com',
            'password' => 'user',
        ])->assertRedirect('/produk');

        $this->post('/keranjang', [
            'product_id' => 1,
            'quantity' => 3,
        ])->assertSessionHas('success');

        $this->get('/keranjang')->assertOk()->assertSee('Semen Portland')->assertSee('Semen Gresik / 50 kg')->assertSee('195.000');

        $checkout = $this->post('/checkout', [
            'recipient_name' => 'Rina Kusuma',
            'recipient_phone' => '0813-8821-4402',
            'shipping_zone_id' => 2,
            'street' => 'Jl. Cendana Blok B, Kec. Timur',
            'address_notes' => 'Gerbang abu',
            'note' => 'Kirim pagi',
            'idempotency_key' => 'test-idem-001',
        ]);

        $checkout->assertRedirect();
        $paymentUrl = $checkout->headers->get('Location');
        $this->assertStringContainsString('/bayar', (string) $paymentUrl);

        $afterCheckout = app(DemoStore::class)->read();
        $semen = collect($afterCheckout['products'])->firstWhere('id', 1);
        $this->assertSame(137, (int) $semen['stock']);

        $order = end($afterCheckout['orders']);
        $orderNumber = $order['order_number'];

        $this->get('/pesanan/'.$orderNumber.'/bayar')->assertOk()->assertSee('235.000');

        $this->post('/akun/pesanan/'.$orderNumber.'/batalkan')->assertRedirect('/akun/pesanan/'.$orderNumber);

        $afterCancel = app(DemoStore::class)->read();
        $semenAfterCancel = collect($afterCancel['products'])->firstWhere('id', 1);
        $this->assertSame(140, (int) $semenAfterCancel['stock']);

        $this->post('/keranjang', ['product_id' => 2, 'quantity' => 10]);
        $checkout2 = $this->post('/checkout', [
            'recipient_name' => 'Rina Kusuma',
            'recipient_phone' => '0813-8821-4402',
            'shipping_zone_id' => 1,
            'street' => 'Jl. Cendana Blok B, Kec. Pusat Kota',
            'idempotency_key' => 'test-idem-002',
        ]);
        $data2 = app(DemoStore::class)->read();
        $order2 = end($data2['orders']);

        $file = UploadedFile::fake()->image('bukti.jpg', 400, 400);
        $this->post('/pesanan/'.$order2['order_number'].'/bayar', [
            'sender_name' => 'Rina Kusuma',
            'proof' => $file,
        ])->assertRedirect('/akun/pesanan/'.$order2['order_number']);

        $this->get('/akun/pesanan/'.$order2['order_number'])
            ->assertOk()
            ->assertSee('Menunggu Konfirmasi');
    }

    public function test_buyer_cannot_view_another_users_order_and_owner_login_redirects_to_owner(): void
    {
        $this->post('/register', [
            'name' => 'Budi Pembeli',
            'email' => 'budi@contoh.example',
            'phone' => '081299998888',
            'password' => 'Rahasia#1',
            'password_confirmation' => 'Rahasia#1',
        ])->assertRedirect('/produk');

        $data = app(DemoStore::class)->read();
        $rinaOrderNumber = $data['orders'][0]['order_number'];

        $this->get('/akun/pesanan/'.$rinaOrderNumber)->assertForbidden();

        $this->post('/logout')->assertRedirect('/');

        $this->post('/login', [
            'email' => 'admin@mail.com',
            'password' => 'admin',
        ])->assertRedirect('/owner');

        $this->get('/owner')->assertOk()->assertSee('Pak Hendra');
    }

    public function test_login_rejects_wrong_password_and_inactive_account(): void
    {
        $this->post('/login', ['email' => 'user@mail.com', 'password' => 'salah'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        User::where('email', 'user@mail.com')->update(['is_active' => false]);

        $this->post('/login', ['email' => 'user@mail.com', 'password' => 'user'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_register_requires_strong_password_and_unique_email(): void
    {
        $this->post('/register', [
            'name' => 'Sari',
            'email' => 'sari@contoh.example',
            'phone' => '081277776666',
            'password' => 'lemah123',
            'password_confirmation' => 'lemah123',
        ])->assertSessionHasErrors('password');

        $this->post('/register', [
            'name' => 'Rina Lain',
            'email' => 'USER@mail.com',
            'phone' => '081277776666',
            'password' => 'Rahasia#1',
            'password_confirmation' => 'Rahasia#1',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    private function variantOf(string $product, string $brand): ProductVariant
    {
        return ProductVariant::whereRelation('product', 'name', $product)
            ->whereRelation('brand', 'name', $brand)
            ->sole();
    }
}
