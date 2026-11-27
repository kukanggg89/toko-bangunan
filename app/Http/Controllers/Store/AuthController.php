<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Store\LoginRequest;
use App\Http\Requests\Store\RegisterRequest;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(private AuthService $authService) {}

    public function showLogin(): View|RedirectResponse
    {
        $user = $this->authService->currentUser();
        if ($user !== null) {
            return redirect()->route($this->authService->isOwner($user) ? 'owner.dashboard' : 'catalog.index');
        }

        return view('store.auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $throttleKey = 'login:'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('identifier'))
                ->withErrors(['identifier' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$seconds} detik."]);
        }

        $user = $this->authService->attemptLogin(
            (string) $request->validated('identifier'),
            (string) $request->validated('password'),
        );

        if ($user === null) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withInput($request->only('identifier'))
                ->withErrors(['identifier' => 'Email/username atau kata sandi tidak cocok.']);
        }

        RateLimiter::clear($throttleKey);

        if ($this->authService->isOwner($user)) {
            $request->session()->forget('url.intended');

            return redirect()->route('owner.dashboard');
        }

        $intended = $request->session()->pull('url.intended');
        if (is_string($intended) && $intended !== '') {
            return redirect()->to($intended)->with('success', 'Selamat datang, '.$user['name'].'.');
        }

        return redirect()->route('catalog.index')->with('success', 'Selamat datang, '.$user['name'].'.');
    }

    public function showRegister(): View|RedirectResponse
    {
        if ($this->authService->currentUser() !== null) {
            return redirect()->route('catalog.index');
        }

        return view('store.auth.register');
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $throttleKey = 'register:'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 8)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['email' => "Terlalu banyak percobaan pendaftaran. Coba lagi dalam {$seconds} detik."]);
        }

        RateLimiter::hit($throttleKey, 60);
        $result = $this->authService->registerBuyer($request->validated());

        if (isset($result['error'])) {
            return back()
                ->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['email' => $result['error']]);
        }

        $intended = $request->session()->pull('url.intended');
        if (is_string($intended) && $intended !== '') {
            return redirect()->to($intended)->with('success', 'Akun berhasil dibuat. Anda sudah masuk.');
        }

        return redirect()->route('catalog.index')->with('success', 'Akun berhasil dibuat. Selamat berbelanja.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->authService->logout();

        return redirect()->route('home')->with('success', 'Anda telah keluar dari akun.');
    }
}
