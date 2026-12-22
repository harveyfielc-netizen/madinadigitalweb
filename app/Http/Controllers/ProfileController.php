<?php

namespace App\Http\Controllers;

use App\Models\UserAddress;
use App\Services\ShippingCalculatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $addresses = $user->addresses()->get();
        $regions = ShippingCalculatorService::REGIONS;

        return view('account.profile', compact('user', 'addresses', 'regions'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s]{8,30}$/'],
        ], [
            'phone.regex' => 'Nomor WhatsApp hanya boleh berisi angka, spasi, tanda + atau -.',
        ]);

        $request->user()->update($data);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function storeAddress(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:60'],
            'recipient_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'region_code' => ['required', Rule::in(array_keys(ShippingCalculatorService::REGIONS))],
            'city_name' => ['required', 'string', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:15'],
            'full_address' => ['required', 'string', 'max:1000'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();
        $makeDefault = $request->boolean('is_default') || !$user->addresses()->exists();
        if ($makeDefault) {
            $user->addresses()->update(['is_default' => false]);
        }

        $user->addresses()->create($data + ['is_default' => $makeDefault]);

        return back()->with('success', 'Alamat pengiriman berhasil disimpan.');
    }

    public function setDefaultAddress(Request $request, UserAddress $address): RedirectResponse
    {
        abort_unless($address->user_id === $request->user()->id, 404);
        $request->user()->addresses()->update(['is_default' => false]);
        $address->update(['is_default' => true]);

        return back()->with('success', 'Alamat utama berhasil diperbarui.');
    }

    public function destroyAddress(Request $request, UserAddress $address): RedirectResponse
    {
        abort_unless($address->user_id === $request->user()->id, 404);
        $wasDefault = $address->is_default;
        $address->delete();

        if ($wasDefault) {
            $next = $request->user()->addresses()->first();
            if ($next) {
                $next->update(['is_default' => true]);
            }
        }

        return back()->with('success', 'Alamat dihapus dari buku alamat.');
    }
}
