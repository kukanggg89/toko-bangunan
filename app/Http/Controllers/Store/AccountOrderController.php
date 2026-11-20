<?php

namespace App\Http\Controllers\Store;

use App\Data\DemoStore;
use App\Http\Controllers\Controller;
use App\Http\Requests\Store\UploadPaymentRequest;
use App\Services\AuthService;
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
        private DemoStore $store,
        private AuthService $auth,
        private OrderService $orderService,
        private PaymentService $paymentService,
    ) {}

    public function index(Request $request): View
    {
        $this->orderService->expireOverdueOrders();
        $user = $this->auth->currentUser();
        $data = $this->store->read();

        $statusFilter = trim((string) $request->query('status', ''));
        $productsById = [];
        foreach ($data['products'] as $product) {
            $productsById[(int) $product['id']] = $product;
        }

        $itemsByOrder = [];
        foreach ($data['order_items'] as $item) {
            $item['image'] = $productsById[(int) $item['product_id']]['image'] ?? null;
            $itemsByOrder[(int) $item['order_id']][] = $item;
        }

        $orders = [];
        foreach ($data['orders'] as $order) {
            if ((int) $order['user_id'] !== (int) $user['id']) {
                continue;
            }
            if ($statusFilter !== '' && $order['status'] !== $statusFilter) {
                continue;
            }
            $order['items'] = $itemsByOrder[(int) $order['id']] ?? [];
            $orders[] = $order;
        }

        usort($orders, fn (array $a, array $b): int => strcmp((string) $b['created_at'], (string) $a['created_at']));

        return view('store.orders', [
            'orders' => $orders,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function show(string $nomor): View
    {
        $this->orderService->expireOverdueOrders();
        $bundle = $this->loadAuthorizedOrder($nomor);

        return view('store.order-detail', $bundle);
    }

    public function payment(string $nomor): View|RedirectResponse
    {
        $this->orderService->expireOverdueOrders();
        $bundle = $this->loadAuthorizedOrder($nomor);

        if ($bundle['order']['status'] !== 'menunggu_pembayaran') {
            return redirect()
                ->route('account.orders.show', $nomor)
                ->with('info', 'Status pesanan saat ini bukan Menunggu Pembayaran.');
        }

        return view('store.payment', $bundle);
    }

    public function uploadPayment(UploadPaymentRequest $request, string $nomor): RedirectResponse
    {
        $user = $this->auth->currentUser();
        $result = $this->paymentService->uploadProof(
            $nomor,
            (int) $user['id'],
            (string) $request->validated('sender_name'),
            $request->file('proof'),
        );

        if (isset($result['error'])) {
            return redirect()->route('account.orders.show', $nomor)->with('error', $result['error']);
        }

        return redirect()
            ->route('account.orders.show', $nomor)
            ->with('success', 'Bukti transfer berhasil diunggah. Pesanan menunggu konfirmasi pemilik toko.');
    }

    public function viewProof(string $nomor, int $paymentId): BinaryFileResponse
    {
        $bundle = $this->loadAuthorizedOrder($nomor);

        $payment = null;
        foreach ($bundle['payments'] as $candidate) {
            if ((int) $candidate['id'] === $paymentId) {
                $payment = $candidate;
                break;
            }
        }

        if ($payment === null || empty($payment['proof_path']) || ! Storage::disk('local')->exists($payment['proof_path'])) {
            abort(404);
        }

        return response()->file(Storage::disk('local')->path($payment['proof_path']));
    }

    public function cancel(string $nomor): RedirectResponse
    {
        $user = $this->auth->currentUser();
        $result = $this->orderService->cancelByBuyer($nomor, (int) $user['id']);

        if (isset($result['error'])) {
            return redirect()->route('account.orders.show', $nomor)->with('error', $result['error']);
        }

        return redirect()
            ->route('account.orders.show', $nomor)
            ->with('success', 'Pesanan dibatalkan dan stok produk sudah dikembalikan otomatis.');
    }

    public function confirmReceived(string $nomor): RedirectResponse
    {
        $user = $this->auth->currentUser();
        $result = $this->orderService->confirmReceivedByBuyer($nomor, (int) $user['id']);

        if (isset($result['error'])) {
            return redirect()->route('account.orders.show', $nomor)->with('error', $result['error']);
        }

        return redirect()
            ->route('account.orders.show', $nomor)
            ->with('success', 'Terima kasih. Pesanan ditandai selesai.');
    }

    public function reorder(string $nomor): RedirectResponse
    {
        $user = $this->auth->currentUser();
        $result = $this->orderService->reorderToCart($nomor, (int) $user['id']);

        if (isset($result['error'])) {
            return redirect()->route('account.orders.index')->with('error', $result['error']);
        }

        if ($result['added'] < 1) {
            return redirect()->route('account.orders.show', $nomor)->with('error', 'Semua produk pada pesanan tersebut sedang habis atau nonaktif.');
        }

        $message = "{$result['added']} produk dimasukkan kembali ke keranjang.";
        if ($result['skipped'] !== []) {
            $message .= ' Sebagian dilewati karena habis: '.implode(', ', $result['skipped']).'.';
        }

        return redirect()->route('cart.index')->with('success', $message);
    }

    private function loadAuthorizedOrder(string $nomor): array
    {
        $user = $this->auth->currentUser();
        $data = $this->store->read();

        $order = null;
        foreach ($data['orders'] as $candidate) {
            if ($candidate['order_number'] === $nomor) {
                $order = $candidate;
                break;
            }
        }

        if ($order === null) {
            abort(404);
        }

        $isOwner = ($user['role'] ?? null) === 'owner';
        if (! $isOwner && (int) $order['user_id'] !== (int) $user['id']) {
            abort(403);
        }

        $orderId = (int) $order['id'];
        $items = array_values(array_filter(
            $data['order_items'],
            fn (array $item): bool => (int) $item['order_id'] === $orderId,
        ));

        $productsById = [];
        foreach ($data['products'] as $product) {
            $productsById[(int) $product['id']] = $product;
        }
        foreach ($items as &$item) {
            $item['image'] = $productsById[(int) $item['product_id']]['image'] ?? null;
            $item['slug'] = $productsById[(int) $item['product_id']]['slug'] ?? null;
        }
        unset($item);

        $payments = array_values(array_filter(
            $data['payments'],
            fn (array $p): bool => (int) $p['order_id'] === $orderId,
        ));
        usort($payments, fn (array $a, array $b): int => strcmp((string) $b['created_at'], (string) $a['created_at']));

        $shipment = null;
        foreach ($data['shipments'] as $candidate) {
            if ((int) $candidate['order_id'] === $orderId) {
                $shipment = $candidate;
                break;
            }
        }

        $logs = array_values(array_filter(
            $data['order_status_logs'],
            fn (array $log): bool => (int) $log['order_id'] === $orderId,
        ));
        usort($logs, fn (array $a, array $b): int => strcmp((string) $b['created_at'], (string) $a['created_at']));

        return [
            'order' => $order,
            'items' => $items,
            'payments' => $payments,
            'shipment' => $shipment,
            'logs' => $logs,
        ];
    }
}
