<?php

namespace Tests\Feature;

use App\Data\DemoStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StoreFlowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        app(DemoStore::class)->reset();
    }

    public function test_public_pages_render_cleanly(): void
    {
        $this->get('/')->assertOk()->assertSee('TB Sumber Jaya')->assertSee('Semen Portland Komposit 50 kg');
        $this->get('/produk')->assertOk()->assertSee('Katalog');
        $this->get('/produk?q=Granit')->assertOk()->assertSee('Granit Lantai Abu Matte 60 x 60 cm');
        $this->get('/produk?q=tidakada999')->assertOk()->assertSee('Produk tidak ditemukan');
        $this->get('/produk/semen-portland-50kg')->assertOk()->assertSee('Rp 65.000');
        $this->get('/kontak')->assertOk()->assertSee('Zona Pengiriman Satu Kota');
        $this->get('/privasi')->assertOk()->assertSee('Kebijakan Privasi');
        $this->get('/login')->assertOk()->assertSee('Masuk');
        $this->get('/register')->assertOk()->assertSee('Daftar Akun');
    }

    public function test_guest_is_redirected_to_login_when_adding_to_cart_and_returns_after_login(): void
    {
        $response = $this->from('/produk/semen-portland-50kg')->post('/keranjang', [
            'product_id' => 1,
            'quantity' => 2,
        ]);

        $response->assertRedirect('/login');

        $login = $this->post('/login', [
            'identifier' => 'user',
            'password' => 'user',
        ]);

        $login->assertRedirect('/produk/semen-portland-50kg');
    }

    public function test_buyer_full_checkout_payment_and_cancel_restores_stock(): void
    {
        Storage::fake('local');

        $this->post('/login', [
            'identifier' => 'user',
            'password' => 'user',
        ])->assertRedirect('/produk');

        $this->post('/keranjang', [
            'product_id' => 1,
            'quantity' => 3,
        ])->assertSessionHas('success');

        $this->get('/keranjang')->assertOk()->assertSee('Semen Portland Komposit 50 kg')->assertSee('195.000');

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
            'password' => 'rahasia',
            'password_confirmation' => 'rahasia',
        ])->assertRedirect('/produk');

        $data = app(DemoStore::class)->read();
        $rinaOrderNumber = $data['orders'][0]['order_number'];

        $this->get('/akun/pesanan/'.$rinaOrderNumber)->assertForbidden();

        $this->post('/logout')->assertRedirect('/');

        $this->post('/login', [
            'identifier' => 'admin',
            'password' => 'admin',
        ])->assertRedirect('/owner');

        $this->get('/owner')->assertOk()->assertSee('Pak Hendra');
    }
}
