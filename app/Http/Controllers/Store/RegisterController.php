<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Store\RegisterRequest;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function __construct(private AuthService $authService) {}

    public function create(): View
    {
        return view('store.auth.register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $this->authService->registerBuyer($request->validated());

        return redirect()
            ->intended(route('catalog.index'))
            ->with('success', 'Akun berhasil dibuat. Anda sudah masuk.');
    }
}
