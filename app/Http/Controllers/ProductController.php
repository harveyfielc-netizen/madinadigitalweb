<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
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

        return view('pages.products.index', compact('products', 'categories'));
    }

    public function show(string $slug): View
    {
        $product = Product::active()->where('slug', $slug)->firstOrFail();
        $relatedProducts = Product::active()->where('category', $product->category)
            ->where('id', '!=', $product->id)->take(4)->get();

        return view('pages.products.show', compact('product', 'relatedProducts'));
    }
}
