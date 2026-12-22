<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $categorySections = Product::sortCategories(
            Product::active()->orderBy('name')->get()->groupBy('category')
        )->map(fn ($items) => $items->take(10));

        return view('pages.home', compact('categorySections'));
    }
}
