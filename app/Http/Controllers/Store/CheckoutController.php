<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Store\AddToCartRequest;
use App\Http\Requests\Store\CheckoutRequest;
use App\Services\CheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    private const DIRECT_ITEM_SESSION_KEY = 'direct_checkout';

    public function __construct(private CheckoutService $checkoutService) {}

    public function direct(AddToCartRequest $request): RedirectResponse
    {
        session([self::DIRECT_ITEM_SESSION_KEY => [
            'variant_id' => (int) $request->validated('variant_id'),
            'quantity' => (int) $request->validated('quantity'),
        ]]);

        return redirect()->route('checkout.index', ['langsung' => 1]);
    }

    public function index(Request $request): View|RedirectResponse
    {
        $isDirect = $request->boolean('langsung');
        $directItem = $this->directItem($isDirect);

        if ($isDirect && $directItem === null) {
            return redirect()->route('catalog.index');
        }

        $checkout = $this->checkoutService->prepare($request->user(), $directItem);

        if (($checkout['issue'] ?? null) === 'empty') {
            return redirect()->route('cart.index')->with('error', CheckoutService::EMPTY_ERROR);
        }

        if (($checkout['issue'] ?? null) === 'shortage') {
            return $this->redirectForShortage($checkout['shortages'], $isDirect);
        }

        return view('store.checkout', $checkout + [
            'idempotencyKey' => Str::uuid()->toString(),
            'isDirect' => $isDirect,
        ]);
    }

    public function store(CheckoutRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $isDirect = ! empty($validated['langsung']);
        $directItem = $this->directItem($isDirect);

        if ($isDirect && $directItem === null) {
            return redirect()->route('catalog.index');
        }

        $result = $this->checkoutService->placeOrder($request->user(), $validated, $directItem);

        if (isset($result['error'])) {
            return redirect()
                ->route('checkout.index', $isDirect ? ['langsung' => 1] : [])
                ->withInput()
                ->with('error', $result['error']);
        }

        if ($isDirect) {
            session()->forget(self::DIRECT_ITEM_SESSION_KEY);
        }

        return redirect()
            ->route('orders.payment.create', $result['order_number'])
            ->with('success', 'Pesanan '.$result['order_number'].' berhasil dibuat. Stok sudah diamankan untuk Anda.');
    }

    private function directItem(bool $isDirect): ?array
    {
        return $isDirect ? session(self::DIRECT_ITEM_SESSION_KEY) : null;
    }

    private function redirectForShortage(array $shortages, bool $isDirect): RedirectResponse
    {
        if ($isDirect) {
            return back()->with('error', CheckoutService::shortageError($shortages));
        }

        return redirect()->route('cart.index')->with('error', 'Sesuaikan jumlah di keranjang: '.CheckoutService::describeShortages($shortages).'.');
    }
}
