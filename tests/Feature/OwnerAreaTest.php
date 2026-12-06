<?php

namespace Tests\Feature;

use App\Support\OwnerDemoData;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerAreaTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private const PAGES = [
        '/owner' => 'Dashboard',
        '/owner/pesanan' => 'Pesanan',
        '/owner/penjualan' => 'Penjualan Toko',
        '/owner/produk' => 'Produk',
        '/owner/kategori' => 'Kategori',
        '/owner/stok' => 'Stok',
        '/owner/pembeli' => 'Pembeli',
        '/owner/pengaturan' => 'Pengaturan',
    ];

    public function test_guest_is_sent_to_login(): void
    {
        foreach (array_keys(self::PAGES) as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_buyer_cannot_see_owner_pages(): void
    {
        $this->post('/login', ['email' => 'user@mail.com', 'password' => 'user']);

        foreach (array_keys(self::PAGES) as $url) {
            $this->get($url)->assertNotFound();
        }
    }

    public function test_owner_opens_every_menu_page_with_active_item_marked(): void
    {
        $this->post('/login', ['email' => 'admin@mail.com', 'password' => 'admin']);

        foreach (self::PAGES as $url => $title) {
            $html = $this->get($url)->assertOk()->assertSee('<title>'.$title.' |', false)->getContent();

            $this->assertMatchesRegularExpression('/href="'.preg_quote(url($url), '/').'"\s+aria-current="page"/', $html);
            $this->assertSame(2, substr_count($html, 'aria-current="page"'));
            $this->assertStringContainsString('aria-controls="owner-quick-actions"', $html);
        }
    }

    public function test_dashboard_shows_summary_action_queue_and_low_stock(): void
    {
        $this->post('/login', ['email' => 'admin@mail.com', 'password' => 'admin']);
        $now = CarbonImmutable::now();
        $lowStock = OwnerDemoData::lowStock($now);

        $this->assertNotEmpty($lowStock);
        $this->get('/owner')
            ->assertOk()
            ->assertSee('Kategori terlaris')
            ->assertSee('Ringkasan 7 hari')
            ->assertSee(OwnerDemoData::periodSummary($now, 7)['top_products'][0]['name'])
            ->assertSee('status=processing', false)
            ->assertSee($lowStock[0]['name']);
    }

    public function test_dashboard_period_follows_query_and_falls_back_to_seven_days(): void
    {
        $this->post('/login', ['email' => 'admin@mail.com', 'password' => 'admin']);

        $this->get('/owner?periode=30-hari')->assertOk()->assertSee('Ringkasan 30 hari');
        $this->get('/owner?periode=hari-ini')->assertOk()->assertSee('Ringkasan hari ini');
        $this->get('/owner?periode[]=x')->assertOk()->assertSee('Ringkasan 7 hari');
    }

    public function test_owner_opens_detail_and_form_pages(): void
    {
        $this->post('/login', ['email' => 'admin@mail.com', 'password' => 'admin']);
        $now = CarbonImmutable::now();
        $order = OwnerDemoData::orders($now)[0];
        $sale = OwnerDemoData::storeSales($now)[0];
        $buyer = OwnerDemoData::buyers($now)[0];

        $this->get('/owner/pesanan/'.$order['number'])->assertOk()->assertSee($order['buyer']);
        $this->get('/owner/penjualan/'.$sale['number'])->assertOk()->assertSee($sale['number']);
        $this->get('/owner/penjualan/buat')->assertOk()->assertSee('Simpan nota');
        $this->get('/owner/produk/buat')->assertOk()->assertSee('Tambah produk');
        $this->get('/owner/produk/1/ubah')->assertOk()->assertSee('Besi Beton');
        $this->get('/owner/pembeli/'.$buyer['id'])->assertOk()->assertSee($buyer['email']);
        $this->get('/owner/stok?filter=low')->assertOk()->assertSee('Barang masuk');
    }

    public function test_unknown_records_return_not_found(): void
    {
        $this->post('/login', ['email' => 'admin@mail.com', 'password' => 'admin']);

        $this->get('/owner/pesanan/TB-00000000-0000')->assertNotFound();
        $this->get('/owner/pesanan/TB-00000000-0000/bukti')->assertNotFound();
        $this->get('/owner/penjualan/TB-T-00000000-0000')->assertNotFound();
        $this->get('/owner/produk/99999/ubah')->assertNotFound();
        $this->get('/owner/pembeli/1')->assertNotFound();
    }

    public function test_transfer_proof_is_served_as_svg_with_order_total(): void
    {
        $this->post('/login', ['email' => 'admin@mail.com', 'password' => 'admin']);
        $order = collect(OwnerDemoData::orders(CarbonImmutable::now()))->firstWhere('proof', '!=', null);

        $response = $this->get('/owner/pesanan/'.$order['number'].'/bukti')->assertOk();

        $this->assertStringStartsWith('image/svg+xml', $response->headers->get('Content-Type'));
        $this->assertStringContainsString(number_format($order['total'], 0, ',', '.'), $response->getContent());
    }

    public function test_variant_names_do_not_repeat_brand_already_in_product_name(): void
    {
        $names = array_column(OwnerDemoData::variants(), 'name');

        $this->assertContains('Lem Fox', $names);
        $this->assertNotContains('Lem Fox Fox', $names);
    }

    public function test_sales_series_covers_recent_days_and_last_full_months(): void
    {
        $series = OwnerDemoData::salesSeries(CarbonImmutable::parse('2026-12-06 10:00'));

        $this->assertCount(7, $series['7d']['online']);
        $this->assertCount(30, $series['30d']['store']);
        $this->assertCount(12, $series['12m']['online']);
        $this->assertSame('Desember 2025', $series['12m']['titles'][0]);
        $this->assertSame('November 2026', $series['12m']['titles'][11]);
    }
}
