<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Services\CatalogService;
use Illuminate\View\View;

class CalculatorController extends Controller
{
    public function __construct(private CatalogService $catalogService) {}

    public function index(): View
    {
        return view('store.calculator', [
            'materials' => $this->catalogService->calculatorMaterials(),
        ]);
    }
}
