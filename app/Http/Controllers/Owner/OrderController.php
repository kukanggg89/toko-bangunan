<?php

namespace App\Http\Controllers\Owner;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Owner\Concerns\RespondsToOwnerActions;
use App\Http\Requests\Owner\OrderIndexRequest;
use App\Http\Requests\Owner\OrderReasonRequest;
use App\Http\Requests\Owner\PickupDateRequest;
use App\Http\Requests\Owner\ShipOrderRequest;
use App\Services\FulfillmentService;
use App\Services\Owner\OwnerOrderService;
use App\Services\Owner\OwnerPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OrderController extends Controller
{
    use RespondsToOwnerActions;

    public function index(OrderIndexRequest $request, OwnerOrderService $orders): View
    {
        $filters = $request->validated();
        $result = $orders->list($filters);

        return view('owner.orders.index', [
            'orders' => $result['orders'],
            'statusCounts' => $result['statusCounts'],
            'statusOptions' => collect(OrderStatus::cases())->map(fn (OrderStatus $status): array => [
                'value' => $status->value,
                'label' => $status->shortLabel(),
                'count' => $result['statusCounts'][$status->value] ?? 0,
            ])->all(),
            'filters' => $filters,
        ]);
    }

    public function show(FulfillmentService $fulfillment, OwnerOrderService $orders, string $number): View
    {
        $order = $orders->detail($number);
        $dateOptions = OwnerPresenter::openDates(12);
        $deliveryDays = $order['latitude'] === null ? 1 : ($fulfillment->quote($order['latitude'], $order['longitude'])['days'] ?? 1);
        $arrivalIndex = min($deliveryDays, count($dateOptions) - 1);

        return view('owner.orders.show', [
            'order' => $order,
            'context' => ['dateOptions' => $dateOptions, 'defaultArrival' => $dateOptions[$arrivalIndex]['key']],
        ]);
    }

    public function proof(OwnerOrderService $orders, string $number): BinaryFileResponse
    {
        $proof = $orders->proofFile($number);

        $response = response()->file($proof['path'], [
            'Content-Type' => $proof['mime'],
            'Content-Disposition' => 'inline; filename="'.$proof['name'].'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }

    public function confirmPayment(Request $request, OwnerOrderService $orders, string $number): JsonResponse|RedirectResponse
    {
        return $this->ownerAction($request, fn () => $orders->confirmPayment($this->owner($request), $number), 'Pembayaran dikonfirmasi.');
    }

    public function rejectPayment(OrderReasonRequest $request, OwnerOrderService $orders, string $number): JsonResponse|RedirectResponse
    {
        return $this->ownerAction($request, fn () => $orders->rejectPayment($this->owner($request), $number, $request->validated('reason')), 'Bukti transfer ditolak. Pembeli bisa mengunggah ulang.');
    }

    public function ship(ShipOrderRequest $request, OwnerOrderService $orders, string $number): JsonResponse|RedirectResponse
    {
        return $this->ownerAction($request, fn () => $orders->ship($this->owner($request), $number, $request->validated('estimated_arrival')), 'Pesanan ditandai dikirim.');
    }

    public function markReady(Request $request, OwnerOrderService $orders, string $number): JsonResponse|RedirectResponse
    {
        return $this->ownerAction($request, fn () => $orders->markReady($this->owner($request), $number), 'Pesanan ditandai siap diambil.');
    }

    public function complete(Request $request, OwnerOrderService $orders, string $number): JsonResponse|RedirectResponse
    {
        return $this->ownerAction($request, fn () => $orders->complete($this->owner($request), $number), 'Pesanan ditandai selesai.');
    }

    public function cancel(OrderReasonRequest $request, OwnerOrderService $orders, string $number): JsonResponse|RedirectResponse
    {
        return $this->ownerAction($request, fn () => $orders->cancel($this->owner($request), $number, $request->validated('reason')), 'Pesanan dibatalkan. Stok dikembalikan.');
    }

    public function changePickupDate(PickupDateRequest $request, OwnerOrderService $orders, string $number): JsonResponse|RedirectResponse
    {
        return $this->ownerAction($request, function () use ($request, $orders, $number): array {
            $label = $orders->changePickupDate($this->owner($request), $number, $request->validated('pickup_date'));

            return ['message' => 'Tanggal ambil diubah ke '.$label.'.'];
        }, 'Tanggal ambil diubah.');
    }
}
