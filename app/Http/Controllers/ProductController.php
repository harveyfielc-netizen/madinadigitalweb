<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\ProductStartingPriceService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request, ProductStartingPriceService $startingPrices): View
    {
        $query = Product::active();

        if ($request->filled('q')) {
            $term = $request->string('q')->toString();
            $query->where(fn ($q) => $q->where('name', 'like', "%{$term}%")
                ->orWhere('category', 'like', "%{$term}%"));
        }

        if ($request->filled('kategori')) {
            $query->where('category', $request->string('kategori')->toString());
        }

        $products = $query->latest()->paginate(12)->withQueryString();
        $categories = Product::active()->select('category')->distinct()->orderBy('category')->pluck('category');
        $customerTier = $request->user()?->effectiveCustomerTier() ?? 'reguler';
        foreach ($products as $product) {
            $product->setAttribute('starting_quote', $startingPrices->for($product, $customerTier));
        }

        return view('pages.products.index', compact('products', 'categories'));
    }

    public function show(string $slug, ProductStartingPriceService $startingPrices): View
    {
        $product = Product::active()->where('slug', $slug)->firstOrFail();
        $relatedProducts = Product::active()->where('category', $product->category)
            ->where('id', '!=', $product->id)->take(4)->get();
        $customerTier = auth()->user()?->effectiveCustomerTier() ?? 'reguler';
        $startingQuote = $startingPrices->for($product, $customerTier);
        foreach ($relatedProducts as $relatedProduct) {
            $relatedProduct->setAttribute('starting_quote', $startingPrices->for($relatedProduct, $customerTier));
        }

        return view('pages.products.show', compact('product', 'relatedProducts', 'startingQuote'));
    }
}
