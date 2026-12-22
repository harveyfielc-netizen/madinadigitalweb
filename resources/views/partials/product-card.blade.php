@php
    $tier = auth()->check() ? auth()->user()->effectiveCustomerTier() : 'reguler';
    $roleDiscounts = $product->product_options['role_discounts'] ?? [];
    $discountPct = $tier !== 'reguler' ? (int) ($roleDiscounts[$tier] ?? 0) : 0;
    $rawStart = $product->starting_price;
    $discountedStart = ($discountPct > 0 && $rawStart > 0) ? (int) round($rawStart * (1 - $discountPct / 100)) : $rawStart;
@endphp
<a href="{{ route('products.show', $product->slug) }}" class="bc-card position-relative">
    @if($discountPct > 0)
        <span class="position-absolute top-0 end-0 m-2 badge bg-primary">Diskon s/d {{ $discountPct }}%</span>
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
                @if($discountPct > 0 && $discountedStart < $rawStart)
                    <span class="bc-strike d-block">Rp {{ number_format($rawStart, 0, ',', '.') }}</span>
                @endif
                Rp {{ number_format($discountedStart, 0, ',', '.') }} <small>/ {{ $product->unit }}</small>
            @endif
        </div>
    </div>
</a>
