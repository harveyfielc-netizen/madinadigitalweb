<?php

namespace App\Services;

use App\Models\Product;

class PrintingPriceCalculator
{
    public function calculate(Product $product, array $input): array
    {
        $options = $product->product_options ?? [];
        $quantity = max(1, (int) ($input['quantity'] ?? 1));
        $material = (string) ($input['material'] ?? ($options['materials'][0] ?? 'Standar'));
        $finishing = (string) ($input['finishing'] ?? 'Tanpa finishing');
        $allowedMaterials = $options['materials'] ?? [];
        $allowedFinishings = $options['finishings'] ?? ['Tanpa finishing'];
        abort_unless(in_array($material, $allowedMaterials, true) || !$allowedMaterials, 422, 'Pilihan bahan tidak valid.');
        abort_unless(in_array($finishing, $allowedFinishings, true), 422, 'Pilihan finishing tidak valid.');

        $width = isset($input['width_cm']) ? (float) $input['width_cm'] : null;
        $height = isset($input['height_cm']) ? (float) $input['height_cm'] : null;
        $mode = $options['dimension_mode'] ?? (in_array(strtolower(trim($product->unit)), ['m²','m2','meter persegi','meter²'], true) ? 'area' : 'piece');
        $area = ($width && $height) ? ($width * $height / 10000) : null;
        $tier = $product->tierForQuantity($quantity);
        $base = $tier ? (int) $tier['price'] : (int) $product->price;
        $materialPrices = $options['material_prices'] ?? [];
        $finishPrices = $options['finishing_prices'] ?? [];
        $materialBase = isset($materialPrices[$material]) && (int) $materialPrices[$material] > 0 ? (int) $materialPrices[$material] : $base;
        $unitBase = match ($mode) {
            'area' => (int) ceil($materialBase * ($area ?? 1)),
            'meter' => (int) ceil($materialBase * (($width ?? 100) / 100)),
            default => $materialBase,
        };
        $finishCost = (int) ($finishPrices[$finishing] ?? (config('mdn.finishings')[$finishing] ?? 0));
        $variant = (string) ($input['variant'] ?? '');
        $variantPrices = $options['variant_prices'] ?? [];
        if ($variant !== '' && isset($variantPrices[$variant]) && (int) $variantPrices[$variant] > 0) {
            $unitBase = (int) $variantPrices[$variant];
        }
        $unitPrice = max(0, $unitBase + $finishCost);
        $manual = (bool) ($product->price_on_request || ($options['manual_quote'] ?? false)) && $unitPrice <= 0;
        $lead = $tier['days'] ?? max(1, (int) ($product->lead_time_days ?: 1));

        return [
            'unit_price' => $manual ? null : $unitPrice,
            'subtotal' => $manual ? null : $unitPrice * $quantity,
            'quantity' => $quantity,
            'unit' => $mode === 'area' ? 'm²' : $product->unit,
            'price_on_request' => $manual,
            'specifications' => [
                'width_cm' => $width, 'height_cm' => $height, 'area_m2' => $area,
                'material' => $material, 'finishing' => $finishing, 'variant' => $variant,
                'base_price' => $base, 'material_price' => $materialBase,
                'finishing_cost_per_unit' => $finishCost, 'lead_time_days' => $lead,
                'dimension_mode' => $mode,
            ],
        ];
    }
}
