<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Store\AddToCartRequest;
use App\Http\Requests\Store\UpdateCartRequest;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    private const ADDED_MESSAGE = 'Masuk ke keranjang.';

    public function __construct(private CartService $cartService) {}

    public function index(Request $request): View
    {
        return view('store.checkout.cart', $this->cartService->summaryFor($request->user()->id));
    }

    public function store(AddToCartRequest $request): RedirectResponse|JsonResponse
    {
        $result = $this->cartService->add(
            $request->user()->id,
            (int) $request->validated('variant_id'),
            (int) $request->validated('quantity'),
        );

        if (isset($result['error'])) {
            return $this->failed($request, $result['error'], back());
        }

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'message' => self::ADDED_MESSAGE, 'cart_count' => $result['cart_count']])
            : back()->with('success', self::ADDED_MESSAGE);
    }

    public function update(UpdateCartRequest $request, int $id): RedirectResponse|JsonResponse
    {
        $result = $this->cartService->updateQuantity($request->user()->id, $id, (int) $request->validated('quantity'));

        if (isset($result['error'])) {
            return $this->failed($request, $result['error'], redirect()->route('cart.index'));
        }

        return $request->expectsJson()
            ? response()->json($result)
            : redirect()->route('cart.index');
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $removed = $this->cartService->remove($request->user()->id, $id);

        if ($removed === null) {
            return redirect()->route('cart.index');
        }

        return redirect()->route('cart.index')->with('cart_removed', [
            'variant_id' => $removed['variant_id'],
            'quantity' => (int) $removed['quantity'],
        ]);
    }

    private function failed(Request $request, string $message, RedirectResponse $redirect): RedirectResponse|JsonResponse
    {
        return $request->expectsJson()
            ? response()->json(['ok' => false, 'message' => $message], 422)
            : $redirect->with('error', $message);
    }
}
