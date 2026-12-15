<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordIsChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->isOwner() || ! $user->must_change_password) {
            return $next($request);
        }

        if ($request->routeIs('account.profile.edit', 'account.profile.password', 'logout')) {
            return $next($request);
        }

        $message = 'Ganti kata sandi sementara dari pemilik toko dulu sebelum lanjut.';

        if ($request->expectsJson()) {
            return response()->json(['redirect' => route('account.profile.edit'), 'message' => $message], 403);
        }

        return redirect()->route('account.profile.edit')->with('error', $message);
    }
}
