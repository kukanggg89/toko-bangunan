<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Services\CatalogService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalculatorController extends Controller
{
    public function __construct(private CatalogService $catalogService) {}

    public function index(Request $request): View
    {
        $materials = $this->catalogService->calculatorMaterials();
        $selectedIndex = array_search($request->query('bahan'), array_column($materials, 'slug'), true);

        return view('store.calculator', [
            'materials' => $materials,
            'selectedIndex' => $selectedIndex === false ? 0 : $selectedIndex,
        ]);
    }
}
