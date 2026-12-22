<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $query = Product::query();
        if ($request->filled('q')) {
            $term = $request->string('q')->toString();
            $query->where(fn ($q) => $q->where('name', 'like', "%{$term}%")
                ->orWhere('slug', 'like', "%{$term}%")
                ->orWhere('category', 'like', "%{$term}%"));
        }
        if ($request->filled('kategori')) {
            $query->where('category', $request->string('kategori')->toString());
        }

        $products = $query->latest('id')->paginate(20)->withQueryString();
        $categories = Product::select('category')->distinct()->orderBy('category')->pluck('category');

        return view('admin.products.index', compact('products', 'categories'));
    }

    public function create(): View
    {
        return view('admin.products.form', ['product' => new Product()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = Str::slug($data['slug'] ?: $data['name']);
        Product::create($data);

        return redirect()->route('admin.produk.index')->with('success', 'Produk berhasil ditambahkan.');
    }

    public function edit(Product $produk): View
    {
        return view('admin.products.form', ['product' => $produk]);
    }

    public function update(Request $request, Product $produk): RedirectResponse
    {
        $data = $this->validated($request, $produk);
        $data['slug'] = Str::slug($data['slug'] ?: $data['name']);
        $produk->update($data);

        return redirect()->route('admin.produk.index')->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $produk): RedirectResponse
    {
        $produk->delete();

        return back()->with('success', 'Produk berhasil dihapus.');
    }

    private function validated(Request $request, ?Product $existing = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:180'],
            'category' => ['required', 'string', 'max:100'],
            'short_description' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'integer', 'min:0'],
            'unit' => ['required', 'string', 'max:30'],
            'lead_time_days' => ['required', 'integer', 'min:1', 'max:60'],
            'price_tiers_text' => ['nullable', 'string', 'max:2000'],
            'product_options_json' => ['nullable', 'string', 'max:5000000'],
            'price_on_request' => ['nullable', 'boolean'],
            'image_url' => ['nullable', 'string', 'max:1000'],
            'image_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,svg', 'max:5120'],
            'is_active' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
        ]);

        if ($request->hasFile('image_file')) {
            $file = $request->file('image_file');
            $dir = public_path('uploads/products');
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            $name = Str::slug($data['name']) . '-' . Str::random(6) . '.' . strtolower($file->getClientOriginalExtension());
            $file->move($dir, $name);
            $data['image_url'] = '/uploads/products/' . $name;
        }
        unset($data['image_file']);

        $data['price_tiers'] = $this->parseTiers($data['price_tiers_text'] ?? null);
        unset($data['price_tiers_text']);

        $rawOptions = trim((string) ($data['product_options_json'] ?? ''));
        if ($rawOptions !== '') {
            $decoded = json_decode($rawOptions, true);
            if (!is_array($decoded)) {
                throw ValidationException::withMessages(['product_options_json' => 'Format konfigurasi harus JSON yang valid.']);
            }
            $data['product_options'] = $decoded;

            if (($decoded['version'] ?? 0) === 2 && !empty($decoded['skus'])) {
                $minPrice = null;
                foreach ($decoded['skus'] as $sku) {
                    $bp = (int) ($sku['base_price'] ?? 0);
                    if ($bp > 0 && ($minPrice === null || $bp < $minPrice)) {
                        $minPrice = $bp;
                    }
                    foreach ($sku['tiers'] ?? [] as $t) {
                        $tp = (int) ($t['price'] ?? 0);
                        if ($tp > 0 && ($minPrice === null || $tp < $minPrice)) {
                            $minPrice = $tp;
                        }
                    }
                }
                if ($minPrice !== null && $request->boolean('sync_starting_price')) {
                    $data['price'] = $minPrice;
                }
            }
        } elseif ($existing) {
            $data['product_options'] = $existing->product_options;
        }
        unset($data['product_options_json']);

        return $data + [
            'is_active' => $request->boolean('is_active'),
            'is_featured' => $request->boolean('is_featured'),
            'price_on_request' => $request->boolean('price_on_request'),
        ];
    }

    /** Baris "min|maks|harga|hari" menjadi array tingkat harga; maks dan hari boleh kosong. */
    private function parseTiers(?string $raw): ?array
    {
        $tiers = [];

        foreach (preg_split('/\r\n|\r|\n/', (string) $raw) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $parts = array_map('trim', explode('|', $line));
            if (count($parts) < 3 || !ctype_digit($parts[0]) || !ctype_digit($parts[2]) || (int) $parts[0] < 1) {
                throw ValidationException::withMessages([
                    'price_tiers_text' => "Format salah pada baris \"{$line}\". Gunakan: min|maks|harga|hari (contoh: 1|10|15000|1).",
                ]);
            }

            $tier = [
                'min' => (int) $parts[0],
                'max' => ($parts[1] !== '' && ctype_digit($parts[1])) ? (int) $parts[1] : null,
                'price' => (int) $parts[2],
            ];
            if (isset($parts[3]) && ctype_digit($parts[3])) {
                $tier['days'] = (int) $parts[3];
            }
            $tiers[] = $tier;
        }

        return $tiers ?: null;
    }
}
