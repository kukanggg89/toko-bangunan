<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Support\OwnerDemoData;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __invoke(): View
    {
        return view('owner.categories.index', ['categories' => OwnerDemoData::categories()]);
    }
}
