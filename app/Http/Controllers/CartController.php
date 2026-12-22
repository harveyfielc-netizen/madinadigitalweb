<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\PrintingPriceCalculator;
use App\Services\ShippingCalculatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(Request $request, ShippingCalculatorService $shipping): View
    {
        $cart = $request->session()->get('cart', []);
        $subtotal = collect($cart)->sum(fn ($item) => $item['subtotal'] ?? ($item['price'] * $item['quantity']));
        $totalWeightGrams = $shipping->cartWeightGrams($cart);

        return view('pages.cart', compact('cart', 'subtotal', 'totalWeightGrams'));
    }

    public function store(Request $request, Product $product, PrintingPriceCalculator $calculator): RedirectResponse
    {
        abort_unless($product->is_active, 404);
        $opts = $product->product_options ?? [];
        $isSkuV2 = ($opts['version'] ?? 0) === 2 && !empty($opts['skus']);
        $maxKb = (int) config('mdn.max_upload_mb', 50) * 1024;

        if ($isSkuV2) {
            $data = $request->validate([
                'sku_id' => ['required', 'string', 'max:100'],
                'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
                'sla' => ['nullable', 'string', 'max:60'],
                'length_m' => ['nullable', 'numeric', 'min:0.1', 'max:500'],
                'width_m' => ['nullable', 'numeric', 'min:0.1', 'max:500'],
                'page_count' => ['nullable', 'integer', 'min:1', 'max:5000'],
                'finishings' => ['nullable', 'array'],
                'finishings.*' => ['nullable', 'string', 'max:80'],
                'note' => ['nullable', 'string', 'max:500'],
                'design_type' => ['nullable', 'in:upload,link,email'],
                'design_link' => ['nullable', 'url', 'max:1000'],
                'design_file' => ['nullable', 'file', 'max:' . $maxKb, function ($attribute, $file, $fail) {
                    $allowed = ['pdf', 'cdr', 'ai', 'zip', 'jpg', 'jpeg', 'png', 'psd', 'eps', 'tif', 'tiff'];
                    if (!in_array(strtolower($file->getClientOriginalExtension()), $allowed, true)) {
                        $fail('Format file desain tidak didukung.');
                    }
                }],
            ]);
        } else {
            $mode = $opts['dimension_mode'] ?? null;
            $isArea = $mode === 'area' || in_array(strtolower(trim($product->unit)), ['m²', 'm2', 'meter persegi', 'meter²'], true);
            $isMeter = $mode === 'meter';
            $data = $request->validate([
                'quantity' => ['required', 'integer', 'min:1', 'max:10000'],
                'width_cm' => [$isArea || $isMeter ? 'required' : 'nullable', 'numeric', 'min:1', 'max:10000'],
                'height_cm' => [$isArea ? 'required' : 'nullable', 'numeric', 'min:1', 'max:10000'],
                'material' => ['nullable', 'string', 'max:80'],
                'finishing' => ['nullable', 'string', 'max:80'],
                'note' => ['nullable', 'string', 'max:500'],
                'variant' => ['nullable', 'string', 'max:80'],
                'design_type' => ['nullable', 'in:upload,link,email'],
                'design_link' => ['nullable', 'url', 'max:1000'],
                'design_file' => ['nullable', 'file', 'max:' . $maxKb],
            ]);
        }

        $calcInput = Arr::only($data, ['sku_id', 'quantity', 'sla', 'length_m', 'width_m', 'page_count', 'finishings', 'width_cm', 'height_cm', 'material', 'finishing', 'variant']);
        $calcInput['customer_tier'] = $request->user()?->effectiveCustomerTier() ?? 'reguler';

        $quote = $calculator->calculate($product, $calcInput);
        if ($quote['price_on_request'] || $quote['unit_price'] === null) {
            return back()->withInput()->withErrors(['price' => 'Spesifikasi ini memerlukan konfirmasi harga admin. Silakan hubungi tim kami melalui WhatsApp.']);
        }

        $quote['specifications']['note'] = $data['note'] ?? null;
        if (!empty($data['variant'])) {
            $quote['specifications']['variant'] = $data['variant'];
        }

        $designType = $data['design_type'] ?? 'upload';
        $designMeta = ['type' => $designType];
        if ($designType === 'upload' && $request->hasFile('design_file')) {
            $file = $request->file('design_file');
            $path = $file->store('cart-designs/' . $request->session()->getId(), 'local');
            $designMeta = [
                'type' => 'upload',
                'temp_path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
            ];
            $quote['specifications']['design_file'] = $file->getClientOriginalName();
        } elseif ($designType === 'link' && !empty($data['design_link'])) {
            $designMeta = [
                'type' => 'link',
                'link' => $data['design_link'],
            ];
            $quote['specifications']['design_link'] = $data['design_link'];
        }

        $key = (string) Str::uuid();
        $cart = $request->session()->get('cart', []);
        $cart[$key] = [
            'product_id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'price' => $quote['unit_price'],
            'unit_base' => $quote['unit_base'],
            'finishing_total' => $quote['finishing_total'] ?? 0,
            'subtotal' => $quote['subtotal'],
            'quantity' => $quote['quantity'],
            'unit' => $quote['unit'],
            'weight_grams' => $quote['weight_grams'] ?? 100,
            'image_url' => $product->image_url,
            'specifications' => $quote['specifications'],
            'calc_input' => $calcInput,
            'design' => $designMeta,
        ];
        $request->session()->put('cart', $cart);

        return redirect()->route('cart.index')->with('success', 'Produk dan spesifikasi berhasil dimasukkan ke keranjang.');
    }

    public function updateQuantity(Request $request, string $key, PrintingPriceCalculator $calculator): RedirectResponse
    {
        $cart = $request->session()->get('cart', []);
        if (!isset($cart[$key])) {
            return redirect()->route('cart.index');
        }

        $item = $cart[$key];
        $product = Product::find($item['product_id']);
        if (!$product || !$product->is_active) {
            return redirect()->route('cart.index')->with('error', 'Produk sudah tidak tersedia.');
        }

        $minQty = max(1, (int) ($item['specifications']['min_qty'] ?? 1));
        $stepQty = max(1, (int) ($item['specifications']['step_qty'] ?? 1));

        if ($request->filled('delta')) {
            $delta = (int) $request->input('delta');
            $newQty = $item['quantity'] + ($delta * $stepQty);
        } else {
            $newQty = (int) $request->input('quantity', $item['quantity']);
        }

        $newQty = max($minQty, $newQty);
        if ($stepQty > 1 && ($newQty % $stepQty) !== 0) {
            $newQty = (int) (ceil($newQty / $stepQty) * $stepQty);
        }

        $calcInput = $item['calc_input'] ?? [];
        $calcInput['quantity'] = $newQty;
        $calcInput['customer_tier'] = $request->user()?->effectiveCustomerTier() ?? 'reguler';

        $quote = $calculator->calculate($product, $calcInput);
        if ($quote['price_on_request'] || $quote['unit_price'] === null) {
            return back()->with('error', 'Jumlah tidak dapat diperbarui karena harga perlu konfirmasi admin.');
        }

        $note = $item['specifications']['note'] ?? null;
        $designFile = $item['specifications']['design_file'] ?? null;
        $designLink = $item['specifications']['design_link'] ?? null;
        $specs = $quote['specifications'];
        if ($note) $specs['note'] = $note;
        if ($designFile) $specs['design_file'] = $designFile;
        if ($designLink) $specs['design_link'] = $designLink;

        $cart[$key]['price'] = $quote['unit_price'];
        $cart[$key]['unit_base'] = $quote['unit_base'];
        $cart[$key]['finishing_total'] = $quote['finishing_total'] ?? 0;
        $cart[$key]['subtotal'] = $quote['subtotal'];
        $cart[$key]['quantity'] = $quote['quantity'];
        $cart[$key]['unit'] = $quote['unit'];
        $cart[$key]['weight_grams'] = $quote['weight_grams'] ?? ($item['weight_grams'] ?? 100);
        $cart[$key]['specifications'] = $specs;
        $cart[$key]['calc_input'] = $calcInput;

        $request->session()->put('cart', $cart);

        return redirect()->route('cart.index')->with('success', 'Jumlah pesanan dan harga grosir diperbarui.');
    }

    public function destroy(Request $request, string $key): RedirectResponse
    {
        $cart = $request->session()->get('cart', []);
        if (!empty($cart[$key]['design']['temp_path'])) {
            Storage::disk('local')->delete($cart[$key]['design']['temp_path']);
        }
        unset($cart[$key]);
        $request->session()->put('cart', $cart);

        return redirect()->route('cart.index')->with('success', 'Produk dihapus dari keranjang.');
    }
}
