<?php

namespace App\Http\Middleware;

use App\Services\AuthService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsBuyer
{
    public function __construct(private AuthService $authService) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->authService->currentUser()?->isOwner()) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['redirect' => route('owner.dashboard'), 'message' => 'Akun owner tidak bisa belanja.'], 403);
        }

        return redirect()->route('owner.dashboard');
    }
}
