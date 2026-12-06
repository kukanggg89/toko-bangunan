<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Support\OwnerDemoData;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(): View
    {
        return view('owner.products.index', ['products' => OwnerDemoData::catalog()]);
    }

    public function create(): View
    {
        return view('owner.products.form', ['product' => null, 'context' => $this->formContext()]);
    }

    public function edit(int $id): View
    {
        $product = collect(OwnerDemoData::catalog())->firstWhere('id', $id) ?? abort(404);

        return view('owner.products.form', ['product' => $product, 'context' => $this->formContext()]);
    }

    private function formContext(): array
    {
        return [
            'categories' => array_map(fn (array $category) => ['id' => $category['id'], 'name' => $category['name']], OwnerDemoData::categories()),
            'units' => OwnerDemoData::units(),
        ];
    }
}
