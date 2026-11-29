<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Services\CatalogService;
use Illuminate\View\View;

class HomeController extends Controller
{
    private const CALCULATOR_PRESET_SLUGS = ['cat-tembok-5-kg', 'semen', 'besi-beton', 'pasir-lumajang'];

    public function __construct(private CatalogService $catalogService) {}

    public function index(): View
    {
        return view('store.home', [
            'products' => $this->catalogService->cards(),
            'stats' => $this->catalogService->stats(),
            'calculatorMaterials' => $this->calculatorPresets(),
        ]);
    }

    private function calculatorPresets(): array
    {
        $materials = collect($this->catalogService->calculatorMaterials())->keyBy('slug');

        return collect(self::CALCULATOR_PRESET_SLUGS)
            ->map(fn (string $slug): ?array => $materials->get($slug))
            ->filter()
            ->values()
            ->all();
    }
}
