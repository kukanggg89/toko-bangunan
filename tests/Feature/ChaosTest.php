<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ChaosTest extends TestCase
{
    public function test_database_outage_shows_friendly_error_page(): void
    {
        config([
            'app.debug' => false,
            'database.connections.mariadb.port' => 1,
            'session.driver' => 'array',
            'cache.default' => 'array',
        ]);
        DB::purge('mariadb');

        $this->get('/')
            ->assertStatus(500)
            ->assertSee('Terjadi gangguan')
            ->assertSee('Kembali ke Beranda');
    }
}
