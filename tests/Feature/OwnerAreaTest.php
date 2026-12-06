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

        $this->get('/owner')
            ->assertOk()
            ->assertSee('Omzet bulan ini')
            ->assertSee('Rina Wulandari')
            ->assertSee('Semen Merdeka 50 kg')
            ->assertSee('Habis ± 3 hari')
            ->assertSee('Belum ada penjualan');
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
