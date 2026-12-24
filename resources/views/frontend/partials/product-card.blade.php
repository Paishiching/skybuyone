{{-- Reusable product card (electronicsbangladesh style). Home ar shop/category duto page-i eta use kore.
     Usage: @include('frontend.partials.product-card', ['product' => $product]) --}}
@php
    $attrs    = $product->getAttributes();

    // price
    $onSale   = $product->discount_price && $product->discount_price < $product->price;
    $current  = $onSale ? $product->discount_price : $product->price;
    $percent  = ($onSale && $product->price > 0)
                    ? round((($product->price - $product->discount_price) / $product->price) * 100)
                    : 0;

    // rating
    $hasAgg   = array_key_exists('reviews_count', $attrs);
    $reviews  = $hasAgg ? (int) $attrs['reviews_count'] : (int) $product->reviews->count();
    $avgRaw   = array_key_exists('avg_rating', $attrs)
                    ? $attrs['avg_rating']
                    : ($hasAgg ? 0 : $product->reviews->avg('rating'));
    $rating   = (int) round($avgRaw ?? 0);

    $detail   = route('products.details', $product->slug);
    $fallback = asset('frontend/assets/images/imageIcon/image.jpg');
    $whatsappNumber = preg_replace('/[^0-9]/', '', (string) ($site->whatsapp_number ?? ''));
    $whatsappMessage = 'Hello, I want to know more about ' . $product->name . ($product->sku ? ' (SKU: ' . $product->sku . ')' : '') . '. ' . $detail;
    $whatsappUrl = 'https://wa.me/' . $whatsappNumber . '?text=' . rawurlencode($whatsappMessage);

    // brand (relation thakle name, na hole string column)
    $brandName = null;
    if (isset($product->brand) && is_object($product->brand)) {
        $brandName = $product->brand->name ?? null;
    } elseif (!empty($attrs['brand']) && is_string($attrs['brand'])) {
        $brandName = $attrs['brand'];
    }

    // stock : Product model er available_stock (variant + products.stock_quantity) age dekha hoy
    $stockQty = null;
    if (is_object($product) && method_exists($product, 'getAvailableStockAttribute')) {
        $stockQty = (int) $product->available_stock;
    } else {
        foreach (['stock', 'stock_quantity', 'quantity', 'qty'] as $col) {
            if (array_key_exists($col, $attrs) && $attrs[$col] !== null) { $stockQty = (int) $attrs[$col]; break; }
        }
    }
    $inStock = $stockQty === null ? true : $stockQty > 0;

    // specifications : Product::productSpecifications() relation (admin er Specifications table)
    $specs = [];
    foreach ($product->productSpecifications as $row) {
        $rowArr = $row->getAttributes();
        $label  = $rowArr['name'] ?? $rowArr['title'] ?? $rowArr['key'] ?? $rowArr['spec_name'] ?? $rowArr['label'] ?? null;
        $value  = $rowArr['value'] ?? $rowArr['spec_value'] ?? $rowArr['description'] ?? null;
        $label  = is_string($label) ? trim($label) : $label;
        $value  = is_string($value) ? trim($value) : $value;
        if ($label !== null && $label !== '' && $value !== null && $value !== '') {
            $specs[] = ['label' => $label, 'value' => $value];   // same naam er spec o alada row hobe
        }
    }
    $specs = array_slice($specs, 0, 30);
    $specVisible = 3; // hover e prothome 3ta, baki dot click korle
    $dup   = ($duplicate ?? false);
@endphp

<article class="eb-pc" data-pid="{{ $product->id }}" tabindex="{{ $dup ? '-1' : '0' }}">
    <div class="eb-pc-body">
        @if($percent > 0)
            <span class="eb-pc-badge">-{{ $percent }}%</span>
        @endif

        <div class="eb-pc-actions">
            {{-- top action : Chat Now (WhatsApp) --}}
            <a href="{{ $whatsappUrl }}" class="eb-pc-act eb-pc-chat" target="_blank" rel="noopener noreferrer" title="Chat Now" aria-label="Chat about {{ $product->name }} on WhatsApp" @if($dup) tabindex="-1" @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 9.1 9.1 0 0 1-3.8-.8L3 21l1.7-4.8A8.2 8.2 0 0 1 3.8 12 8.4 8.4 0 0 1 12.2 3.5 8.4 8.4 0 0 1 21 11.5z"/><path d="M8.5 11.5h.01M12 11.5h.01M15.5 11.5h.01"/></svg>
            </a>
            <a href="{{ route('wishlist.index') }}?product_id={{ $product->id }}" class="eb-pc-act eb-pc-heart" title="Add to wishlist" aria-label="Add to wishlist" @if($dup) tabindex="-1" @endif>
                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 21s-8-5.2-8-11a4.8 4.8 0 0 1 8-3.5A4.8 4.8 0 0 1 20 10c0 5.8-8 11-8 11z"/></svg>
            </a>
        </div>

        <a href="{{ $detail }}" class="eb-pc-img" @if($dup) tabindex="-1" @endif>
            <img src="{{ $product->display_image }}"
                 alt="{{ $product->name }}"
                 loading="lazy"
                 onerror="this.onerror=null;this.src='{{ $fallback }}';">
        </a>

        @if(($showBrand ?? false) && $brandName)
            <div class="eb-pc-brand">{{ $brandName }}</div>
        @endif

        <h3 class="eb-pc-name"><a href="{{ $detail }}" title="{{ $product->name }}" @if($dup) tabindex="-1" @endif>{{ $product->name }}</a></h3>

        <div class="eb-pc-price">
            @if($onSale)
                <span class="eb-pc-old">৳ {{ number_format($product->price) }}</span>
            @endif
            <span class="eb-pc-now">৳ {{ number_format($current) }}</span>
        </div>

        <div class="eb-pc-rate">
            <span class="eb-stars" aria-label="{{ $rating }} out of 5">
                @for($i = 1; $i <= 5; $i++)
                    <svg viewBox="0 0 24 24" class="{{ $i <= $rating ? 'on' : '' }}"><path d="M12 2.5l2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4 6.1 20.5l1.2-6.5L2.5 9.4l6.6-.9z"/></svg>
                @endfor
            </span>
            @if($showBrand ?? false)
                <span class="eb-rate-score">{{ number_format((float) ($avgRaw ?? 0), 1) }}</span>
            @endif
            <span class="eb-rate-count">({{ $reviews }})</span>
            @if(($showChatNow ?? false) && !($chatNowBelowRating ?? false))
                <a class="eb-pc-chat-now" href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Chat about {{ $product->name }} on WhatsApp" @if($dup) tabindex="-1" @endif>Chat Now</a>
            @endif
        </div>

        @if(($showChatNow ?? false) && ($chatNowBelowRating ?? false))
            <a href="#" class="eb-pc-chat-now eb-pc-chat-now--below eb-pc-addcart-btn cart-btn" data-product-id="{{ $product->id }}" aria-label="Add {{ $product->name }} to cart" @if($dup) tabindex="-1" @endif>Add to Cart</a>
        @endif

        {{-- SKU : card er vitore, sob card e same line e --}}
        <div class="eb-pc-sku">SKU: <span>{{ $product->sku ?: '—' }}</span></div>
    </div>

    {{-- hover e card er niche khule jabe --}}
    @if(count($specs))
        <div class="eb-pc-specs">
            @foreach($specs as $spec)
                <div class="eb-pcs-row {{ $loop->index >= $specVisible ? 'eb-pcs-more' : '' }}"><b>{{ $spec['label'] }}:</b> {{ is_array($spec['value']) ? implode(', ', $spec['value']) : $spec['value'] }}</div>
            @endforeach
            @if(count($specs) > $specVisible)
                <button type="button" class="eb-pcs-dots" aria-label="Show all specifications" @if($dup) tabindex="-1" @endif><span></span><span></span><span></span></button>
            @endif
        </div>
    @endif
</article>

{{-- spec panel : hover (desktop) CSS diye, click/tap e eta open/close kore. Ek-ei bar load hoy --}}
@once
<script>
(function () {
    function setOpen(card, state) {
        card.classList.toggle('is-open', state);
        if (!state) { var sp = card.querySelector('.eb-pc-specs'); if (sp) sp.classList.remove('is-expanded'); }
        var m = card.closest('.eb-prod-marquee');
        if (m) m.classList.toggle('spec-open', state);
    }
    function closeAll(except) {
        document.querySelectorAll('.eb-pc.is-open').forEach(function (c) {
            if (c !== except) setOpen(c, false);
        });
    }
    document.addEventListener('click', function (e) {
        var dots = e.target.closest('.eb-pcs-dots');
        if (dots) { dots.closest('.eb-pc-specs').classList.add('is-expanded'); return; }
        var card = e.target.closest('.eb-pc');
        if (!card) { closeAll(); return; }
        if (e.target.closest('a,button,input,select,textarea,label')) return;
        if (!card.querySelector('.eb-pc-specs')) return;
        var willOpen = !card.classList.contains('is-open');
        closeAll(card);
        setOpen(card, willOpen);
    });
    // desktop e mouse card theke ber hole pin kora panel bondho
    document.addEventListener('mouseout', function (e) {
        var card = e.target.closest && e.target.closest('.eb-pc');
        if (!card || card.contains(e.relatedTarget)) return;
        var sp = card.querySelector('.eb-pc-specs');
        if (sp) sp.classList.remove('is-expanded');
        if (window.matchMedia('(hover:hover)').matches && card.classList.contains('is-open')) setOpen(card, false);
    });
})();
</script>
@endonce