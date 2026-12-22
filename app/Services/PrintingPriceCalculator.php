<?php

namespace App\Services;

use App\Models\Product;

class PrintingPriceCalculator
{
    private const METERAN_WIDTHS = [0.9, 1.2, 1.5, 1.6, 1.8, 2.0, 2.2, 2.5, 2.6, 2.8, 3.2];

    public function calculate(Product $product, array $input): array
    {
        $options = $product->product_options ?? [];

        if (($options['version'] ?? 0) === 2 && !empty($options['skus'])) {
            return $this->calculateSku($product, $options, $input);
        }

        return $this->calculateLegacy($product, $options, $input);
    }

    private function calculateSku(Product $product, array $options, array $input): array
    {
        $skus = $options['skus'];
        $skuId = (string) ($input['sku_id'] ?? '');
        $sku = null;

        if ($skuId !== '') {
            foreach ($skus as $candidate) {
                if ((string) ($candidate['id'] ?? '') === $skuId) {
                    $sku = $candidate;
                    break;
                }
            }
            abort_if($sku === null, 422, 'Pilihan spesifikasi produk tidak valid.');
        } else {
            $sku = $skus[0];
        }

        $calcMode = $sku['calc_mode'] ?? 'standard';
        $unit = $sku['unit'] ?? $product->unit ?? 'pcs';
        $quantity = max(1, (int) ($input['quantity'] ?? $sku['min_qty'] ?? 1));

        // Resolve selected finishings by category
        $selectedFinishings = [];
        $finishingInput = is_array($input['finishings'] ?? null) ? $input['finishings'] : [];
        $skuFinishings = $sku['finishings'] ?? [];

        foreach ($skuFinishings as $cat => $items) {
            $pickedId = (string) ($finishingInput[$cat] ?? '');
            if ($pickedId === '') {
                continue;
            }
            $matched = null;
            foreach ($items as $item) {
                if ((string) ($item['id'] ?? '') === $pickedId) {
                    $matched = $item;
                    break;
                }
            }
            abort_if($matched === null, 422, "Pilihan finishing {$cat} tidak valid.");
            $selectedFinishings[$cat] = $matched;
        }

        $minQty = max(1, (int) ($sku['min_qty'] ?? 1));
        foreach ($selectedFinishings as $fin) {
            $minQty = max($minQty, (int) ($fin['min_qty'] ?? 1));
        }
        $stepQty = max(1, (int) ($sku['step_qty'] ?? 1));

        abort_if($quantity < $minQty, 422, "Minimum pesanan untuk konfigurasi ini adalah {$minQty} {$unit}.");
        abort_if($stepQty > 1 && ($quantity % $stepQty) !== 0, 422, "Jumlah pesanan harus kelipatan {$stepQty} {$unit}.");

        // Dimension / page calculations
        $lengthM = null;
        $widthM = null;
        $pureArea = null;
        $rollWidth = null;
        $billedArea = null;
        $pageCount = null;
        $effectiveQty = (float) $quantity;

        if ($calcMode === 'cetak_meteran') {
            $lengthM = max(0.1, (float) ($input['length_m'] ?? 1));
            $widthM = max(0.1, (float) ($input['width_m'] ?? 1));
            $pureArea = round($lengthM * $widthM, 2);
            $s = min($lengthM, $widthM);
            $t = max($lengthM, $widthM);
            $rollWidth = null;
            foreach (self::METERAN_WIDTHS as $w) {
                if ($w >= $s) {
                    $rollWidth = $w;
                    break;
                }
            }
            if ($rollWidth === null) {
                $rollWidth = (float) ceil($s);
            }
            $billedArea = round(max($rollWidth * $t, 1.0), 2);
            $effectiveQty = $quantity * $billedArea;
        } elseif ($calcMode === 'cetak_buku') {
            $pageCount = max(1, (int) ($input['page_count'] ?? 1));
        }

        // Resolve SLA and wholesale tiers matching BikinCetak logic
        $rawTiers = $sku['tiers'] ?? [];
        $allSlas = array_values(array_unique(array_filter(array_map(fn ($t) => $t['sla'] ?? '', $rawTiers))));
        $distinctMins = array_values(array_unique(array_map(fn ($t) => (int) ($t['min'] ?? 1), $rawTiers)));
        sort($distinctMins);

        $matchedMin = $distinctMins[0] ?? 1;
        foreach ($distinctMins as $m) {
            if ($effectiveQty >= $m) {
                $matchedMin = $m;
            }
        }

        $slasAtQty = [];
        foreach ($rawTiers as $t) {
            if ((int) ($t['min'] ?? 0) === $matchedMin && (int) ($t['price'] ?? 0) > 0) {
                $slasAtQty[] = $t['sla'] ?? '';
            }
        }
        $availableSlas = array_values(array_filter($allSlas, fn ($s) => in_array($s, $slasAtQty, true)));
        $requestedSla = trim((string) ($input['sla'] ?? ''));
        $selectedSla = in_array($requestedSla, $availableSlas, true) ? $requestedSla : ($availableSlas[0] ?? '');

        $positiveMins = array_values(array_unique(array_map(
            fn ($t) => (int) ($t['min'] ?? 1),
            array_filter($rawTiers, fn ($t) => (int) ($t['price'] ?? 0) > 0)
        )));
        sort($positiveMins);

        $activeTiers = [];
        foreach ($positiveMins as $m) {
            $candidates = array_values(array_filter($rawTiers, fn ($t) => (int) ($t['min'] ?? 0) === $m && (int) ($t['price'] ?? 0) > 0));
            $pick = null;
            foreach ($candidates as $c) {
                if (($c['sla'] ?? '') === $selectedSla) {
                    $pick = $c;
                    break;
                }
            }
            if (!$pick && !empty($candidates)) {
                $pick = $candidates[0];
            }
            if ($pick) {
                $activeTiers[] = $pick;
            }
        }

        $firstTierPrice = 0;
        if (!empty($activeTiers)) {
            $oneTier = null;
            foreach ($activeTiers as $t) {
                if ((int) $t['min'] === 1) {
                    $oneTier = $t;
                    break;
                }
            }
            $firstTierPrice = (int) ($oneTier ? $oneTier['price'] : $activeTiers[0]['price']);
        } else {
            $firstTierPrice = (int) ($sku['base_price'] ?? 0);
        }

        $matchedTier = null;
        foreach ($activeTiers as $t) {
            if ($effectiveQty >= (int) $t['min']) {
                $matchedTier = $t;
            }
        }

        $tierPrice = $matchedTier ? (int) $matchedTier['price'] : $firstTierPrice;
        $slaLabel = $matchedTier['sla'] ?? ($selectedSla ?: (max(1, (int) $product->lead_time_days) . ' Hari'));

        if ($calcMode === 'cetak_buku') {
            $unitBase = $tierPrice * $pageCount;
            $originalUnitBase = $firstTierPrice * $pageCount;
        } elseif ($calcMode === 'cetak_meteran') {
            $unitBase = (int) round($tierPrice * $billedArea);
            $originalUnitBase = (int) round($firstTierPrice * $billedArea);
        } else {
            $unitBase = $tierPrice;
            $originalUnitBase = $firstTierPrice;
        }

        // Apply role discount (Member / Reseller) matching BikinCetak
        $customerTier = (string) ($input['customer_tier'] ?? 'reguler');
        $roleDiscount = ($customerTier !== 'reguler') ? ($sku['discounts'][$customerTier] ?? null) : null;
        $roleDiscountPerUnit = 0;
        $roleDiscountLabel = null;
        if ($roleDiscount && (float) ($roleDiscount['value'] ?? 0) > 0 && $unitBase > 0) {
            $dVal = (float) $roleDiscount['value'];
            $dType = (string) ($roleDiscount['type'] ?? 'persen');
            if ($dType === 'persen') {
                $roleDiscountPerUnit = (int) round($unitBase * ($dVal / 100.0));
                $roleDiscountLabel = 'Diskon ' . ucfirst($customerTier) . ' (' . rtrim(rtrim(number_format($dVal, 2, '.', ''), '0'), '.') . '%)';
            } else {
                $roleDiscountPerUnit = (int) round($dVal * ($calcMode === 'cetak_meteran' ? $billedArea : ($calcMode === 'cetak_buku' ? $pageCount : 1)));
                $roleDiscountLabel = 'Diskon ' . ucfirst($customerTier);
            }
        }
        $discountedUnitBase = max(0, $unitBase - $roleDiscountPerUnit);

        // Calculate finishings
        $finishingTotal = 0.0;
        $finishingDetails = [];
        foreach ($selectedFinishings as $cat => $fin) {
            $fPrice = (float) ($fin['price'] ?? 0);
            $fType = (string) ($fin['type'] ?? 'nominal');
            if (!empty($fin['tiers'])) {
                $fTiers = $fin['tiers'];
                usort($fTiers, fn ($a, $b) => ((int) $a['min']) <=> ((int) $b['min']));
                $fMatch = null;
                foreach ($fTiers as $ft) {
                    if ($effectiveQty >= (int) $ft['min']) {
                        $fMatch = $ft;
                    }
                }
                if ($fMatch && (float) ($fMatch['price'] ?? 0) != 0.0) {
                    $fPrice = (float) $fMatch['price'];
                    $fType = (string) ($fMatch['type'] ?? $fType);
                }
            }

            if ($fType === 'persen') {
                $costOnce = ($fPrice / 100.0) * $discountedUnitBase;
            } else {
                $costOnce = $fPrice;
                if (!empty($fin['multiply_dim'])) {
                    if ($calcMode === 'cetak_meteran') {
                        $costOnce *= $billedArea;
                    } elseif ($calcMode === 'cetak_buku') {
                        $costOnce *= $pageCount;
                    }
                }
            }

            $lineFinCost = !empty($fin['multiply_qty']) ? ($costOnce * $quantity) : $costOnce;
            $finishingTotal += $lineFinCost;
            $finishingDetails[] = [
                'category' => $cat,
                'name' => $fin['name'],
                'cost' => (int) round($lineFinCost),
                'multiply_qty' => !empty($fin['multiply_qty']),
            ];
        }

        $manual = $unitBase <= 0;
        $finishingTotalInt = (int) round($finishingTotal);
        $subtotal = $manual ? null : (($discountedUnitBase * $quantity) + $finishingTotalInt);
        $displayUnitPrice = $manual ? null : (int) round($subtotal / $quantity);
        $weightGrams = (int) ($sku['weight_grams'] ?? 100);

        $finishingSummary = collect($finishingDetails)
            ->map(fn ($f) => $f['category'] . ': ' . $f['name'])
            ->implode(', ');

        return [
            'unit_price' => $displayUnitPrice,
            'unit_base' => $manual ? null : $discountedUnitBase,
            'original_unit_base' => $manual ? null : $originalUnitBase,
            'role_discount_per_unit' => $roleDiscountPerUnit,
            'role_discount_label' => $roleDiscountLabel,
            'finishing_total' => $finishingTotalInt,
            'subtotal' => $subtotal,
            'quantity' => $quantity,
            'unit' => $calcMode === 'cetak_buku' ? 'buku' : $unit,
            'weight_grams' => $weightGrams,
            'sla' => $slaLabel,
            'price_on_request' => $manual,
            'specifications' => [
                'sku_id' => $sku['id'],
                'sku_name' => $sku['name'],
                'material' => $sku['name'],
                'finishing' => $finishingSummary ?: 'Tanpa finishing',
                'finishing_items' => $finishingDetails,
                'calc_mode' => $calcMode,
                'length_m' => $lengthM,
                'width_m' => $widthM,
                'pure_area_m2' => $pureArea,
                'roll_width_m' => $rollWidth,
                'area_m2' => $billedArea,
                'page_count' => $pageCount,
                'sla' => $slaLabel,
                'base_unit_price' => $discountedUnitBase,
                'role_discount_label' => $roleDiscountLabel,
                'role_discount_per_unit' => $roleDiscountPerUnit,
                'finishing_total' => $finishingTotalInt,
                'weight_grams' => $weightGrams,
                'min_qty' => $minQty,
                'step_qty' => $stepQty,
            ],
        ];
    }

    private function calculateLegacy(Product $product, array $options, array $input): array
    {
        $quantity = max(1, (int) ($input['quantity'] ?? 1));
        $material = (string) ($input['material'] ?? ($options['materials'][0] ?? 'Standar'));
        $finishing = (string) ($input['finishing'] ?? 'Tanpa finishing');
        $allowedMaterials = $options['materials'] ?? [];
        $allowedFinishings = $options['finishings'] ?? ['Tanpa finishing'];
        abort_unless(in_array($material, $allowedMaterials, true) || !$allowedMaterials, 422, 'Pilihan bahan tidak valid.');
        abort_unless(in_array($finishing, $allowedFinishings, true), 422, 'Pilihan finishing tidak valid.');

        $width = isset($input['width_cm']) ? (float) $input['width_cm'] : null;
        $height = isset($input['height_cm']) ? (float) $input['height_cm'] : null;
        $mode = $options['dimension_mode'] ?? (in_array(strtolower(trim($product->unit)), ['m²', 'm2', 'meter persegi', 'meter²'], true) ? 'area' : 'piece');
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
            'unit_base' => $manual ? null : $unitBase,
            'original_unit_base' => $manual ? null : $unitBase,
            'finishing_total' => $finishCost * $quantity,
            'subtotal' => $manual ? null : $unitPrice * $quantity,
            'quantity' => $quantity,
            'unit' => $mode === 'area' ? 'm²' : $product->unit,
            'sla' => $lead . ' Hari',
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
