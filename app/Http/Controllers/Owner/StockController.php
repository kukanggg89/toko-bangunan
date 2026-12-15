<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Owner\Concerns\RespondsToOwnerActions;
use App\Http\Requests\Owner\StockAdjustmentRequest;
use App\Http\Requests\Owner\StockIndexRequest;
use App\Http\Requests\Owner\StockInRequest;
use App\Services\Owner\OwnerStockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StockController extends Controller
{
    use RespondsToOwnerActions;

    public function index(StockIndexRequest $request, OwnerStockService $stock): View
    {
        $filters = $request->validated();
        $result = $stock->list($filters);

        return view('owner.stock.index', [
            'variants' => $result['variants'],
            'movements' => $result['movements'],
            'pickerVariants' => $stock->pickerVariants(),
            'filters' => $filters,
        ]);
    }

    public function storeIn(StockInRequest $request, OwnerStockService $stock): JsonResponse|RedirectResponse
    {
        $data = $request->validated();

        return $this->ownerAction($request, function () use ($request, $stock, $data): array {
            $result = $stock->stockIn($this->owner($request), (int) $data['variant_id'], (int) $data['quantity'], $data['note'] ?? null);

            return ['message' => 'Stok '.$result['name'].' bertambah '.$data['quantity'].' '.$result['unit'].'.'] + $result;
        }, 'Stok ditambah.');
    }

    public function adjust(StockAdjustmentRequest $request, OwnerStockService $stock): JsonResponse|RedirectResponse
    {
        $data = $request->validated();

        return $this->ownerAction($request, function () use ($request, $stock, $data): array {
            $result = $stock->adjust($this->owner($request), (int) $data['variant_id'], (int) $data['counted_quantity'], $data['reason']);

            return ['message' => 'Stok '.$result['name'].' dikoreksi jadi '.$result['stock'].' '.$result['unit'].'.'] + $result;
        }, 'Stok dikoreksi.');
    }
}
