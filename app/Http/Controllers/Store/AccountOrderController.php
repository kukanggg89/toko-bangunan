<?php

namespace App\Http\Controllers\Store;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Store\UploadPaymentRequest;
use App\Models\Order;
use App\Services\AuthService;
use App\Services\OrderQueryService;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AccountOrderController extends Controller
{
    public function __construct(
        private AuthService $authService,
        private OrderQueryService $orderQueryService,
        private OrderService $orderService,
        private PaymentService $paymentService,
    ) {}

    public function index(Request $request): View
    {
        $statusFilter = OrderStatus::tryFrom((string) $request->query('status', ''));

        return view('store.orders', [
            'orders' => $this->orderQueryService->listForUser($this->authService->currentUserId(), $statusFilter),
            'statusFilter' => $statusFilter?->value ?? '',
        ]);
    }

    public function show(string $orderNumber): View
    {
        $order = $this->orderQueryService->detail($this->viewableOrder($orderNumber));

        return view('store.order-detail', [
            'order' => $order,
            'isBuyer' => $order->user_id === $this->authService->currentUserId(),
        ]);
    }

    public function payment(string $orderNumber): View|RedirectResponse
    {
        $order = $this->orderQueryService->detail($this->buyerOrder($orderNumber));

        if ($order->status !== OrderStatus::AwaitingPayment) {
            return redirect()
                ->route('account.orders.show', $orderNumber)
                ->with('info', 'Pesanan ini sudah tidak menunggu pembayaran.');
        }

        return view('store.payment', ['order' => $order]);
    }

    public function uploadPayment(UploadPaymentRequest $request, string $orderNumber): RedirectResponse
    {
        $result = $this->paymentService->uploadProof(
            $this->buyerOrder($orderNumber),
            (string) $request->validated('sender_name'),
            $request->file('proof'),
        );

        return $this->backToOrder($orderNumber, $result, 'Bukti transfer terkirim. Toko akan mengecek pembayaran Anda.');
    }

    public function viewProof(string $orderNumber, int $paymentId): BinaryFileResponse
    {
        $payment = $this->viewableOrder($orderNumber)->payments()->findOrFail($paymentId);
        $filePath = $this->paymentService->proofFilePath($payment->proof_path) ?? abort(404);

        return response()->file($filePath);
    }

    public function cancel(string $orderNumber): RedirectResponse
    {
        $result = $this->orderService->cancelByBuyer($this->buyerOrder($orderNumber));

        return $this->backToOrder($orderNumber, $result, 'Pesanan dibatalkan dan stok barang sudah dikembalikan.');
    }

    public function confirmReceived(string $orderNumber): RedirectResponse
    {
        $result = $this->orderService->confirmReceived($this->buyerOrder($orderNumber));

        return $this->backToOrder($orderNumber, $result, 'Terima kasih. Pesanan ditandai selesai.');
    }

    public function reorder(string $orderNumber): RedirectResponse
    {
        $result = $this->orderService->reorderToCart($this->buyerOrder($orderNumber));

        if ($result['added'] === []) {
            return redirect()
                ->route('account.orders.show', $orderNumber)
                ->with('error', 'Semua barang di pesanan ini sedang habis atau tidak dijual lagi.');
        }

        $message = count($result['added']).' barang masuk lagi ke keranjang.';
        if ($result['skipped'] !== []) {
            $message .= ' Dilewati karena habis: '.implode(', ', $result['skipped']).'.';
        }

        return redirect()->route('cart.index')->with('success', $message);
    }

    private function viewableOrder(string $orderNumber): Order
    {
        $order = Order::where('order_number', $orderNumber)->firstOrFail();

        abort_unless(
            $order->user_id === $this->authService->currentUserId() || $this->authService->isOwner(),
            404,
        );

        return $order;
    }

    private function buyerOrder(string $orderNumber): Order
    {
        return Order::where('order_number', $orderNumber)
            ->where('user_id', $this->authService->currentUserId())
            ->firstOrFail();
    }

    private function backToOrder(string $orderNumber, array $result, string $successMessage): RedirectResponse
    {
        $redirect = redirect()->route('account.orders.show', $orderNumber);

        return isset($result['error'])
            ? $redirect->with('error', $result['error'])
            : $redirect->with('success', $successMessage);
    }
}
