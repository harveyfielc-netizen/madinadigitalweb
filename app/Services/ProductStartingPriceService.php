<?php

namespace App\Services;

use App\Models\Product;

class ProductStartingPriceService
{
    public function __construct(private PrintingPriceCalculator $calculator) {}

    /**
     * @return array{price: ?int, regular_price: ?int, sku_id: ?string, sku_name: ?string, min_qty: int, unit: string, sla: ?string, discount_label: ?string}
     */
    public function for(Product $product, string $customerTier = 'reguler'): array
    {
        $options = $product->product_options ?? [];
        $skus = ($options['version'] ?? 0) === 2 ? ($options['skus'] ?? []) : [];

        if (empty($skus)) {
            return [
                'price' => $product->starting_price,
                'regular_price' => $product->starting_price,
                'sku_id' => null,
                'sku_name' => null,
                'min_qty' => 1,
                'unit' => $product->unit,
                'sla' => null,
                'discount_label' => null,
            ];
        }

        $candidates = [];
        foreach ($skus as $sku) {
            $quantity = max(1, (int) ($sku['min_qty'] ?? 1));
            $step = max(1, (int) ($sku['step_qty'] ?? 1));
            $finishings = [];

            foreach ($sku['finishings'] ?? [] as $category => $items) {
                foreach ($items as $item) {
                    if ((float) ($item['price'] ?? 0) === 0.0) {
                        $finishings[$category] = $item['id'];
                        $quantity = max($quantity, (int) ($item['min_qty'] ?? 1));
                        break;
                    }
                }
            }

            if ($step > 1 && $quantity % $step !== 0) {
                $quantity = (int) (ceil($quantity / $step) * $step);
            }

            $input = [
                'sku_id' => (string) ($sku['id'] ?? ''),
                'quantity' => $quantity,
                'finishings' => $finishings,
                'length_m' => 1,
                'width_m' => 1,
                'page_count' => 1,
                'customer_tier' => $customerTier,
            ];
            $quote = $this->calculator->calculate($product, $input);
            $regularQuote = $customerTier === 'reguler'
                ? $quote
                : $this->calculator->calculate($product, array_merge($input, ['customer_tier' => 'reguler']));

            $candidates[] = [
                'price' => $quote['unit_price'],
                'regular_price' => $regularQuote['unit_price'],
                'sku_id' => (string) ($sku['id'] ?? ''),
                'sku_name' => $sku['name'] ?? $sku['spec'] ?? $product->name,
                'min_qty' => $quantity,
                'unit' => $quote['unit'],
                'sla' => $quote['sla'],
                'discount_label' => $quote['specifications']['role_discount_label'] ?? null,
            ];
        }

        $pricedCandidates = array_values(array_filter($candidates, fn (array $candidate): bool => $candidate['price'] !== null));
        if ($pricedCandidates !== []) {
            usort($pricedCandidates, fn (array $a, array $b): int => $a['price'] <=> $b['price']);

            return $pricedCandidates[0];
        }

        return $candidates[0];
    }
}
