<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Owner\Concerns\RespondsToOwnerActions;
use App\Http\Requests\Owner\OrderReasonRequest;
use App\Http\Requests\Owner\StoreSaleIndexRequest;
use App\Http\Requests\Owner\StoreSaleRequest;
use App\Services\Owner\OwnerStoreSaleService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StoreSaleController extends Controller
{
    use RespondsToOwnerActions;

    public function index(StoreSaleIndexRequest $request, OwnerStoreSaleService $sales): View
    {
        $filters = $request->validated();
        if (empty($filters['all']) && empty($filters['from']) && empty($filters['to'])) {
            $filters['from'] = CarbonImmutable::today()->toDateString();
            $filters['to'] = CarbonImmutable::today()->toDateString();
        }
        $result = $sales->list($filters);

        return view('owner.store-sales.index', [
            'sales' => $result['sales'],
            'totals' => $result['totals'],
            'filters' => $filters,
        ]);
    }

    public function create(OwnerStoreSaleService $sales): View
    {
        return view('owner.store-sales.create', [
            'variants' => $sales->sellableVariants(),
            'nextNumber' => $sales->nextNumber(),
        ]);
    }

    public function store(StoreSaleRequest $request, OwnerStoreSaleService $sales): JsonResponse|RedirectResponse
    {
        return $this->ownerAction($request, function () use ($request, $sales): array {
            $saved = $sales->create($this->owner($request), $request->validated());

            return [
                'message' => 'Nota '.$saved['number'].' tersimpan.',
                'saved' => $saved,
                'redirect' => route('owner.store-sales.show', $saved['number']),
            ];
        }, 'Nota tersimpan.');
    }

    public function show(OwnerStoreSaleService $sales, string $number): View
    {
        return view('owner.store-sales.show', ['sale' => $sales->detail($number)]);
    }

    public function cancel(OrderReasonRequest $request, OwnerStoreSaleService $sales, string $number): JsonResponse|RedirectResponse
    {
        return $this->ownerAction($request, fn () => $sales->cancel($this->owner($request), $number, $request->validated('reason')), 'Nota dibatalkan. Stok dikembalikan.');
    }
}
