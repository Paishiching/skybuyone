@extends('layouts.frontend.app')

@section('title', $product->name)

@section('content')
    {{-- product-card partial (.eb-pc) er style --}}
    <link rel="stylesheet" href="{{ asset('/') }}frontend/assets/css/eb-home.css?v=61">
    {{-- product details page er style --}}
    <link rel="stylesheet" href="{{ asset('/') }}frontend/assets/css/eb-product.css?v=48">

    @php
        $fallbackImg = asset('frontend/assets/images/imageIcon/image.jpg');

        // gallery : thumbnail + extra images
        $gallery = collect([$product->display_image])
            ->merge($product->productImages->map(fn ($img) => asset('storage/' . $img->image_path)))
            ->values();

        // stock + price (product.stock_quantity fallback including hole)
        $stockQty  = (int) $product->available_stock;
        $inStock   = $stockQty > 0;
        $onSale    = (bool) $product->is_on_sale;
        $unitPrice = $onSale ? $product->discount_price : $product->price;
        $percent   = ($onSale && $product->price > 0)
                        ? round((($product->price - $product->discount_price) / $product->price) * 100)
                        : 0;
        $emiMonthly = $unitPrice > 0 ? (int) round($unitPrice / 24) : 0;

        // rating
        $reviewCount = $product->reviews->count();
        $avgRaw      = $product->reviews->avg('rating') ?? 0;
        $avgRating   = (int) round($avgRaw);

        $questionCount = $product->questions->count();

        // right sidebar products
        $sideProducts = $relatedProducts->take(8);
        $hasSide      = $sideProducts->count() > 0;

        // Specification table : admin-e deya spec gulo (product_specifications table) theke.
        // Kono spec na thakle fallback hishebe Brand / Category / SKU dekhabe.
        $dbSpecs = $product->productSpecifications
            ->mapWithKeys(fn ($s) => [$s->name => $s->value])
            ->all();

        $specGroups = count($dbSpecs)
            ? ['Specification' => $dbSpecs]
            : [
                'General Information' => array_filter([
                    'Brand'        => $product->brand->name ?? null,
                    'Category'     => $product->category->name ?? null,
                    'SKU'          => $product->sku,
                    'Product Type' => $product->product_type ? ucfirst($product->product_type) : null,
                ]),
            ];

        $warrantyText = $product->warranty ?: $product->productSpecifications
            ->first(fn ($spec) => str_contains(strtolower((string) $spec->name), 'warranty'))?->value;
        $emiPlans = $product->productEmiPlans->where('is_active', true)->values();
        $emiBanks = $emiPlans->groupBy('bank_name');
        $acSearchText = implode(' ', array_filter([
            $product->name,
            $product->category->name ?? null,
            $product->subCategory->name ?? null,
        ]));
        $isAcProduct = preg_match('/\b(ac|air conditioner|air conditioning)\b/i', $acSearchText) === 1;
        $productCapacityText = $product->productSpecifications
            ->first(fn ($spec) => preg_match('/(ton|capacity|cooling)/i', (string) $spec->name))?->value;
        if (! $productCapacityText && preg_match('/\b(\d+(?:\.\d+)?)\s*(?:tons?|tonnes?)\b/i', $product->name, $capacityMatch)) {
            $productCapacityText = $capacityMatch[0];
        }

        // Capacity ar baki attribute (Color/Size chhara) : product_attributes table theke
        $extraAttrGroups = collect();
        $paRows = \App\Models\ProductAttribute::where('product_id', $product->id)
            ->get(['attribute_id', 'attribute_value_id']);

        if ($paRows->isNotEmpty()) {
            $extraAttributes = \App\Models\Attribute::whereIn('id', $paRows->pluck('attribute_id')->unique())
                ->whereNotIn('name', ['Color', 'Size'])
                ->get()
                ->keyBy('id');
            $extraValues = \App\Models\AttributeValue::whereIn('id', $paRows->pluck('attribute_value_id'))
                ->get()
                ->keyBy('id');

            $extraAttrGroups = $paRows->groupBy('attribute_id')
                ->map(function ($rows, $attrId) use ($extraAttributes, $extraValues) {
                    $attr = $extraAttributes->get($attrId);
                    if (! $attr) {
                        return null;
                    }

                    return [
                        'name'   => $attr->name,
                        'values' => $rows
                            ->map(fn ($r) => optional($extraValues->get($r->attribute_value_id))->value)
                            ->filter()
                            ->unique()
                            ->values()
                            ->all(),
                    ];
                })
                ->filter(fn ($g) => $g && count($g['values']))
                ->values();
        }

        $starSvg  = '<svg viewBox="0 0 24 24"><path d="M12 2.5l2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4 6.1 20.5l1.2-6.5L2.5 9.4l6.6-.9z"/></svg>';
        $shareUrl = urlencode(url()->current());
        $whatsappNumber = preg_replace('/[^0-9]/', '', (string) ($site->whatsapp_number ?? ''));
        $chatMessage = "Hello Buydor BD, I want to know more about {$product->name}" . ($product->sku ? " (SKU: {$product->sku})" : '') . '. ' . url()->current();
        $productChatUrl = 'https://wa.me/' . $whatsappNumber . '?text=' . rawurlencode($chatMessage);
        $emiMessage = "Hello Buydor BD, please share the current EMI plans for {$product->name}" . ($product->sku ? " (SKU: {$product->sku})" : '') . '. ' . url()->current();

        // ---------- Sponsored popup : video (optional) + offer images ----------
        $slides = [];
        $sponsoredUrl = trim((string) ($product->sponsored_video_url ?? ''));

        if ($sponsoredUrl !== '') {
            if ($product->isUploadedSponsoredVideo()) {
                $slides[] = ['type' => 'file', 'src' => $product->sponsoredVideoSrc()];
            } elseif (preg_match('~^https?://~i', $sponsoredUrl)) {
                if (preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $sponsoredUrl, $m)) {
                    $slides[] = ['type' => 'embed', 'src' => 'https://www.youtube.com/embed/' . $m[1] . '?rel=0'];
                } elseif (preg_match('~vimeo\.com/(\d+)~', $sponsoredUrl, $m)) {
                    $slides[] = ['type' => 'embed', 'src' => 'https://player.vimeo.com/video/' . $m[1]];
                } elseif (preg_match('~^https?://.+\.(mp4|webm|ogg|mov|m4v)(\?.*)?$~i', $sponsoredUrl)) {
                    $slides[] = ['type' => 'file', 'src' => $sponsoredUrl];
                }
            }
        }

        foreach ($product->offerImages as $offerImg) {
            $slides[] = ['type' => 'image', 'src' => asset('storage/' . $offerImg->image_path), 'description' => $offerImg->description];
        }

        $hasSponsored = count($slides) > 0;
        $videoSlides = array_values(array_filter($slides, fn ($slide) => $slide['type'] !== 'image'));
        $offerSlides = array_values(array_filter($slides, fn ($slide) => $slide['type'] === 'image'));
    @endphp

    <div class="pd-page">

        {{-- ================= BREADCRUMB ================= --}}
        <nav class="pd-crumb">
            <div class="container">
                <a href="{{ route('homes') }}">Home</a>
                @if($product->category)
                    <span>&rsaquo;</span>
                    <a href="{{ route('categories.shop', ['category' => $product->category->slug]) }}">{{ $product->category->name }}</a>
                @endif
                @if(!empty($product->subCategory))
                    <span>&rsaquo;</span>
                    <a href="{{ route('categories.shop', ['category' => $product->category->slug ?? '']) }}">{{ $product->subCategory->name }}</a>
                @endif
                <span>&rsaquo;</span>
                <span class="pd-crumb-now">{{ $product->name }}</span>
            </div>
        </nav>

        {{-- ================= TOP : gallery + info (one white card) ================= --}}
        <div class="container">
            <div class="pd-card pd-top">
                <div class="row g-4">

                    {{-- ---------- Gallery ---------- --}}
                    <div class="col-lg-5">
                        <div class="pd-gallery">
                            @if($gallery->count() > 1)
                                <div class="pd-thumbs">
                                    @foreach($gallery as $src)
                                        <div class="pd-thumb {{ $loop->first ? 'active' : '' }}">
                                            <img src="{{ $src }}" alt="{{ $product->name }}" onerror="this.onerror=null;this.src='{{ $fallbackImg }}';">
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            <div class="pd-main" id="mainImageBox">
                                <img src="{{ $gallery->first() }}" alt="{{ $product->name }}" id="mainProductImage"
                                     onerror="this.onerror=null;this.src='{{ $fallbackImg }}';">
                                <button type="button" class="pd-zoom-btn" aria-label="Expand product image" title="Expand image"
                                        onclick="window.open(document.getElementById('mainProductImage').src,'_blank','noopener')">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h6v6"/><path d="M9 21H3v-6"/><path d="M21 3l-7 7"/><path d="M3 21l7-7"/></svg>
                                </button>
                                @if($gallery->count() > 1)
                                    <div class="pd-dots" aria-hidden="true">
                                        @foreach($gallery as $src)
                                            <span class="{{ $loop->first ? 'active' : '' }}"></span>
                                        @endforeach
                                    </div>
                                    <span class="pd-count"><b id="pdCountNow">1</b>/{{ $gallery->count() }}</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- ---------- Product info ---------- --}}
                    <div class="col-lg-7">
                        <div class="pd-info">

                            {{-- mobile breadcrumb (gallery er niche) --}}
                            <nav class="pd-mcrumb" aria-label="Breadcrumb">
                                <a href="{{ route('homes') }}">Home</a>
                                @if($product->category)
                                    <span>&rsaquo;</span>
                                    <a href="{{ route('categories.shop', ['category' => $product->category->slug]) }}">{{ $product->category->name }}</a>
                                @endif
                                @if(!empty($product->subCategory))
                                    <span>&rsaquo;</span>
                                    <a href="{{ route('categories.shop', ['category' => $product->category->slug ?? '']) }}">{{ $product->subCategory->name }}</a>
                                @endif
                            </nav>

                            {{-- brand pills (desktop: two pills | mobile: one compact pill) --}}
                            <div class="pd-brand-pill">
                                <span class="pd-brand-part pd-brand-part-main">
                                    <span class="pd-brand-ico">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                    </span>
                                    <span class="pd-brand-name">{{ $product->brand->name ?? 'Buydor BD' }}</span>
                                </span>
                                <span class="pd-brand-dot">&bull;</span>
                                <span class="pd-brand-part pd-brand-part-auth">
                                    <svg class="pd-brand-verified" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l2.4 1.8 3-.1 1.2 2.7 2.7 1.2-.1 3L23 13l-1.8 2.4.1 3-2.7 1.2-1.2 2.7-3-.1L12 23l-2.4-1.8-3 .1-1.2-2.7-2.7-1.2.1-3L1 13l1.8-2.4-.1-3 2.7-1.2L6.6 3.7l3 .1L12 2zm-1.1 13.6l5.5-5.5-1.4-1.4-4.1 4.1-1.9-1.9-1.4 1.4 3.3 3.3z"/></svg>
                                    <span class="pd-brand-auth"><span class="pd-auth-long">100% Original Product</span><span class="pd-auth-short">100% Original</span></span>
                                </span>
                            </div>

                            <div class="pd-title-row">
                                <h1 class="pd-title">{{ $product->name }}</h1>
                            </div>

                            {{-- price --}}
                            <div class="pd-price-row">
                                <span class="pd-price" id="unitPriceDisplay" data-unit-price="{{ $unitPrice }}">Tk {{ number_format($unitPrice) }}</span>
                                @if($onSale)
                                    <span class="pd-old">Tk {{ number_format($product->price) }}</span>
                                    <span class="pd-off">-{{ $percent }}% OFF</span>
                                    <span class="pd-sep">|</span>
                                    <span class="pd-save">Save Tk {{ number_format($product->price - $unitPrice) }}</span>
                                @endif
                            </div>

                            <div class="pd-offer-div" aria-hidden="true"></div>

                            <div class="pd-rating-line">
                                <span class="pd-stars">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <span class="pd-star {{ $i <= $avgRating ? 'on' : '' }}">{!! $starSvg !!}</span>
                                    @endfor
                                </span>
                                <b class="pd-rating-score">{{ number_format($avgRaw, 1) }}</b>
                                <a href="#sec-reviews" class="pd-reviews-link">({{ $reviewCount }} Customer reviews)</a>
                                <span class="pd-line-sep pd-meta-extra">|</span>
                                <span class="pd-sku-line pd-meta-extra">SKU: {{ $product->sku ?: 'N/A' }}</span>
                            </div>

                            <div class="pd-trust-row">
                                <span class="pd-trust-item">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                                    Official Warranty
                                </span>
                                <span class="pd-trust-item">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                                    100% Authentic
                                </span>
                                <span class="pd-trust-item">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                                    Free Delivery &amp; Installation
                                </span>
                            </div>

                            @if(!empty($product->short_description))
                                <div class="pd-short">{!! $product->short_description !!}</div>
                            @endif

                            {{-- Capacity (left half) + Tonnage Calculation (right half) --}}
                            @if($isAcProduct || $extraAttrGroups->count())
                                <div class="pd-ac-row">
                                    {{-- Capacity ar baki attribute --}}
                                    @foreach($extraAttrGroups as $group)
                                        <div class="pd-ac-half pd-ac-capacity pd-variant">
                                            <span class="pd-label">{{ $group['name'] }}<span class="pd-colon">:</span></span>
                                            <div class="pd-sizes pd-attr-group" data-attr-name="{{ $group['name'] }}">
                                                @foreach($group['values'] as $i => $val)
                                                    <button type="button" class="pd-attr-opt {{ $i === 0 ? 'is-selected' : '' }}">{{ $val }}</button>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach

                                    @if($isAcProduct)
                                        <div class="pd-ac-half">
                                            <div class="pd-tonnage-entry">
                                                <div><span class="pd-tonnage-eyebrow">AC ROOM GUIDE</span><strong>Tonnage Calculation</strong><small id="tonnagePersistentResult">Get an estimated AC capacity for your room</small></div>
                                                <button type="button" id="openTonnageCalculator" aria-haspopup="dialog" aria-controls="tonnageCalculatorDialog">Calculate <span aria-hidden="true">â€º</span></button>
                                            </div>
                                        </div>
                                    @endif
                                </div>

                                <style>
                                    .pd-ac-row{display:flex;flex-wrap:wrap;gap:14px;margin:14px 0}
                                    .pd-ac-half{flex:1 1 calc(50% - 7px);min-width:0}
                                    .pd-ac-capacity{padding:14px 16px;border:1px solid var(--pd-line);border-radius:10px;background:#fff}
                                    .pd-ac-capacity .pd-label{display:block;margin-bottom:10px}
                                    .pd-ac-row .pd-tonnage-entry{margin:0;height:100%;flex-wrap:wrap}
                                    .pd-ac-row .pd-tonnage-entry small{max-width:100%}
                                    .pd-attr-opt{min-width:42px;height:36px;padding:0 12px;border:1px solid var(--pd-line);border-radius:8px;background:#fff;color:var(--pd-navy);font-size:13px;font-weight:600;cursor:pointer;transition:all .2s}
                                    .pd-attr-opt:hover{border-color:var(--pd-orange);color:var(--pd-orange)}
                                    .pd-attr-opt.is-selected{background:var(--pd-navy);border-color:var(--pd-navy);color:#fff}
                                    @media (max-width:575px){
                                        .pd-ac-half{flex:1 1 100%}
                                    }
                                </style>
                                <script>
                                    document.querySelectorAll('.pd-attr-group').forEach(function (group) {
                                        group.querySelectorAll('.pd-attr-opt').forEach(function (btn) {
                                            btn.addEventListener('click', function () {
                                                group.querySelectorAll('.pd-attr-opt').forEach(function (x) { x.classList.remove('is-selected'); });
                                                btn.classList.add('is-selected');
                                            });
                                        });
                                    });
                                </script>
                            @endif

                            {{-- color / size --}}
                            @if($product->colorValues->count() || $product->sizeValues->count())
                                <div class="pd-variants">
                                    @if($product->colorValues->count())
                                        <div class="pd-variant pd-variant-color">
                                            <span class="pd-color-head">
                                                <span class="pd-label">Color<span class="pd-colon">:</span></span>
                                                <span class="pd-color-name" id="selectedColorName">{{ $product->colorValues->first()->value }}</span>
                                            </span>
                                            <div class="pd-swatches">
                                                @foreach($product->colorValues as $i => $color)
                                                    <button type="button" class="pd-swatch {{ $i === 0 ? 'is-selected' : '' }}"
                                                            data-color="{{ $color->value }}" title="{{ $color->value }}"
                                                            style="background:{{ $color->value }};"></button>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                    @if($product->sizeValues->count())
                                        <div class="pd-variant pd-variant-size">
                                            <span class="pd-label"><span class="pd-select-d">Select </span>Size<span class="pd-colon">:</span></span>
                                            <div class="pd-sizes">
                                                @foreach($product->sizeValues as $i => $size)
                                                    <button type="button" class="pd-size {{ $i === 0 ? 'is-selected' : '' }}">{{ $size->value }}</button>
                                                @endforeach
                                            </div>
                                            <a href="{{ $productChatUrl }}" target="_blank" rel="noopener noreferrer" class="pd-size-guide" aria-label="Ask for size guide on WhatsApp">
                                                Size Guide
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                            </a>
                                        </div>
                                    @endif
                                </div>
                            @endif

                            {{-- quantity --}}
                            <div class="pd-qty-share">
                                <div class="pd-qty-row">
                                    <span class="pd-label"><span class="pd-qty-long">Quantity:</span><span class="pd-qty-short">Qty:</span></span>
                                    <div class="pd-qty">
                                        <button type="button" id="qtyMinus" aria-label="Decrease quantity">&minus;</button>
                                        <input type="text" inputmode="numeric" value="1" id="qtyInput" data-stock="{{ $stockQty }}">
                                        <button type="button" id="qtyPlus" aria-label="Increase quantity">+</button>
                                    </div>
                                    <span class="pd-avail {{ $inStock ? 'is-in' : 'is-out' }}">{{ $inStock ? $stockQty.' in stock' : 'Out of stock' }}</span>
                                </div>
                                <div class="pd-total" id="totalPriceBox">
                                    <strong>Total:</strong>
                                    <span id="totalPriceDisplay">Tk {{ number_format($unitPrice) }}</span>
                                </div>
                            </div>

                            {{-- mobile main action buttons (reference style, no sticky bar) --}}
                            <div class="pd-mactions">
                                <button type="button" class="pd-mbtn pd-mbtn-cart js-add-to-cart" data-product-id="{{ $product->id }}" {{ $inStock ? '' : 'disabled' }}>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/></svg>
                                    Add To Cart
                                </button>
                                <button type="button" class="pd-mbtn pd-mbtn-buy js-buy-now" data-product-id="{{ $product->id }}" {{ $inStock ? '' : 'disabled' }}>Buy Now</button>
                            </div>

                            {{-- quantity section er por : action buttons + share --}}
                            <div class="pd-after-qty">
                                <div class="pd-action-row">
                                    <a href="{{ route('compare.index') }}?product_id={{ $product->id }}" class="pd-compare-btn" title="Add to compare">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 8h15l-3.5-3.5"/><path d="M20 16H5l3.5 3.5"/></svg>
                                        <span>Compare</span>
                                    </a>
                                    <a href="{{ route('wishlist.index') }}?product_id={{ $product->id }}" class="pd-wish-btn" title="Add to wishlist" aria-label="Add to wishlist">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-8-5.2-8-11a4.8 4.8 0 0 1 8-3.5A4.8 4.8 0 0 1 20 10c0 5.8-8 11-8 11z"/></svg>
                                        <span class="pd-wish-label"><span class="pd-wish-long">Add to Wishlist</span><span class="pd-wish-short">Wishlist</span></span>
                                    </a>
                                    <a href="{{ $productChatUrl }}" target="_blank" rel="noopener noreferrer" class="pd-chat-action" aria-label="Chat about {{ $product->name }} on WhatsApp">
                                        <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 3C6.9 3 2.8 6.9 2.8 11.7c0 2.3.9 4.4 2.5 6L4 21.2l3.7-1.5c1.3.5 2.7.8 4.3.8 5.1 0 9.2-3.9 9.2-8.7S17.1 3 12 3zm0 15.7c-1.4 0-2.7-.3-3.9-.9l-.3-.1-2.2.9.6-2.1-.2-.3c-1.2-1.3-1.9-2.9-1.9-4.6C4.1 7.9 7.6 4.9 12 4.9s7.9 3 7.9 6.8-3.5 7-7.9 7zm4.4-5.1c-.2-.1-1.4-.7-1.6-.8-.2-.1-.4-.1-.5.1-.1.2-.6.8-.7.9-.1.2-.3.2-.5.1-.2-.1-1-.4-1.9-1.2-.7-.6-1.2-1.4-1.3-1.6-.1-.2 0-.4.1-.5l.4-.5c.1-.1.2-.3.2-.4.1-.2 0-.3 0-.4-.1-.1-.5-1.3-.7-1.8-.2-.5-.4-.4-.5-.4h-.4c-.2 0-.4.1-.6.3-.2.2-.8.8-.8 1.9s.8 2.2.9 2.4c.1.2 1.6 2.5 3.9 3.5.5.2.9.4 1.3.5.5.2 1 .1 1.4.1.4-.1 1.4-.6 1.6-1.1.2-.6.2-1 .1-1.1-.1-.1-.3-.2-.5-.3z"/></svg>
                                        <span class="pd-chat-now-txt">Chat Now</span>
                                        <span class="pd-chat-with-txt">Chat with Us</span>
                                    </a>
                                </div>

                                <div class="pd-share">
                                    <span class="pd-label">Share on:</span>
                                    <a href="https://www.facebook.com/sharer/sharer.php?u={{ $shareUrl }}" target="_blank" rel="noopener" aria-label="Share on Facebook">
                                        <svg viewBox="0 0 24 24" fill="currentColor"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg>
                                    </a>
                                    <a href="https://wa.me/?text={{ $shareUrl }}" target="_blank" rel="noopener" aria-label="Share on WhatsApp">
                                        <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.6a9.4 9.4 0 0 0-8 14.3L2.6 21.4l4.6-1.3A9.4 9.4 0 1 0 12 2.6zm0 17a7.6 7.6 0 0 1-3.9-1.1l-.4-.2-2.3.6.6-2.2-.2-.4A7.6 7.6 0 1 1 12 19.6zm4.3-5.7c-.2-.1-1.4-.7-1.6-.8-.2-.1-.4-.1-.5.1-.1.2-.6.8-.7.9-.1.2-.3.2-.5.1-.2-.1-1-.4-1.9-1.2-.7-.6-1.2-1.4-1.3-1.6-.1-.2 0-.4.1-.5l.4-.5c.1-.1.2-.3.2-.4.1-.2 0-.3 0-.4-.1-.1-.5-1.3-.7-1.8-.2-.5-.4-.4-.5-.4h-.4c-.2 0-.4.1-.6.3-.2.2-.8.8-.8 1.9s.8 2.2.9 2.4c.1.2 1.6 2.5 3.9 3.5.5.2.9.4 1.3.5.5.2 1 .1 1.4.1.4-.1 1.4-.6 1.6-1.1.2-.6.2-1 .1-1.1-.1-.1-.3-.2-.5-.3z"/></svg>
                                    </a>
                                    <a href="https://pinterest.com/pin/create/button/?url={{ $shareUrl }}&description={{ urlencode($product->name) }}" target="_blank" rel="noopener" aria-label="Share on Pinterest">
                                        <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 0 0-3.6 19.3c-.1-.8-.2-2 0-2.9l1.2-5s-.3-.6-.3-1.5c0-1.4.8-2.5 1.9-2.5.9 0 1.3.7 1.3 1.5 0 .9-.6 2.2-.9 3.5-.3 1.1.5 1.9 1.6 1.9 1.9 0 3.4-2 3.4-5 0-2.6-1.9-4.4-4.5-4.4-3.1 0-4.9 2.3-4.9 4.7 0 .9.4 1.9.8 2.4.1.1.1.2.1.3l-.3 1.3c0 .2-.2.3-.4.2-1.4-.7-2.2-2.7-2.2-4.4 0-3.6 2.6-6.9 7.5-6.9 3.9 0 7 2.8 7 6.6 0 3.9-2.5 7.1-5.9 7.1-1.2 0-2.3-.6-2.6-1.3l-.7 2.8c-.3 1-.9 2-1.3 2.7A10 10 0 1 0 12 2z"/></svg>
                                    </a>
                                    <button type="button" id="copyLinkBtn" aria-label="Copy link">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.5.5l2-2a5 5 0 0 0-7-7l-1.1 1.1"/><path d="M14 11a5 5 0 0 0-7.5-.5l-2 2a5 5 0 0 0 7 7l1.1-1.1"/></svg>
                                    </button>
                                </div>
                            </div>

                            {{-- mobile trust list (reference style) --}}
                            <div class="pd-mtrust">
                                <div class="pd-mtrust-item">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M1 3h15v13H1z"/><path d="M16 8h4l3 3v5h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                                    Free Inside Dhaka Delivery within 2-3 Days
                                </div>
                                <div class="pd-mtrust-item">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
                                    7 Days Easy Return &amp; Exchange
                                </div>
                                <div class="pd-mtrust-item">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2"/><path d="M6 12h.01M18 12h.01"/></svg>
                                    Cash on Delivery Available
                                </div>
                            </div>

                            {{-- desktop buttons (mobile e inline buttons) --}}
                            <div class="pd-actions d-none d-lg-flex">
                                <button type="button" class="pd-btn pd-btn-cart js-add-to-cart" data-product-id="{{ $product->id }}" {{ $inStock ? '' : 'disabled' }}>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M6 7h12l1 13H5z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>
                                    Add To Cart
                                </button>
                                <button type="button" class="pd-btn pd-btn-buy js-buy-now" data-product-id="{{ $product->id }}" {{ $inStock ? '' : 'disabled' }}>Buy Now</button>
                            </div>

                        </div>
                    </div>

                </div>
            </div>
        </div>

        {{-- ================= BODY : sections (left) + products (right) ================= --}}
        <div class="container pd-body">
            <div class="row g-3 pd-body-row {{ $hasSide ? 'has-side' : '' }}">

                <div class="col-lg-{{ $hasSide ? 5 : 12 }} pd-main-col">

                    {{-- section nav (click = scroll to section) --}}
                    <div class="pd-tabs" id="pdTabs">
                        @if($hasSponsored)
                            <a class="pd-tab-sponsored active" href="#sec-sponsored">
                                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.5l2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4 6.1 20.5l1.2-6.5L2.5 9.4l6.6-.9z"/></svg>
                                Offer
                            </a>
                        @endif
                        <a class="{{ $hasSponsored ? '' : 'active' }}" href="#sec-spec">Specifications</a>
                        <a href="#sec-desc">Description</a>
                        <a href="#sec-reviews"><span class="pd-tab-long">Customer Reviews ({{ $reviewCount }})</span><span class="pd-tab-short">Reviews ({{ $reviewCount }})</span></a>
                        <a href="#sec-questions">Questions ({{ $questionCount }})</a>
                    </div>

                    @if($hasSponsored)
                        <section class="pd-card pd-section" id="sec-sponsored">
                            <h3 class="pd-h">Offer</h3>
                            <div class="pd-sponsored-list">
                                @foreach($videoSlides as $s)
                                    <article class="pd-sponsored-item">
                                        @if($s['type'] === 'embed')
                                            <div class="pd-sponsored-video"><iframe src="{{ $s['src'] }}" title="Sponsored video {{ $loop->iteration }}" allow="accelerometer; encrypted-media; picture-in-picture; fullscreen" allowfullscreen loading="lazy"></iframe></div>
                                        @else
                                            <div class="pd-sponsored-video"><video src="{{ $s['src'] }}" controls preload="metadata" playsinline></video></div>
                                        @endif
                                    </article>
                                @endforeach
                                @if(count($offerSlides))
                                    <div class="pd-sponsored-images">
                                        @foreach($offerSlides as $s)
                                            <article class="pd-sponsored-item">
                                                <img class="pd-sponsored-image" src="{{ $s['src'] }}" alt="Sponsored offer {{ $loop->iteration }}" loading="lazy" onerror="this.onerror=null;this.src='{{ $fallbackImg }}';">
                                                @if(!empty($s['description']))<p class="pd-sponsored-description">{{ $s['description'] }}</p>@endif
                                            </article>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </section>
                    @endif

                    {{-- ---------- Specification ---------- --}}
                    <section class="pd-card pd-section" id="sec-spec">
                        <h3 class="pd-h"><span class="pd-h-full">Key Specifications</span><span class="pd-h-mob">Key Specifications</span></h3>
                        <div class="pd-spec-scroll" tabindex="0" aria-label="Product specifications; scroll horizontally to view all details">
                            <table class="pd-spec-table">
                                <tbody>
                                    @foreach($specGroups as $groupName => $rows)
                                        @if(count($rows))
                                            <tr class="pd-spec-group"><td colspan="2">{{ $groupName }}</td></tr>
                                            @foreach($rows as $label => $value)
                                                <tr><th>{{ $label }}</th><td>{{ $value }}</td></tr>
                                            @endforeach
                                        @endif
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </section>

                    {{-- ---------- Descriptions ---------- --}}
                    <section class="pd-card pd-section" id="sec-desc">
                        <h3 class="pd-h">Description</h3>
                        @if(!empty($product->short_description))
                            <div class="pd-desc-short">{!! $product->short_description !!}</div>
                        @endif
                        <div class="pd-desc">
                            @if(!empty($product->description))
                                {!! $product->description !!}
                            @else
                                <p class="pd-muted">No description available.</p>
                            @endif
                        </div>
                    </section>

                    {{-- ---------- Questions ---------- --}}
                    <section class="pd-card pd-section" id="sec-questions">
                        <div class="pd-sec-head">
                            <div>
                                <h3 class="pd-h">Questions ({{ $questionCount }})</h3>
                                <p class="pd-sub">Have question about this product? Get specific details about this product from expert.</p>
                            </div>
                                <button type="button" class="pd-outline-btn" id="askToggle" onclick="document.getElementById('askForm').classList.toggle('is-open')">Ask Question</button>
                        </div>

                        @if(session('question_success'))
                            <div class="alert alert-success" role="status">{{ session('question_success') }}</div>
                        @endif

                        <form action="{{ route('products.questions.store', $product->slug) }}" method="POST" class="pd-form pd-collapsible {{ $errors->has('question') ? 'is-open' : '' }}" id="askForm">
                            @csrf
                            @error('question')<div class="alert alert-danger" role="alert">{{ $message }}</div>@enderror
                            <textarea name="question" rows="3" maxlength="2000" placeholder="Write your question" required>{{ old('question') }}</textarea>
                            <button type="submit" class="pd-btn pd-btn-buy pd-btn-auto">Submit Question</button>
                        </form>

                        @if($questionCount)
                            <div class="pd-question-list">
                                @foreach($product->questions as $question)
                                    <article class="pd-question-item">
                                        <strong>{{ $question->user?->name ?? 'Guest' }}</strong>
                                        <p>{{ $question->question }}</p>
                                        <small>{{ optional($question->created_at)->format('F j, Y') }}</small>
                                    </article>
                                @endforeach
                            </div>
                        @else
                            <div class="pd-empty">
                                <span class="pd-empty-ico">
                                    <svg viewBox="0 0 24 24" fill="currentColor"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20.5l1.3-4.7A8 8 0 1 1 21 12z"/><circle cx="8.5" cy="12" r="1.2" fill="#fff"/><circle cx="12.5" cy="12" r="1.2" fill="#fff"/><circle cx="16.5" cy="12" r="1.2" fill="#fff"/></svg>
                                </span>
                                <p>There are no questions asked yet. Be the first one to ask a question.</p>
                            </div>
                        @endif
                    </section>

                    {{-- ---------- Reviews ---------- --}}
                    <section class="pd-card pd-section" id="sec-reviews">
                        <div class="pd-sec-head">
                            <div>
                                <h3 class="pd-h">Reviews ({{ $reviewCount }})</h3>
                                <p class="pd-sub">Ratings &amp; Reviews of {{ $product->name }}</p>
                            </div>
                            <button type="button" class="pd-outline-btn" id="reviewToggle" onclick="document.getElementById('reviewDialog').showModal()">Write a Review</button>
                        </div>

                        @if(session('success'))
                            <div class="alert alert-success" role="status">{{ session('success') }}</div>
                        @endif

                        <dialog class="pd-review-dialog" id="reviewDialog" aria-labelledby="reviewDialogTitle">
                            <div class="pd-review-dialog-head">
                                <h3 class="pd-h" id="reviewDialogTitle">Write a Review</h3>
                                <button type="button" class="pd-review-dialog-close" id="closeReviewDialog" aria-label="Close" onclick="document.getElementById('reviewDialog').close()">&times;</button>
                            </div>
                            <form action="{{ route('products.reviews.store', $product->slug) }}" method="POST" class="pd-form" id="reviewForm">
                                @csrf
                                <input type="hidden" name="rating" id="ratingInput" value="{{ old('rating') }}">
                                @if($errors->any())
                                    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                                @endif

                                <div class="pd-star-pick">
                                    <span>Your rating:</span>
                                    <span class="pd-stars" id="starPick">
                                        @for ($i = 1; $i <= 5; $i++)
                                            <button type="button" class="pd-star {{ (int) old('rating', 0) >= $i ? 'on' : '' }}" data-value="{{ $i }}" aria-label="{{ $i }} star" aria-pressed="{{ (int) old('rating', 0) >= $i ? 'true' : 'false' }}" onclick="var rating={{ $i }};document.getElementById('ratingInput').value=rating;this.parentElement.querySelectorAll('.pd-star').forEach(function(star){var selected=Number(star.dataset.value)<=rating;star.classList.toggle('on',selected);star.setAttribute('aria-pressed',selected?'true':'false')})">{!! $starSvg !!}</button>
                                        @endfor
                                    </span>
                                </div>
                                <div class="row g-2">
                                    <div class="col-md-6"><input type="text" name="name" placeholder="Name" value="{{ old('name', auth()->user()->name ?? '') }}" required></div>
                                    <div class="col-md-6"><input type="email" name="email" placeholder="Email" value="{{ old('email', auth()->user()->email ?? '') }}" required></div>
                                    <div class="col-12"><textarea name="comment" rows="4" placeholder="Message" required>{{ old('comment') }}</textarea></div>
                                    <div class="col-12"><button type="submit" class="pd-btn pd-btn-buy pd-btn-auto">Submit Review</button></div>
                                </div>
                            </form>
                        </dialog>

                        {{-- summary --}}
                        <div class="pd-rating-box">
                            <div class="pd-rating-avg">
                                <div class="pd-avg-num">{{ number_format($avgRaw, 1) }}<small>/5</small></div>
                                <span class="pd-stars">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <span class="pd-star {{ $i <= $avgRating ? 'on' : '' }}">{!! $starSvg !!}</span>
                                    @endfor
                                </span>
                                <span class="pd-avg-note">{{ $reviewCount }} {{ \Illuminate\Support\Str::plural('Rating', $reviewCount) }}</span>
                            </div>

                            <div class="pd-rating-bars">
                                @for ($n = 5; $n >= 1; $n--)
                                    @php
                                        $cnt = $product->reviews->where('rating', $n)->count();
                                        $pct = $reviewCount > 0 ? round(($cnt / $reviewCount) * 100) : 0;
                                    @endphp
                                    <div class="pd-bar-row">
                                        <span class="pd-stars pd-stars-sm">
                                            @for ($s = 1; $s <= 5; $s++)
                                                <span class="pd-star {{ $s <= $n ? 'on' : '' }}">{!! $starSvg !!}</span>
                                            @endfor
                                        </span>
                                        <span class="pd-bar"><i style="width:{{ $pct }}%"></i></span>
                                        <span class="pd-bar-cnt">{{ $cnt }}</span>
                                    </div>
                                @endfor
                            </div>
                        </div>

                        {{-- review list (scrollable) --}}
                        @if($reviewCount)
                            <div class="pd-review-list">
                                @foreach($product->reviews as $review)
                                    <div class="pd-review">
                                        <span class="pd-avatar">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="9" r="3.5"/><path d="M5 20c1-4 4-5.5 7-5.5s6 1.5 7 5.5"/></svg>
                                        </span>
                                        <div class="pd-review-body">
                                            <div class="pd-review-head">
                                                <strong>{{ $review->customer_name ?? $review->customer?->name ?? 'Anonymous' }}</strong>
                                                <span class="pd-review-meta">
                                                    <span class="pd-stars pd-stars-sm">
                                                        @for ($i = 1; $i <= 5; $i++)
                                                            <span class="pd-star {{ $i <= $review->rating ? 'on' : '' }}">{!! $starSvg !!}</span>
                                                        @endfor
                                                    </span>
                                                    <span class="pd-review-date">{{ optional($review->created_at)->format('F j, Y') }}</span>
                                                </span>
                                            </div>
                                            <p>{{ $review->comment }}</p>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="pd-muted pd-no-review">No reviews yet. Be the first to review this product!</p>
                        @endif
                    </section>

                </div>{{-- /left column --}}

                {{-- ---------- Right sidebar : products ---------- --}}
                @if($hasSide)
                    <div class="col-lg-7 pd-side-col">
                        <aside class="pd-card pd-side">
                            <h4 class="pd-side-title">Related Products</h4>
                            <p class="pd-side-sub">You might also like</p>
                            <div class="pd-side-list">
                                <div class="eb-prod-track">
                                    <div class="eb-prod-group">
                                        @foreach($sideProducts as $sideProduct)
                                            @include('frontend.partials.product-card', ['product' => $sideProduct, 'showChatNow' => true, 'chatNowBelowRating' => true, 'duplicate' => false])
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </aside>
                    </div>
                @endif

            </div>
        </div>

        {{-- ================= MOBILE STICKY BAR : Add To Cart + Buy Now ================= --}}
        <div class="pd-sticky">
            <button type="button" class="pd-btn pd-btn-cart js-add-to-cart" data-product-id="{{ $product->id }}" {{ $inStock ? '' : 'disabled' }}>Add To Cart</button>
            <button type="button" class="pd-btn pd-btn-buy js-buy-now" data-product-id="{{ $product->id }}" {{ $inStock ? '' : 'disabled' }}>Buy Now</button>
        </div>

        @if($isAcProduct)
            <dialog class="pd-tonnage-dialog" id="tonnageCalculatorDialog" aria-labelledby="tonnageDialogTitle">
                <div class="pd-tonnage-head">
                    <div><span class="pd-tonnage-eyebrow">AIR CONDITIONER ROOM GUIDE</span><h2 id="tonnageDialogTitle">Tonnage Calculator</h2><p>Answer a few quick questions to estimate your roomâ€™s cooling capacity.</p></div>
                    <button type="button" id="closeTonnageCalculator" aria-label="Close calculator">&times;</button>
                </div>
                <div class="pd-tonnage-example"><span>Want to preview it?</span><button type="button" id="useSampleTonnage">Show a sample result</button></div>
                <form id="tonnageCalculatorForm" class="pd-tonnage-form">
                    <label>Room Size (SQFT)<select name="room_size" required><option value="" selected disabled>Select room size</option><option value="12000">Up to 120 sqft</option><option value="18000">121â€“180 sqft</option><option value="24000">181â€“300 sqft</option><option value="30000">301â€“400 sqft</option><option value="36000">401â€“500 sqft</option><option value="48000">501â€“650 sqft</option><option value="0">Over 650 sqft</option></select></label>
                    <label>Walls Exposed to Sunlight<select name="sun_walls" required><option value="" selected disabled>Select number of walls</option><option value="-0.10">0 walls (shaded)</option><option value="0">1â€“2 walls</option><option value="0.10">3â€“4 walls (sunny)</option></select></label>
                    <label>Wall Type<select name="wall_type" required><option value="" selected disabled>Select wall type</option><option value="-0.05">Well insulated</option><option value="0">Standard brick/concrete</option><option value="0.10">Poorly insulated/lightweight</option></select></label>
                    <label>Room Position<select name="room_position" required><option value="" selected disabled>Select room position</option><option value="0">Ground or middle floor</option><option value="0.10">Top floor / roof exposed</option></select></label>
                    <label>Number of Windows<select name="windows" required><option value="" selected disabled>Select number of windows</option><option value="0">0</option><option value="1">1</option><option value="2">2</option><option value="3">3</option><option value="4">4 or more</option></select></label>
                    <label>Number of Doors<select name="doors" required><option value="" selected disabled>Select number of doors</option><option value="1">1</option><option value="2">2</option><option value="3">3 or more</option></select></label>
                    <label>Number of People<select name="people" required><option value="" selected disabled>Select number of people</option><option value="2">1â€“2</option><option value="3">3</option><option value="4">4</option><option value="5">5 or more</option></select></label>
                    <button class="pd-tonnage-submit" type="submit">Check Result</button>
                </form>
                <div class="pd-tonnage-result" id="tonnageCalculatorResult" aria-live="polite" hidden></div>
                <p class="pd-tonnage-note">Your room recommendation does not change the selected product. Selected product: <strong>{{ $product->name }}</strong>. Product capacity: <strong>{{ $productCapacityText ?: 'not specified' }}</strong>. Please choose a product whose capacity matches the recommendation before ordering.</p>
            </dialog>
            <script>
                (function () {
                    var dialog = document.getElementById('tonnageCalculatorDialog');
                    var open = document.getElementById('openTonnageCalculator');
                    var close = document.getElementById('closeTonnageCalculator');
                    var form = document.getElementById('tonnageCalculatorForm');
                    var result = document.getElementById('tonnageCalculatorResult');
                    var persistentResult = document.getElementById('tonnagePersistentResult');
                    var sample = document.getElementById('useSampleTonnage');
                    if (!dialog || !open || !close || !form || !result) return;

                    function selectedText(name) {
                        var field = form.elements.namedItem(name);
                        return field && field.selectedOptions.length ? field.selectedOptions[0].text : '';
                    }

                    function saveAcSpec(capacity, btu) {
                        window.productAcSpec = {
                            capacity: capacity,
                            btu: btu,
                            product_capacity: @json($productCapacityText ?: 'Not specified'),
                            room_size: selectedText('room_size'),
                            sun_walls: selectedText('sun_walls'),
                            wall_type: selectedText('wall_type'),
                            room_position: selectedText('room_position'),
                            windows: selectedText('windows'),
                            doors: selectedText('doors'),
                            people: selectedText('people')
                        };
                        fetch("{{ route('cart.ac-spec') }}", {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content'),
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({ product_id: @json($product->id), ac_spec: window.productAcSpec })
                        }).then(function (response) { return response.ok ? response.json() : null; })
                          .then(function (data) { if (data && data.updated_items > 0 && window.loadMiniCart) window.loadMiniCart(true); })
                          .catch(function () {});
                    }

                    open.addEventListener('click', function () { if (dialog.showModal) dialog.showModal(); });
                    close.addEventListener('click', function () { dialog.close(); });
                    dialog.addEventListener('click', function (event) { if (event.target === dialog) dialog.close(); });

                    if (sample) sample.addEventListener('click', function () {
                        [['room_size', '18000'], ['sun_walls', '0'], ['wall_type', '0'], ['room_position', '0'], ['windows', '1'], ['doors', '1'], ['people', '2']].forEach(function (pair) {
                            form.elements.namedItem(pair[0]).value = pair[1];
                        });
                        form.requestSubmit();
                    });

                    form.addEventListener('submit', function (event) {
                        event.preventDefault();
                        if (!form.reportValidity()) return;
                        var data = new FormData(form);
                        var base = Number(data.get('room_size'));
                        var sun = Number(data.get('sun_walls'));
                        var wall = Number(data.get('wall_type'));
                        var position = Number(data.get('room_position'));
                        var windows = Number(data.get('windows'));
                        var doors = Number(data.get('doors'));
                        var people = Number(data.get('people'));
                        result.hidden = false;

                        if (base === 0) {
                            saveAcSpec('Professional sizing recommended', null);
                            result.innerHTML = '<span>Room is larger than this quick guide</span><strong>Personalized sizing recommended</strong><small>Please ask an AC professional to calculate the cooling load.</small>';
                            if (persistentResult) persistentResult.textContent = 'Large room: ask an AC professional for sizing before ordering.';
                            return;
                        }

                        var btu = Math.round((base * (1 + sun + wall + position)) + (Math.max(0, windows - 1) * 300) + (Math.max(0, doors - 1) * 250) + (Math.max(0, people - 2) * 600));
                        var capacities = [1, 1.5, 2, 2.5, 3, 4, 5];
                        var tons = capacities.find(function (value) { return btu <= value * 12000; });
                        if (tons) {
                            saveAcSpec(tons + ' Ton', btu);
                            result.innerHTML = '<span>Estimated AC Capacity</span><strong>' + tons + ' Ton</strong><small>Approx. ' + btu.toLocaleString() + ' BTU/hour</small>';
                            if (persistentResult) persistentResult.textContent = 'Room recommendation: ' + tons + ' Ton. The selected product stays the same.';
                        } else {
                            saveAcSpec('Professional sizing recommended', btu);
                            result.innerHTML = '<span>Estimated cooling load</span><strong>' + btu.toLocaleString() + ' BTU/hour</strong><small>Please ask an AC professional to size this room.</small>';
                            if (persistentResult) persistentResult.textContent = 'Ask an AC professional to confirm capacity before ordering.';
                        }
                    });
                })();</script>
        @endif

        @if($emiPlans->isNotEmpty())
            <dialog class="pd-emi-dialog" id="emiPlansDialog" aria-labelledby="emiDialogTitle">
                <div class="pd-emi-dialog-head"><div><span class="pd-emi-kicker">{{ $product->name }}</span><h2 id="emiDialogTitle">EMI Options</h2></div><button type="button" id="closeEmiPlans" aria-label="Close EMI plans">&times;</button></div>
                <div class="pd-emi-modal-layout">
                    <div class="pd-emi-bank-list" role="tablist" aria-label="Select bank">
                        @foreach($emiBanks as $bankName => $plans)
                            <button type="button" class="pd-emi-bank {{ $loop->first ? 'is-active' : '' }}" data-bank="{{ $loop->index }}" role="tab" aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $bankName }}</button>
                        @endforeach
                    </div>
                    <div class="pd-emi-plan-panels">
                        @foreach($emiBanks as $bankIndex => $plans)
                            @include('frontend.products.partials.emi-bank-panel', [
                                'bankName' => $bankIndex,
                                'plans' => $plans,
                                'bankPanelIndex' => $loop->index,
                                'isActiveBank' => $loop->first,
                                'unitPrice' => $unitPrice,
                            ])
                        @endforeach
                    </div>
                </div>
                <p class="pd-emi-disclaimer">Monthly amounts are estimates based on the plan configured for this product. Your bank may apply its own final terms and charges.</p>
            </dialog>
            <script>
                (function(){var dialog=document.getElementById('emiPlansDialog'),open=document.getElementById('openEmiPlans'),close=document.getElementById('closeEmiPlans');if(!dialog||!open||!close)return;open.addEventListener('click',function(){if(dialog.showModal)dialog.showModal();});close.addEventListener('click',function(){dialog.close();});dialog.addEventListener('click',function(event){if(event.target===dialog)dialog.close();});dialog.querySelectorAll('.pd-emi-bank').forEach(function(button){button.addEventListener('click',function(){var key=this.dataset.bank;dialog.querySelectorAll('.pd-emi-bank').forEach(function(item){var active=item===button;item.classList.toggle('is-active',active);item.setAttribute('aria-selected',active?'true':'false');});dialog.querySelectorAll('.pd-emi-bank-panel').forEach(function(panel){panel.classList.toggle('is-active',panel.dataset.bankPanel===key);});});});dialog.querySelectorAll('.pd-emi-plan-toggle').forEach(function(button){button.addEventListener('click',function(){var option=this.closest('.pd-emi-plan-option'),panel=option.parentElement;panel.querySelectorAll('.pd-emi-plan-option').forEach(function(item){var expanded=item===option?!item.classList.contains('is-expanded'):false;item.classList.toggle('is-expanded',expanded);var toggle=item.querySelector('.pd-emi-plan-toggle'),details=item.querySelector('.pd-emi-plan-details');toggle.setAttribute('aria-expanded',expanded?'true':'false');details.hidden=!expanded;});});});})();
            </script>
        @endif

    </div>

    <script>
        (function () {
            var csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            function notify(title, msg, type) {
                if (typeof showToast === 'function') showToast(title, msg, type);
                else alert(msg);
            }

            // ---------- Gallery : thumbnail click ----------
            var mainImg = document.getElementById('mainProductImage');
            var mainBox = document.getElementById('mainImageBox');
            var galleryThumbs = Array.prototype.slice.call(document.querySelectorAll('.pd-thumb'));
            galleryThumbs.forEach(function (th, index) {
                th.addEventListener('click', function () {
                    var img = th.querySelector('img');
                    if (img) mainImg.src = img.src;
                    galleryThumbs.forEach(function (t) { t.classList.remove('active'); });
                    th.classList.add('active');
                    document.querySelectorAll('.pd-dots span').forEach(function (dot, i) {
                        dot.classList.toggle('active', i === index);
                    });
                    var countNow = document.getElementById('pdCountNow');
                    if (countNow) countNow.textContent = String(index + 1);
                });
            });

            // ---------- Hover zoom (desktop only) ----------
            if (window.matchMedia('(hover: hover) and (min-width: 992px)').matches) {
                mainBox.addEventListener('mousemove', function (e) {
                    var r = mainBox.getBoundingClientRect();
                    var x = ((e.clientX - r.left) / r.width) * 100;
                    var y = ((e.clientY - r.top) / r.height) * 100;
                    mainImg.style.transformOrigin = x + '% ' + y + '%';
                    mainImg.style.transform = 'scale(2)';
                });
                mainBox.addEventListener('mouseleave', function () {
                    mainImg.style.transform = 'scale(1)';
                    mainImg.style.transformOrigin = 'center center';
                });
            }

            // ---------- Quantity + total ----------
            var qtyInput = document.getElementById('qtyInput');
            var stockQty = parseInt(qtyInput.getAttribute('data-stock')) || 0;
            var unitPriceEl = document.getElementById('unitPriceDisplay');
            var unitPrice = parseFloat(unitPriceEl ? unitPriceEl.getAttribute('data-unit-price') : 0) || 0;
            var totalPriceEl = document.getElementById('totalPriceDisplay');
            var totalPriceBox = document.getElementById('totalPriceBox');

            function formatMoney(num) {
                return 'Tk ' + num.toLocaleString('en-US', { maximumFractionDigits: 0 });
            }
            function updateTotalPrice() {
                var qty = parseInt(qtyInput.value) || 1;
                if (qty < 1) qty = 1;
                totalPriceEl.textContent = formatMoney(unitPrice * qty);
                totalPriceBox.classList.toggle('is-visible', qty > 1);
            }

            document.getElementById('qtyPlus').addEventListener('click', function () {
                var val = parseInt(qtyInput.value) || 1;
                if (val < stockQty) {
                    qtyInput.value = val + 1;
                } else {
                    notify('Stock Limit', 'Sorry, only ' + stockQty + ' items available in stock.', 'error');
                }
                updateTotalPrice();
            });
            document.getElementById('qtyMinus').addEventListener('click', function () {
                var val = parseInt(qtyInput.value) || 1;
                if (val > 1) qtyInput.value = val - 1;
                updateTotalPrice();
            });
            qtyInput.addEventListener('input', function () {
                this.value = this.value.replace(/[^0-9]/g, '');
                var val = parseInt(this.value) || 1;
                if (val > stockQty) {
                    this.value = stockQty;
                    notify('Stock Limit', 'Sorry, only ' + stockQty + ' items available in stock.', 'error');
                }
                updateTotalPrice();
            });
            updateTotalPrice();

            // ---------- Capacity etc. : selected (na korle prothom) value ----------
            function collectSelectedAttributes() {
                var out = {};
                document.querySelectorAll('.pd-attr-group').forEach(function (group) {
                    var sel = group.querySelector('.pd-attr-opt.is-selected') || group.querySelector('.pd-attr-opt');
                    var name = group.getAttribute('data-attr-name');
                    if (sel && name) out[name] = sel.textContent.trim();
                });
                return out;
            }

            // ---------- Cart helpers ----------
            function addToCart(productId, qty) {
                return fetch("{{ route('cart.add') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        product_id: productId,
                        variant_id: null, // variant selector backend e connect hole ekhane variant_id boshbe
                        quantity: qty,
                        selected_attributes: collectSelectedAttributes(),
                        ac_spec: window.productAcSpec || null
                    })
                }).then(function (res) { return res.json(); });
            }

            function updateCartCountBadge(count) {
                var cartIcon = document.getElementById('cartIconLink');
                if (cartIcon) cartIcon.setAttribute('data-number', count);
            }

            // Add to cart (desktop button + mobile sticky bar)
            document.querySelectorAll('.js-add-to-cart').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var original = btn.innerHTML;
                    var qty = parseInt(qtyInput.value) || 1;
                    btn.disabled = true;
                    btn.textContent = 'Adding...';

                    addToCart(btn.getAttribute('data-product-id'), qty)
                        .then(function (data) {
                            btn.disabled = false;
                            btn.innerHTML = original;
                            if (data.login_required) return; // quick contact popup already opened
                            if (data.success) {
                                updateCartCountBadge(data.cart_count);
                                notify('Added to Cart', 'Product has been added to your cart.', 'success');
                                if (window.loadMiniCart) loadMiniCart(true);
                            } else {
                                notify('Error', data.message || 'Could not add to cart.', 'error');
                            }
                        })
                        .catch(function () {
                            btn.disabled = false;
                            btn.innerHTML = original;
                            notify('Error', 'Something went wrong. Please try again.', 'error');
                        });
                });
            });

            // Buy now (add to cart -> checkout)
            document.querySelectorAll('.js-buy-now').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var qty = parseInt(qtyInput.value) || 1;
                    btn.disabled = true;

                    addToCart(btn.getAttribute('data-product-id'), qty)
                        .then(function (data) {
                            if (data.login_required) {
                                btn.disabled = false;
                                return; // quick contact popup already opened
                            }
                            if (data.success) {
                                window.location.href = "{{ route('checkout.index') }}";
                            } else {
                                btn.disabled = false;
                                notify('Error', data.message || 'Could not process. Please try again.', 'error');
                            }
                        })
                        .catch(function () {
                            btn.disabled = false;
                            notify('Error', 'Something went wrong. Please try again.', 'error');
                        });
                });
            });

            // ---------- Color / size selection ----------
            document.querySelectorAll('.pd-swatch').forEach(function (s) {
                s.addEventListener('click', function () {
                    document.querySelectorAll('.pd-swatch').forEach(function (x) { x.classList.remove('is-selected'); });
                    s.classList.add('is-selected');
                    var nameEl = document.getElementById('selectedColorName');
                    if (nameEl) nameEl.textContent = s.getAttribute('data-color') || '';
                });
            });
            document.querySelectorAll('.pd-size').forEach(function (b) {
                b.addEventListener('click', function () {
                    document.querySelectorAll('.pd-size').forEach(function (x) { x.classList.remove('is-selected'); });
                    b.classList.add('is-selected');
                });
            });

            // ---------- Section nav : click = smooth scroll, scroll = highlight ----------
            var tabLinks = Array.prototype.slice.call(document.querySelectorAll('#pdTabs a'));
            var sections = tabLinks.map(function (a) { return document.querySelector(a.getAttribute('href')); });

            function setActive(index) {
                tabLinks.forEach(function (a, i) { a.classList.toggle('active', i === index); });
            }
            tabLinks.forEach(function (a, i) {
                a.addEventListener('click', function (e) {
                    e.preventDefault();
                    if (sections[i]) sections[i].scrollIntoView({ behavior: 'smooth', block: 'start' });
                    setActive(i);
                });
            });

            var ticking = false;
            window.addEventListener('scroll', function () {
                if (ticking) return;
                ticking = true;
                window.requestAnimationFrame(function () {
                    var current = 0;
                    sections.forEach(function (s, i) {
                        if (s && s.getBoundingClientRect().top <= 170) current = i;
                    });
                    setActive(current);
                    ticking = false;
                });
            }, { passive: true });

            // "(N Customer reviews)" link -> Reviews section
            var reviewsLink = document.querySelector('.pd-reviews-link');
            if (reviewsLink) {
                reviewsLink.addEventListener('click', function (e) {
                    e.preventDefault();
                    var target = document.getElementById('sec-reviews');
                    if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                });
            }

            // ---------- Ask Question / Write a Review toggles ----------
            function bindToggle(btnId, formId) {
                var btn = document.getElementById(btnId);
                var form = document.getElementById(formId);
                if (!btn || !form) return;
                btn.addEventListener('click', function () {
                    form.classList.toggle('is-open');
                });
            }
            var reviewDialog = document.getElementById('reviewDialog');
            var reviewOpenButton = document.getElementById('reviewToggle');
            var reviewCloseButton = document.getElementById('closeReviewDialog');
            if (reviewDialog && reviewOpenButton && reviewCloseButton) {
                reviewDialog.addEventListener('click', function (event) {
                    if (event.target === reviewDialog) reviewDialog.close();
                });
                @if($errors->any())
                    reviewDialog.showModal();
                @endif
            }
            // ---------- Review star picker ----------
            var starPick = document.getElementById('starPick');
            var ratingInput = document.getElementById('ratingInput');
            if (starPick) {
                var starBtns = starPick.querySelectorAll('.pd-star');
                starBtns.forEach(function (sb) {
                    sb.addEventListener('click', function () {
                        var v = parseInt(sb.getAttribute('data-value'));
                        ratingInput.value = v;
                        starBtns.forEach(function (x) {
                            x.classList.toggle('on', parseInt(x.getAttribute('data-value')) <= v);
                        });
                    });
                });
            }

            // ---------- Copy link ----------
            var copyBtn = document.getElementById('copyLinkBtn');
            if (copyBtn) {
                copyBtn.addEventListener('click', function () {
                    if (navigator.clipboard) {
                        navigator.clipboard.writeText(window.location.href).then(function () {
                            notify('Link copied', 'Product link copied to clipboard.', 'success');
                        });
                    }
                });
            }
        })();
    </script>

@endsection
