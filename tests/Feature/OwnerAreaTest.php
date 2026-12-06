<?php

namespace Tests\Feature;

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
        }
    }
}
