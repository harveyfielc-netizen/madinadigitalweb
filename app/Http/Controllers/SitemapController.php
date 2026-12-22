<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $products = Product::active()->orderBy('slug')->get(['slug', 'updated_at']);
        $categories = Product::active()->select('category')->distinct()->orderBy('category')->pluck('category');

        $urls = [
            ['loc' => route('home'), 'priority' => '1.0'],
            ['loc' => route('products.index'), 'priority' => '0.9'],
            ['loc' => route('how-to-order'), 'priority' => '0.7'],
            ['loc' => route('about'), 'priority' => '0.7'],
            ['loc' => route('contact'), 'priority' => '0.7'],
            ['loc' => route('orders.track'), 'priority' => '0.6'],
        ];

        foreach ($categories as $category) {
            $urls[] = [
                'loc' => route('products.index', ['kategori' => $category]),
                'priority' => '0.8',
            ];
        }

        foreach ($products as $product) {
            $urls[] = [
                'loc' => route('products.show', $product->slug),
                'lastmod' => optional($product->updated_at)->toAtomString(),
                'priority' => '0.8',
            ];
        }

        return response()
            ->view('sitemap', compact('urls'))
            ->header('Content-Type', 'application/xml');
    }
}
