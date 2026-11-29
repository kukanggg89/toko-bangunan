<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Store\LoginRequest;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(private AuthService $authService) {}

    public function create(): View
    {
        return view('store.auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $user = $request->authenticate($this->authService);

        if ($user->isOwner()) {
            $request->session()->forget('url.intended');

            return redirect()->route('owner.dashboard');
        }

        return redirect()
            ->intended(route('catalog.index'))
            ->with('success', 'Selamat datang, '.$user->name.'.');
    }

    public function destroy(): RedirectResponse
    {
        $this->authService->logout();

        return redirect()->route('home')->with('success', 'Anda telah keluar dari akun.');
    }
}
