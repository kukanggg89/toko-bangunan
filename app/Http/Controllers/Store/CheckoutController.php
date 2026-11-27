<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Store\AddToCartRequest;
use App\Http\Requests\Store\CheckoutRequest;
use App\Services\AuthService;
use App\Services\CheckoutService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    private const DIRECT_CHECKOUT_SESSION_KEY = 'direct_checkout';

    public function __construct(
        private AuthService $authService,
        private CheckoutService $checkoutService,
        private OrderService $orderService,
    ) {}

    public function direct(AddToCartRequest $request): RedirectResponse
    {
        session([self::DIRECT_CHECKOUT_SESSION_KEY => [
            'product_id' => (int) $request->validated('product_id'),
            'quantity' => (int) $request->validated('quantity'),
        ]]);

        return redirect()->route('checkout.index', ['langsung' => 1]);
    }

    public function index(Request $request): View|RedirectResponse
    {
        $isDirect = $request->boolean('langsung');
        $directItem = $isDirect ? session(self::DIRECT_CHECKOUT_SESSION_KEY) : null;

        if ($isDirect && $directItem === null) {
            return redirect()->route('catalog.index');
        }

        $checkout = $this->checkoutService->prepare($this->authService->currentUserId(), $directItem);

        if (($checkout['issue'] ?? null) === 'empty') {
            return redirect()->route('cart.index')->with('error', 'Tambahkan minimal satu produk sebelum checkout.');
        }

        if (($checkout['issue'] ?? null) === 'shortage') {
            return $this->redirectForShortage($checkout['shortages'], $directItem !== null);
        }

        return view('store.checkout', $checkout + [
            'defaultAddress' => $checkout['addresses'][0] ?? null,
            'idempotencyKey' => Str::uuid()->toString(),
            'isDirect' => $directItem !== null,
        ]);
    }

    public function store(CheckoutRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $isDirect = ! empty($validated['langsung']);
        $directItem = $isDirect ? session(self::DIRECT_CHECKOUT_SESSION_KEY) : null;

        if ($isDirect && $directItem === null) {
            return redirect()->route('catalog.index');
        }

        $result = $this->orderService->createFromCart(
            $this->authService->currentUserId(),
            $validated,
            (string) $validated['idempotency_key'],
            $directItem,
        );

        if (isset($result['error'])) {
            return redirect()
                ->route('checkout.index', $isDirect ? ['langsung' => 1] : [])
                ->withInput()
                ->with('error', $result['error']);
        }

        if ($isDirect) {
            session()->forget(self::DIRECT_CHECKOUT_SESSION_KEY);
        }

        return redirect()
            ->route('orders.payment', $result['order_number'])
            ->with('success', 'Pesanan '.$result['order_number'].' berhasil dibuat. Stok sudah diamankan untuk Anda.');
    }

    private function redirectForShortage(array $shortages, bool $isDirect): RedirectResponse
    {
        $details = implode(', ', array_map(
            fn (array $row): string => "{$row['name']} tersisa {$row['available']} {$row['unit']}",
            $shortages,
        ));

        if ($isDirect) {
            return back()->with('error', 'Stok tidak mencukupi: '.$details.'.');
        }

        return redirect()->route('cart.index')->with('error', 'Sesuaikan jumlah di keranjang: '.$details.'.');
    }
}
