<?php

namespace App\Http\Controllers\Store;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Store\UploadPaymentRequest;
use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderQueryService;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OrderPaymentController extends Controller
{
    public function __construct(
        private OrderQueryService $orderQueryService,
        private PaymentService $paymentService,
    ) {}

    public function create(Order $order): View|RedirectResponse
    {
        if ($order->status !== OrderStatus::AwaitingPayment) {
            return redirect()
                ->route('account.orders.show', $order)
                ->with('info', 'Pesanan ini sudah tidak menunggu pembayaran.');
        }

        return view('store.orders.payment', ['order' => $this->orderQueryService->detail($order)]);
    }

    public function store(UploadPaymentRequest $request, Order $order): RedirectResponse
    {
        $result = $this->paymentService->uploadProof(
            $order,
            (string) $request->validated('sender_name'),
            $request->file('proof'),
        );

        $redirect = redirect()->route('account.orders.show', $order);

        return isset($result['error'])
            ? $redirect->with('error', $result['error'])
            : $redirect->with('success', 'Bukti transfer terkirim. Toko akan mengecek pembayaran Anda.');
    }

    public function showProof(Order $order, Payment $payment): BinaryFileResponse
    {
        $filePath = $this->paymentService->proofFilePath($payment->proof_path) ?? abort(404);

        return response()->file($filePath);
    }
}
