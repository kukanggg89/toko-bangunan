<?php

namespace App\Http\Middleware;

use App\Services\AuthService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsOwner
{
    public function __construct(private AuthService $authService) {}

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($this->authService->currentUser()?->isOwner(), 404);

        return $next($request);
    }
}
