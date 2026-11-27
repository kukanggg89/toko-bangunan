<?php

namespace App\Http\Controllers\Store;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Store\UploadPaymentRequest;
use App\Services\AuthService;
use App\Services\OrderQueryService;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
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
        $statusFilter = trim((string) $request->query('status', ''));

        return view('store.orders', [
            'orders' => $this->orderQueryService->listForUser($this->authService->currentUserId(), $statusFilter),
            'statusFilter' => $statusFilter,
        ]);
    }

    public function show(string $orderNumber): View
    {
        return view('store.order-detail', $this->authorizedDetail($orderNumber));
    }

    public function payment(string $orderNumber): View|RedirectResponse
    {
        $detail = $this->authorizedDetail($orderNumber);

        if ($detail['order']['status'] !== OrderStatus::AwaitingPayment->value) {
            return redirect()
                ->route('account.orders.show', $orderNumber)
                ->with('info', 'Status pesanan saat ini bukan Menunggu Pembayaran.');
        }

        return view('store.payment', $detail);
    }

    public function uploadPayment(UploadPaymentRequest $request, string $orderNumber): RedirectResponse
    {
        $result = $this->paymentService->uploadProof(
            $orderNumber,
            $this->authService->currentUserId(),
            (string) $request->validated('sender_name'),
            $request->file('proof'),
        );

        return $this->backToOrder($orderNumber, $result, 'Bukti transfer berhasil diunggah. Pesanan menunggu konfirmasi pemilik toko.');
    }

    public function viewProof(string $orderNumber, int $paymentId): BinaryFileResponse
    {
        $payment = collect($this->authorizedDetail($orderNumber)['payments'])->firstWhere('id', $paymentId);
        $proofPath = $payment['proof_path'] ?? null;

        abort_if(empty($proofPath) || ! Storage::disk('local')->exists($proofPath), 404);

        return response()->file(Storage::disk('local')->path($proofPath));
    }

    public function cancel(string $orderNumber): RedirectResponse
    {
        $result = $this->orderService->cancelByBuyer($orderNumber, $this->authService->currentUserId());

        return $this->backToOrder($orderNumber, $result, 'Pesanan dibatalkan dan stok produk sudah dikembalikan otomatis.');
    }

    public function confirmReceived(string $orderNumber): RedirectResponse
    {
        $result = $this->orderService->confirmReceivedByBuyer($orderNumber, $this->authService->currentUserId());

        return $this->backToOrder($orderNumber, $result, 'Terima kasih. Pesanan ditandai selesai.');
    }

    public function reorder(string $orderNumber): RedirectResponse
    {
        $result = $this->orderService->reorderToCart($orderNumber, $this->authService->currentUserId());

        if (isset($result['error'])) {
            return redirect()->route('account.orders.index')->with('error', $result['error']);
        }

        if ($result['added'] < 1) {
            return redirect()->route('account.orders.show', $orderNumber)->with('error', 'Semua produk pada pesanan tersebut sedang habis atau nonaktif.');
        }

        $message = "{$result['added']} produk dimasukkan kembali ke keranjang.";
        if ($result['skipped'] !== []) {
            $message .= ' Sebagian dilewati karena habis: '.implode(', ', $result['skipped']).'.';
        }

        return redirect()->route('cart.index')->with('success', $message);
    }

    private function authorizedDetail(string $orderNumber): array
    {
        $detail = $this->orderQueryService->findDetail($orderNumber) ?? abort(404);
        $user = $this->authService->currentUser();

        abort_unless(
            $this->authService->isOwner($user) || (int) $detail['order']['user_id'] === (int) $user['id'],
            403,
        );

        return $detail;
    }

    private function backToOrder(string $orderNumber, array $result, string $successMessage): RedirectResponse
    {
        $redirect = redirect()->route('account.orders.show', $orderNumber);

        return isset($result['error'])
            ? $redirect->with('error', $result['error'])
            : $redirect->with('success', $successMessage);
    }
}
