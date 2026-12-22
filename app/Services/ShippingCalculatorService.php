<?php

namespace App\Services;

class ShippingCalculatorService
{
    public const REGIONS = [
        'pasuruan' => ['label' => 'Pasuruan Kota & Kabupaten', 'reg' => 9000, 'exp' => 14000, 'cargo_base' => 25000, 'cargo_extra' => 3000],
        'jatim_dekat' => ['label' => 'Surabaya, Sidoarjo, Malang, Probolinggo, Mojokerto', 'reg' => 12000, 'exp' => 20000, 'cargo_base' => 35000, 'cargo_extra' => 4500],
        'jatim_jauh' => ['label' => 'Jawa Timur Lainnya', 'reg' => 15000, 'exp' => 25000, 'cargo_base' => 45000, 'cargo_extra' => 5500],
        'jawa_tengah_diy' => ['label' => 'Jawa Tengah & DI Yogyakarta', 'reg' => 18000, 'exp' => 30000, 'cargo_base' => 55000, 'cargo_extra' => 6500],
        'jabodetabek_jabar' => ['label' => 'Jabodetabek, Banten & Jawa Barat', 'reg' => 22000, 'exp' => 36000, 'cargo_base' => 65000, 'cargo_extra' => 7500],
        'luar_jawa' => ['label' => 'Bali, Sumatera, Kalimantan, Sulawesi & Luar Jawa', 'reg' => 35000, 'exp' => 55000, 'cargo_base' => 110000, 'cargo_extra' => 14000],
    ];

    public function cartWeightGrams(array $cart): int
    {
        $total = 0;
        foreach ($cart as $item) {
            $perUnit = (int) ($item['weight_grams'] ?? $item['specifications']['weight_grams'] ?? 100);
            $qty = max(1, (int) ($item['quantity'] ?? 1));
            $total += ($perUnit * $qty);
        }

        return max(0, $total);
    }

    public function optionsFor(string $regionCode, int $weightGrams): array
    {
        $region = self::REGIONS[$regionCode] ?? self::REGIONS['jatim_dekat'];
        $billableKg = $weightGrams <= 0 ? 0 : max(1, (int) ceil($weightGrams / 1000));

        $regCost = $billableKg === 0 ? 0 : ($region['reg'] * $billableKg);
        $expCost = $billableKg === 0 ? 0 : ($region['exp'] * $billableKg);
        $cargoExtraKg = max(0, $billableKg - 5);
        $cargoCost = $billableKg === 0 ? 0 : ($region['cargo_base'] + ($cargoExtraKg * $region['cargo_extra']));

        $options = [
            'pickup' => [
                'code' => 'pickup',
                'courier' => 'Ambil di Toko',
                'service' => 'Pick Up Pasuruan',
                'eta' => 'Siap sesuai SLA cetak',
                'cost' => 0,
                'auto_pay' => true,
            ],
            'reguler' => [
                'code' => 'reguler',
                'courier' => 'JNE / J&T',
                'service' => 'Reguler',
                'eta' => 'Estimasi 2-4 hari kerja',
                'cost' => $regCost,
                'auto_pay' => true,
            ],
            'express' => [
                'code' => 'express',
                'courier' => 'JNE / SiCepat',
                'service' => 'Express / Kilat',
                'eta' => 'Estimasi 1-2 hari kerja',
                'cost' => $expCost,
                'auto_pay' => true,
            ],
            'cargo' => [
                'code' => 'cargo',
                'courier' => 'Kargo Hemat',
                'service' => 'JNE Trucking / Kargo (≥5 kg)',
                'eta' => 'Estimasi 3-6 hari kerja',
                'cost' => $cargoCost,
                'auto_pay' => true,
            ],
            'courier_confirm' => [
                'code' => 'courier_confirm',
                'courier' => 'Ekspedisi Khusus',
                'service' => 'Konfirmasi Ongkir Admin',
                'eta' => 'Ongkir dihitung admin sebelum bayar',
                'cost' => 0,
                'auto_pay' => false,
            ],
        ];

        if ($regionCode === 'pasuruan' && $billableKg > 0 && $billableKg <= 10) {
            $options = array_merge([
                'pickup' => $options['pickup'],
                'local_instant' => [
                    'code' => 'local_instant',
                    'courier' => 'Kurir Lokal MDN',
                    'service' => 'Antar Cepat Pasuruan',
                    'eta' => 'Hari yang sama setelah cetak selesai',
                    'cost' => 12000,
                    'auto_pay' => true,
                ],
            ], $options);
        }

        return $options;
    }
}
