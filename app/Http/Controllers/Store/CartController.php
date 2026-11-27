<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Store\AddToCartRequest;
use App\Http\Requests\Store\UpdateCartRequest;
use App\Services\AuthService;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(
        private AuthService $authService,
        private CartService $cartService,
    ) {}

    public function index(): View
    {
        return view('store.cart', $this->cartService->summaryFor($this->authService->currentUserId()));
    }

    public function store(AddToCartRequest $request): RedirectResponse|JsonResponse
    {
        $result = $this->cartService->add(
            $this->authService->currentUserId(),
            (int) $request->validated('product_id'),
            (int) $request->validated('quantity'),
        );

        if (isset($result['error'])) {
            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $result['error']], 422)
                : back()->with('error', $result['error']);
        }

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'message' => 'Masuk ke keranjang.', 'cart_count' => $result['cart_count']])
            : back()->with('success', 'Masuk ke keranjang.');
    }

    public function update(UpdateCartRequest $request, int $id): RedirectResponse|JsonResponse
    {
        $result = $this->cartService->updateQuantity($this->authService->currentUserId(), $id, (int) $request->validated('quantity'));

        if (isset($result['error'])) {
            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $result['error']], 422)
                : redirect()->route('cart.index')->with('error', $result['error']);
        }

        return $request->expectsJson()
            ? response()->json($result)
            : redirect()->route('cart.index');
    }

    public function destroy(int $id): RedirectResponse
    {
        $removed = $this->cartService->remove($this->authService->currentUserId(), $id);

        if ($removed === null) {
            return redirect()->route('cart.index');
        }

        return redirect()->route('cart.index')->with('cart_removed', [
            'product_id' => (int) $removed['product_id'],
            'quantity' => (int) $removed['quantity'],
        ]);
    }
}
