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
        if ($this->authService->currentUser() !== null) {
            return $next($request);
        }

        $intendedUrl = $request->isMethod('GET') ? $request->fullUrl() : $this->sameHostReferer($request);
        if ($intendedUrl !== null) {
            $request->session()->put('url.intended', $intendedUrl);
        }

        $message = 'Masuk dulu untuk melanjutkan.';

        if ($request->expectsJson()) {
            $request->session()->flash('info', 'Masuk dulu untuk menambahkan produk ke keranjang.');

            return response()->json(['redirect' => route('login'), 'message' => $message], 401);
        }

        return redirect()->route('login')->with('info', $message);
    }

    private function sameHostReferer(Request $request): ?string
    {
        $referer = $request->headers->get('referer');
        if ($referer === null) {
            return null;
        }

        $url = url($referer);

        return parse_url($url, PHP_URL_HOST) === $request->getHost() ? $url : null;
    }
}
