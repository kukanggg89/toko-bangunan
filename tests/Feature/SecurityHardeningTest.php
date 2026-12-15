<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_security_headers_present_on_http_without_hsts(): void
    {
        $response = $this->get('/login')->assertOk();

        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeaderMissing('Strict-Transport-Security');
        $response->assertHeaderMissing('X-Powered-By');

        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        $this->assertStringContainsString('https://tiles.openfreemap.org', $csp);
        $this->assertStringContainsString('https://photon.komoot.io', $csp);
    }

    public function test_hsts_present_on_https(): void
    {
        $this->get('https://localhost/login')
            ->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_seeder_rejects_short_owner_password(): void
    {
        putenv('SEED_OWNER_PASSWORD=pendek');
        $_ENV['SEED_OWNER_PASSWORD'] = 'pendek';
        $_SERVER['SEED_OWNER_PASSWORD'] = 'pendek';

        try {
            (new UserSeeder)->run();
            $this->fail('Seeder harus menolak kata sandi owner yang pendek.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('SEED_OWNER_PASSWORD', $e->getMessage());
            $this->assertStringContainsString('minimal 12 karakter', $e->getMessage());
        } finally {
            putenv('SEED_OWNER_PASSWORD=admin-test-123');
            $_ENV['SEED_OWNER_PASSWORD'] = 'admin-test-123';
            $_SERVER['SEED_OWNER_PASSWORD'] = 'admin-test-123';
        }
    }

    public function test_seeder_rejects_short_buyer_password(): void
    {
        putenv('SEED_BUYER_PASSWORD=pendek');
        $_ENV['SEED_BUYER_PASSWORD'] = 'pendek';
        $_SERVER['SEED_BUYER_PASSWORD'] = 'pendek';

        try {
            (new UserSeeder)->run();
            $this->fail('Seeder harus menolak kata sandi pembeli yang pendek.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('SEED_BUYER_PASSWORD', $e->getMessage());
            $this->assertStringContainsString('minimal 8 karakter', $e->getMessage());
        } finally {
            putenv('SEED_BUYER_PASSWORD=user-test-123');
            $_ENV['SEED_BUYER_PASSWORD'] = 'user-test-123';
            $_SERVER['SEED_BUYER_PASSWORD'] = 'user-test-123';
        }
    }

    public function test_buyer_must_change_temporary_password_before_continuing(): void
    {
        $buyer = User::where('email', 'user@mail.com')->firstOrFail();
        $buyer->forceFill(['must_change_password' => true])->save();

        $this->post('/login', ['email' => 'user@mail.com', 'password' => 'user-test-123']);

        $this->get('/keranjang')->assertRedirect('/akun/profil');
        $this->get('/produk')->assertRedirect('/akun/profil');
        $this->get('/akun/profil')->assertOk();

        $this->put('/akun/profil/kata-sandi', [
            'current_password' => 'user-test-123',
            'password' => 'Baru#Sandi1',
            'password_confirmation' => 'Baru#Sandi1',
        ])->assertRedirect('/akun/profil');

        $this->assertFalse($buyer->fresh()->must_change_password);
        $this->get('/keranjang')->assertOk();
    }

    public function test_owner_is_not_blocked_by_must_change_password_flag(): void
    {
        $owner = User::where('email', 'admin@mail.com')->firstOrFail();
        $owner->forceFill(['must_change_password' => true])->save();

        $this->post('/login', ['email' => 'admin@mail.com', 'password' => 'admin-test-123'])
            ->assertRedirect('/owner');
        $this->get('/owner')->assertOk();
    }
}
