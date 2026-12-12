<?php

namespace App\Http\Controllers\Store;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\FulfillmentService;
use App\Services\OrderQueryService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        private OrderQueryService $orderQueryService,
        private OrderService $orderService,
    ) {}

    public function index(Request $request): View
    {
        $statusFilter = OrderStatus::tryFrom((string) $request->query('status', ''));

        return view('store.orders.index', [
            'orders' => $this->orderQueryService->listForUser($request->user()->id, $statusFilter),
            'statusFilter' => $statusFilter?->value ?? '',
        ]);
    }

    public function show(Request $request, Order $order, FulfillmentService $fulfillment): View
    {
        return view('store.orders.show', [
            'order' => $this->orderQueryService->detail($order),
            'isBuyer' => $order->user_id === $request->user()->id,
            'directionsUrl' => $order->isPickup() ? $fulfillment->directionsUrl() : null,
        ]);
    }

    public function cancel(Order $order): RedirectResponse
    {
        $result = $this->orderService->cancelByBuyer($order);

        return $this->backToOrder($order, $result, 'Pesanan dibatalkan dan stok barang sudah dikembalikan.');
    }

    public function confirmReceived(Order $order): RedirectResponse
    {
        $result = $this->orderService->confirmReceived($order);

        return $this->backToOrder($order, $result, 'Terima kasih. Pesanan ditandai selesai.');
    }

    public function reorder(Order $order): RedirectResponse
    {
        $result = $this->orderService->reorderToCart($order);

        if ($result['added'] === []) {
            return redirect()
                ->route('account.orders.show', $order)
                ->with('error', 'Semua barang di pesanan ini sedang habis atau tidak dijual lagi.');
        }

        $message = count($result['added']).' barang masuk lagi ke keranjang.';
        if ($result['skipped'] !== []) {
            $message .= ' Dilewati karena habis: '.implode(', ', $result['skipped']).'.';
        }

        return redirect()->route('cart.index')->with('success', $message);
    }

    private function backToOrder(Order $order, array $result, string $successMessage): RedirectResponse
    {
        $redirect = redirect()->route('account.orders.show', $order);

        return isset($result['error'])
            ? $redirect->with('error', $result['error'])
            : $redirect->with('success', $successMessage);
    }
}
