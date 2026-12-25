<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\ProductStartingPriceService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(ProductStartingPriceService $startingPrices): View
    {
        $categorySections = Product::sortCategories(
            Product::active()->orderBy('name')->get()->groupBy('category')
        )->map(fn ($items) => $items->take(10));

        $customerTier = auth()->user()?->effectiveCustomerTier() ?? 'reguler';
        foreach ($categorySections as $products) {
            foreach ($products as $product) {
                $product->setAttribute('starting_quote', $startingPrices->for($product, $customerTier));
            }
        }

        return view('pages.home', compact('categorySections'));
    }
}
