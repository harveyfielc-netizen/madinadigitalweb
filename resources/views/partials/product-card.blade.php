@php
    $tier = auth()->check() ? auth()->user()->effectiveCustomerTier() : 'reguler';
    $roleDiscounts = $product->product_options['role_discounts'] ?? [];
    $discountPct = $tier !== 'reguler' ? (int) ($roleDiscounts[$tier] ?? 0) : 0;
    $startingQuote = $product->starting_quote ?? null;
    $rawStart = $startingQuote !== null ? $startingQuote['price'] : $product->starting_price;
    $regularStart = $startingQuote !== null ? $startingQuote['regular_price'] : $rawStart;
    $isSkuQuote = !empty($startingQuote['sku_id']);
    $discountPct = $isSkuQuote ? 0 : $discountPct;
    $discountedStart = $isSkuQuote ? $rawStart : (($discountPct > 0 && $rawStart > 0) ? (int) round($rawStart * (1 - $discountPct / 100)) : $rawStart);
    $hasStartingDiscount = $isSkuQuote && !empty($startingQuote['discount_label']);
@endphp
<a href="{{ route('products.show', $product->slug) }}" class="bc-card position-relative">
    @if($discountPct > 0 || $hasStartingDiscount)
        <span class="position-absolute top-0 end-0 m-2 badge bg-primary">{{ $hasStartingDiscount ? $startingQuote['discount_label'] : 'Diskon s/d '.$discountPct.'%' }}</span>
    @endif
    <div class="bc-card-img">
        @if($product->image_url)<img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy">
        @else<div class="bc-ph"><b>{{ strtoupper(mb_substr($product->name, 0, 2)) }}</b><small>MDN PRINTING</small></div>@endif
    </div>
    <div class="bc-card-body">
        <h3 class="bc-card-name">{{ $product->name }}</h3>
        <div class="bc-card-from">Mulai dari</div>
        <div class="bc-card-price">
            @if($product->price_on_request || $rawStart <= 0)
                Konfirmasi Admin
            @else
                @if(($isSkuQuote && $regularStart > $rawStart) || ($discountPct > 0 && $discountedStart < $rawStart))
                    <span class="bc-strike d-block">Rp {{ number_format($isSkuQuote ? $regularStart : $rawStart, 0, ',', '.') }}</span>
                @endif
                Rp {{ number_format($discountedStart, 0, ',', '.') }} <small>/ {{ $startingQuote['unit'] ?? $product->unit }}</small>
            @endif
        </div>
        @if($isSkuQuote)
            <div class="small text-muted mt-1">{{ $startingQuote['sku_name'] }}@if($startingQuote['min_qty'] > 1) · min. {{ $startingQuote['min_qty'] }} {{ $startingQuote['unit'] }}@endif</div>
        @endif
    </div>
</a>
