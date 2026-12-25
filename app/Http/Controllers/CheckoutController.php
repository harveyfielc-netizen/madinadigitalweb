<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderNotificationService;
use App\Services\ShippingCalculatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function index(Request $request, ShippingCalculatorService $shipping): View|RedirectResponse
    {
        $cart = $request->session()->get('cart', []);
        if (empty($cart)) {
            return redirect()->route('products.index')->with('error', 'Keranjang masih kosong.');
        }

        $subtotal = collect($cart)->sum(fn ($item) => $item['subtotal'] ?? ($item['price'] * $item['quantity']));
        $weightGrams = $shipping->cartWeightGrams($cart);
        $addresses = $request->user()->addresses()->get();
        $defaultAddress = $addresses->firstWhere('is_default', true) ?? $addresses->first();
        $regions = ShippingCalculatorService::REGIONS;
        $shippingMatrix = [];
        foreach (array_keys($regions) as $code) {
            $shippingMatrix[$code] = $shipping->optionsFor($code, $weightGrams);
        }

        return view('pages.checkout', compact(
            'cart',
            'subtotal',
            'weightGrams',
            'addresses',
            'defaultAddress',
            'regions',
            'shippingMatrix'
        ));
    }

    public function store(Request $request, ShippingCalculatorService $shipping, OrderNotificationService $notifier): RedirectResponse
    {
        $cart = $request->session()->get('cart', []);
        if (empty($cart)) {
            return redirect()->route('products.index')->with('error', 'Keranjang masih kosong.');
        }

        $maxKb = (int) config('mdn.max_upload_mb', 50) * 1024;
        $data = $request->validate([
            'address_id' => ['nullable', 'integer'],
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_email' => ['required', 'email', 'max:160', Rule::in([$request->user()->email])],
            'customer_phone' => ['required', 'string', 'max:30'],
            'region_code' => ['required', Rule::in(array_keys(ShippingCalculatorService::REGIONS))],
            'city_name' => ['nullable', 'string', 'max:120'],
            'shipping_address' => ['required', 'string', 'max:1000'],
            'shipping_option' => ['required', 'string', 'max:40'],
            'save_address' => ['nullable', 'boolean'],
            'whatsapp_notifications_opt_in' => ['nullable', 'boolean'],
            'payment_method' => ['nullable', 'in:transfer_bca,midtrans'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'design_files' => ['nullable', 'array', 'max:10'],
            'design_files.*' => ['file', 'max:' . $maxKb, function ($attribute, $file, $fail) {
                $allowed = ['pdf', 'cdr', 'ai', 'zip', 'jpg', 'jpeg', 'png', 'psd', 'eps', 'tif', 'tiff'];
                if (!in_array(strtolower($file->getClientOriginalExtension()), $allowed, true)) {
                    $fail('Format file desain tidak didukung.');
                }
            }],
        ]);
        $data['customer_email'] = $request->user()->email;
        $data['whatsapp_notifications_opt_in'] = $request->boolean('whatsapp_notifications_opt_in');

        $subtotal = collect($cart)->sum(fn ($item) => $item['subtotal'] ?? ($item['price'] * $item['quantity']));
        $weightGrams = $shipping->cartWeightGrams($cart);
        $availableOptions = $shipping->optionsFor($data['region_code'], $weightGrams);
        $pickedShipping = $availableOptions[$data['shipping_option']] ?? null;
        abort_if($pickedShipping === null, 422, 'Pilihan kurir pengiriman tidak valid untuk wilayah ini.');

        $shippingCost = (int) $pickedShipping['cost'];
        $grandTotal = $subtotal + $shippingCost;
        $readyToPay = !empty($pickedShipping['auto_pay']) && $subtotal > 0;

        $regionLabel = ShippingCalculatorService::REGIONS[$data['region_code']]['label'] ?? $data['region_code'];
        $addressLine = $data['shipping_address'];
        if (!empty($data['city_name'])) {
            $addressLine .= ' — ' . $data['city_name'];
        }
        $addressLine .= ' (' . $regionLabel . ')';

        $storedPaths = [];
        $cartTempPaths = [];

        try {
            $order = DB::transaction(function () use ($data, $cart, $subtotal, $shippingCost, $grandTotal, $weightGrams, $pickedShipping, $readyToPay, $addressLine, $request, &$storedPaths, &$cartTempPaths) {
                if ($request->boolean('save_address') && empty($data['address_id'])) {
                    $user = $request->user();
                    $isFirst = !$user->addresses()->exists();
                    $user->addresses()->create([
                        'label' => 'Alamat Checkout',
                        'recipient_name' => $data['customer_name'],
                        'phone' => $data['customer_phone'],
                        'region_code' => $data['region_code'],
                        'city_name' => $data['city_name'] ?: (ShippingCalculatorService::REGIONS[$data['region_code']]['label'] ?? 'Kota'),
                        'full_address' => $data['shipping_address'],
                        'is_default' => $isFirst,
                    ]);
                }

                $orderNumber = 'MDN-' . now()->format('ymd') . '-' . Str::upper(Str::random(6));
                $order = Order::create([
                    'user_id' => $request->user()->id,
                    'customer_name' => $data['customer_name'],
                    'customer_email' => $data['customer_email'],
                    'customer_phone' => $data['customer_phone'],
                    'shipping_address' => $addressLine,
                    'shipping_courier' => $pickedShipping['courier'],
                    'shipping_service' => $pickedShipping['service'],
                    'shipping_weight_grams' => $weightGrams,
                    'whatsapp_notifications_opt_in' => $data['whatsapp_notifications_opt_in'],
                    'payment_method' => $data['payment_method'] ?? 'transfer_bca',
                    'notes' => $data['notes'] ?? null,
                    'order_number' => $orderNumber,
                    'subtotal' => $subtotal,
                    'shipping_cost' => $shippingCost,
                    'grand_total' => $grandTotal,
                    'status' => $readyToPay ? 'Menunggu pembayaran' : 'Menunggu konfirmasi',
                    'payment_status' => 'unpaid',
                ]);

                foreach ($cart as $item) {
                    $itemSubtotal = $item['subtotal'] ?? ($item['price'] * $item['quantity']);
                    $order->items()->create([
                        'product_id' => $item['product_id'],
                        'product_name' => $item['name'],
                        'unit_price' => $item['price'],
                        'quantity' => $item['quantity'],
                        'subtotal' => $itemSubtotal,
                        'specifications' => array_merge($item['specifications'] ?? [], ['unit' => $item['unit'] ?? 'pcs']),
                    ]);

                    if (!empty($item['design']['temp_path']) && Storage::disk('local')->exists($item['design']['temp_path'])) {
                        $tempPath = $item['design']['temp_path'];
                        $ext = pathinfo($item['design']['original_name'] ?? $tempPath, PATHINFO_EXTENSION);
                        $destPath = 'order-designs/' . $order->order_number . '/' . Str::uuid() . ($ext ? '.' . $ext : '');
                        Storage::disk('local')->copy($tempPath, $destPath);
                        $storedPaths[] = $destPath;
                        $cartTempPaths[] = $tempPath;
                        $order->files()->create([
                            'original_name' => $item['design']['original_name'] ?? basename($destPath),
                            'path' => $destPath,
                            'mime_type' => $item['design']['mime_type'] ?? 'application/octet-stream',
                            'size' => (int) ($item['design']['size'] ?? 0),
                        ]);
                    }
                }

                foreach ($request->file('design_files', []) as $file) {
                    $path = $file->store('order-designs/' . $order->order_number, 'local');
                    $storedPaths[] = $path;
                    $order->files()->create([
                        'original_name' => $file->getClientOriginalName(),
                        'path' => $path,
                        'mime_type' => $file->getMimeType(),
                        'size' => $file->getSize(),
                    ]);
                }

                return $order;
            });
        } catch (\Throwable $e) {
            foreach ($storedPaths as $path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }

        foreach ($cartTempPaths as $tempPath) {
            Storage::disk('local')->delete($tempPath);
        }
        $request->session()->forget('cart');

        $intro = $readyToPay
            ? 'Terima kasih! Pesanan Anda telah dibuat dan total tagihan sudah siap. Silakan selesaikan pembayaran dalam 1×24 jam.'
            : 'Terima kasih! Pesanan Anda telah diterima dan sedang menunggu konfirmasi ongkos kirim oleh admin sebelum pembayaran.';
        $notifier->send($order, 'Pesanan Berhasil Dibuat', $intro);

        $message = $readyToPay
            ? 'Pesanan berhasil dibuat (' . $order->order_number . '). Silakan lakukan pembayaran dalam 1×24 jam agar pesanan segera diproses.'
            : 'Pesanan berhasil dibuat (' . $order->order_number . '). Admin akan mengonfirmasi ongkos kirim dan total akhir sebelum pembayaran.';

        return redirect()->route('account.orders.show', ['order' => $order->order_number])
            ->with('success', $message);
    }
}
