<?php

namespace App\Http\Middleware;

use App\Services\AuthService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsLoggedIn
{
    public function __construct(private AuthService $authService) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->authService->currentUser() === null) {
            if ($request->isMethod('GET')) {
                $request->session()->put('url.intended', $request->fullUrl());
            } elseif ($request->headers->get('referer')) {
                $request->session()->put('url.intended', $request->headers->get('referer'));
            }

            if ($request->expectsJson()) {
                $request->session()->flash('info', 'Masuk dulu untuk menambahkan produk ke keranjang.');

                return response()->json([
                    'redirect' => route('login'),
                    'message' => 'Masuk terlebih dahulu untuk melanjutkan.',
                ], 401);
            }

            return redirect()
                ->route('login')
                ->with('info', 'Masuk dulu untuk menambahkan produk ke keranjang.');
        }

        return $next($request);
    }
}
