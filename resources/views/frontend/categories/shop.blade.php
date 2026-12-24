@extends('layouts.frontend.app')

@section('title','Shop Details')

@section('content')

    <link rel="stylesheet" href="{{ asset('/') }}frontend/assets/css/eb-home.css?v=61">
    <link rel="stylesheet" href="{{ asset('/') }}frontend/assets/css/eb-shop.css?v=11">

    {{-- product card er price / rating / Chat Now button sob card e same line e rakhar jonno --}}
    <style>
        .eb-shop .eb-pc{justify-content:flex-start}
        .eb-shop .eb-pc-price{min-height:30px}
        .eb-shop .eb-pc-rate{margin-top:0;min-height:22px}
        @media (max-width:767px){
            .eb-shop .eb-pc-price{min-height:26px}
            .eb-shop .eb-pc-rate{min-height:18px}
        }

        /* Brand logo strip under sub-category tiles */
        .eb-brandstrip{margin-top:18px;padding-top:16px;border-top:1px solid var(--eb-line)}
        .eb-brandstrip--solo{margin-top:0;padding-top:0;border-top:0}
        .eb-brandstrip-head{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:12px}
        .eb-brandstrip-head h3{margin:0;font-size:15px;font-weight:700;color:var(--eb-navy);font-family:'Poppins',sans-serif}
        .eb-brandstrip-clear{font-size:12px;font-weight:600;color:var(--eb-orange)}
        .eb-brandstrip-list{display:flex;flex-wrap:wrap;gap:10px}
        .eb-brandchip{display:inline-flex;align-items:center;justify-content:center;min-width:92px;height:56px;padding:6px 14px;border:1px solid var(--eb-line);border-radius:10px;background:#fff;transition:border-color .2s,box-shadow .2s}
        .eb-brandchip img{width:auto;height:auto;max-width:84px;max-height:40px;object-fit:contain;display:block}
        .eb-brandchip span{font-size:13px;font-weight:600;color:var(--eb-navy);white-space:nowrap}
        .eb-brandchip .eb-brand-placeholder{display:none;color:#929bbd}
        .eb-brandchip.is-fallback{flex-direction:column;gap:5px;min-height:66px;padding:8px 14px}
        .eb-brandchip.is-fallback .eb-brand-placeholder{display:block;width:30px;height:30px}
        .eb-brandchip .eb-brand-fallback-name{display:none;font-size:11px;font-weight:700;text-transform:uppercase}
        .eb-brandchip.is-fallback .eb-brand-fallback-name{display:block}
        .eb-brandchip:hover,.eb-brandchip.is-active{border-color:var(--eb-orange);box-shadow:0 4px 12px rgba(253,104,1,.15)}
        .eb-brandchip.is-active span{color:var(--eb-orange)}
        @media (max-width:767px){
            .eb-brandchip{min-width:74px;height:48px;padding:5px 10px}
            .eb-brandchip img{max-width:64px;max-height:32px}
        }
    </style>

    @php
        // Category image helper : column er naam 'image' na hole ekhane bodlan
        $catImg = function ($c) {
            return !empty($c->image) ? asset('storage/' . $c->image) : null;
        };

        // Page heading : ?category=slug thakle oi category er naam
        $pageTitle  = 'All Products';
        $openParent = null;
        $parentObj  = null;
        if (request('category')) {
            foreach ($categories as $c) {
                if ($c->slug === request('category')) { $pageTitle = $c->name; $openParent = $c->id; $parentObj = $c; break; }
                foreach ($c->children as $ch) {
                    if ($ch->slug === request('category')) { $pageTitle = $ch->name; $openParent = $c->id; $parentObj = $c; break 2; }
                }
            }
        }

        // Sub-category tile : parent/child hole parent er children, na hole sob parent category
        if ($parentObj) { $tiles = $parentObj->children; $tilesTitle = $parentObj->name; }
        else            { $tiles = $categories;           $tilesTitle = 'Shop by Category'; }

        // Mobile product pages should open directly on results after a subcategory
        // or brand is selected. Keep browse tiles on parent/all-category pages.
        $hideFilteredCategoryTiles = request()->filled('brands')
            || ($parentObj && request()->filled('category') && request('category') !== $parentObj->slug);

        // Current category / sub-category er brand logo strip
        $brandStrip = collect();
        $brandStripCategory = null;
        if (request('category') && isset($headerCategories)) {
            $headerParent = $headerCategories->first(function ($c) {
                return $c->slug === request('category')
                    || $c->children->contains(fn ($child) => $child->slug === request('category'));
            });

            if ($headerParent) {
                $headerChild = $headerParent->children->firstWhere('slug', request('category'));
                $brandStripCategory = $headerChild ?: $headerParent;
                $brandStrip = $headerChild
                    ? ($headerChild->menuBrands ?? collect())
                    : ($headerParent->menuBrands ?? collect());
            }
        }
    @endphp

    <nav class="eb-crumb" aria-label="Breadcrumb">
        <div class="container">
            <a href="{{ route('homes') }}">Home</a>
            <span>/</span>
            <span>Shop</span>
            @if($pageTitle !== 'All Products')
                <span>/</span>
                <span>{{ $pageTitle }}</span>
            @endif
        </div>
    </nav>

    <section class="eb-shop">
        <div class="container">

            <div class="eb-page-head">
                <h1>{{ $pageTitle }}</h1>
            </div>

            <div class="eb-filter-backdrop" id="ebFilterBackdrop" aria-hidden="true"></div>
            <div class="eb-shop-layout">

                {{-- ================= SIDEBAR ================= --}}
                <aside class="eb-side" id="ebSide">

                    <div class="eb-side-box">
                        <h3>Categories</h3>
                        @foreach($categories as $category)
                            <details class="eb-acc" {{ $openParent === $category->id ? 'open' : '' }}>
                                <summary>
                                    <span class="eb-acc-ico">
                                        @include('frontend.partials.category-image', ['imageUrl' => $catImg($category)])
                                    </span>
                                    <span class="eb-acc-name">{{ $category->name }}</span>
                                    <svg viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 4l4 4 4-4"/></svg>
                                </summary>
                                <ul>
                                    <li>
                                        <a href="{{ route('categories.shop', ['category' => $category->slug]) }}"
                                           class="{{ request('category') == $category->slug ? 'is-active' : '' }}">All {{ $category->name }}</a>
                                    </li>
                                    @foreach($category->children as $child)
                                        <li>
                                            <a href="{{ route('categories.shop', ['category' => $child->slug]) }}"
                                               class="{{ request('category') == $child->slug ? 'is-active' : '' }}">{{ $child->name }}</a>
                                        </li>
                                    @endforeach
                                </ul>
                            </details>
                        @endforeach
                    </div>

                    <form method="GET" action="{{ route('categories.shop') }}" id="filterForm">
                        <div class="eb-filter-drawer-head">
                            <h2>Filters</h2>
                            <button type="button" id="ebFilterClose" aria-label="Close filters">&times;</button>
                        </div>
                        {{-- filter korle category / sort jeno hariye na jay --}}
                        @if(request('category'))
                            <input type="hidden" name="category" value="{{ request('category') }}">
                        @endif
                        @if(request('sort'))
                            <input type="hidden" name="sort" value="{{ request('sort') }}">
                        @endif

                        @php
                            $rangeMax = max(1, (int) ceil($priceMax ?: 999999));
                            $selectedMinPrice = request()->filled('min_price') ? (int) request('min_price') : 0;
                            $selectedMaxPrice = request()->filled('max_price') ? (int) request('max_price') : $rangeMax;
                        @endphp
                        <details class="eb-side-box eb-filter-group" open>
                            <summary><h3>Filter by price</h3><span class="eb-filter-chevron">⌃</span></summary>
                            <div class="eb-price">
                                <input type="number" id="ebMinPrice" name="min_price" value="{{ $selectedMinPrice }}" placeholder="Min" min="0" max="{{ $rangeMax }}">
                                <span>–</span>
                                <input type="number" id="ebMaxPrice" name="max_price" value="{{ $selectedMaxPrice }}" placeholder="Max" min="0" max="{{ $rangeMax }}">
                            </div>
                            <div class="eb-price-range" id="ebPriceRange" style="--min: {{ min(100, ($selectedMinPrice / $rangeMax) * 100) }}%; --max: {{ min(100, ($selectedMaxPrice / $rangeMax) * 100) }}%">
                                <input type="range" id="ebMinRange" min="0" max="{{ $rangeMax }}" value="{{ min($rangeMax, $selectedMinPrice) }}" aria-label="Minimum price">
                                <input type="range" id="ebMaxRange" min="0" max="{{ $rangeMax }}" value="{{ min($rangeMax, $selectedMaxPrice) }}" aria-label="Maximum price">
                            </div>
                            <p class="eb-price-caption">Price: ৳{{ number_format($selectedMinPrice) }} – ৳{{ number_format($selectedMaxPrice) }}</p>
                        </details>

                        @if($brands->isNotEmpty())
                            <details class="eb-side-box eb-filter-group" open>
                                <summary><h3>Brand</h3><span class="eb-filter-chevron">⌃</span></summary>
                                <ul class="eb-check">
                                    @foreach($brands as $brand)
                                        <li>
                                            <label>
                                                <input type="checkbox" name="brands[]" value="{{ $brand->slug }}"
                                                    {{ in_array($brand->slug, (array) request('brands', [])) ? 'checked' : '' }}>
                                                <span>{{ $brand->name }}</span>
                                                <em>({{ $brand->products_count }})</em>
                                            </label>
                                        </li>
                                    @endforeach
                                </ul>
                            </details>
                        @endif

                        @foreach($filterAttributes as $attribute)
                            @if($attribute->attributeValues->isNotEmpty())
                                @php
                                    $selectedAttributeValues = array_map('strval', (array) data_get(request()->input('attributes', []), $attribute->id, []));
                                @endphp
                                <details class="eb-side-box eb-filter-group" open>
                                    <summary><h3>{{ $attribute->name }}</h3><span class="eb-filter-chevron">⌃</span></summary>
                                    <ul class="eb-check {{ in_array(mb_strtolower(trim($attribute->name)), ['capacity', 'cooling capacity'], true) ? 'eb-check--stacked' : '' }}">
                                        @foreach($attribute->attributeValues as $value)
                                            <li>
                                                <label>
                                                    <input type="checkbox" name="attributes[{{ $attribute->id }}][]" value="{{ $value->id }}"
                                                        {{ in_array((string) $value->id, $selectedAttributeValues, true) ? 'checked' : '' }}>
                                                    <span>{{ $value->value }}</span>
                                                </label>
                                            </li>
                                        @endforeach
                                    </ul>
                                </details>
                            @endif
                        @endforeach

                        @foreach($specificationFilters as $specificationFilter)
                            @php
                                $selectedSpecificationValues = array_map('strval', (array) data_get(request()->input('specifications', []), $specificationFilter->key, []));
                            @endphp
                            <details class="eb-side-box eb-filter-group" open>
                                <summary><h3>{{ $specificationFilter->name }}</h3><span class="eb-filter-chevron">⌃</span></summary>
                                <ul class="eb-check">
                                    @foreach($specificationFilter->values as $value)
                                        <li>
                                            <label>
                                                <input type="checkbox" name="specifications[{{ $specificationFilter->key }}][]" value="{{ $value }}"
                                                    {{ in_array((string) $value, $selectedSpecificationValues, true) ? 'checked' : '' }}>
                                                <span>{{ $value }}</span>
                                            </label>
                                        </li>
                                    @endforeach
                                </ul>
                            </details>
                        @endforeach

                    </form>

                </aside>

                {{-- ================= PRODUCTS ================= --}}
                <div class="eb-shop-main">

                    {{-- ===== Sub-category tiles (Flipkart style) ===== --}}
                    @if($tiles->isNotEmpty() || $brandStrip->isNotEmpty())
                        <div class="eb-subcats {{ $hideFilteredCategoryTiles ? 'eb-subcats--filtered-hidden' : '' }}">
                            @if($tiles->isNotEmpty())
                            <h2 class="eb-subcats-title">{{ $tilesTitle }}</h2>
                            <div class="eb-subcats-grid">
                                @if($parentObj)
                                    <a href="{{ route('categories.shop', ['category' => $parentObj->slug]) }}"
                                       class="eb-subcat {{ request('category') == $parentObj->slug ? 'is-active' : '' }}">
                                        <span class="eb-subcat-ico">
                                            @include('frontend.partials.category-image', ['imageUrl' => $catImg($parentObj)])
                                        </span>
                                        <em>View All</em>
                                    </a>
                                @endif
                                @foreach($tiles as $tile)
                                    <a href="{{ route('categories.shop', ['category' => $tile->slug]) }}"
                                       class="eb-subcat {{ request('category') == $tile->slug ? 'is-active' : '' }}">
                                        <span class="eb-subcat-ico">
                                            @include('frontend.partials.category-image', ['imageUrl' => $catImg($tile)])
                                        </span>
                                        <em>{{ $tile->name }}</em>
                                    </a>
                                @endforeach
                            </div>
                            @endif

                            @if($brandStrip->isNotEmpty())
                                @php
                                    $brandQueryBase = request()->except(['brands', 'page']);
                                    $selectedBrands = array_map('strval', (array) request('brands', []));
                                @endphp
                                <div class="eb-brandstrip {{ $tiles->isEmpty() ? 'eb-brandstrip--solo' : '' }}">
                                    <div class="eb-brandstrip-head">
                                        <h3>{{ $brandStripCategory?->name }} Brands</h3>
                                        @if(!empty($selectedBrands))
                                            <a href="{{ route('categories.shop', $brandQueryBase) }}" class="eb-brandstrip-clear">View All</a>
                                        @endif
                                    </div>
                                    <div class="eb-brandstrip-list">
                                        @foreach($brandStrip as $brand)
                                            @php $brandIsActive = in_array((string) $brand->slug, $selectedBrands, true); @endphp
                                            <a href="{{ $brandIsActive
                                                    ? route('categories.shop', $brandQueryBase)
                                                    : route('categories.shop', array_merge($brandQueryBase, ['brands' => [$brand->slug]])) }}"
                                               class="eb-brandchip {{ $brandIsActive ? 'is-active' : '' }} {{ empty($brand->logo) ? 'is-fallback' : '' }}"
                                               title="{{ $brand->name }}" aria-label="{{ $brand->name }}">
                                                @if(!empty($brand->logo))
                                                    <img src="{{ asset('storage/' . $brand->logo) }}" alt="{{ $brand->name }}" loading="lazy" onerror="this.parentNode.classList.add('is-fallback');this.remove();">
                                                @endif
                                                <svg class="eb-brand-placeholder" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13V7a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h7"/><path d="M4 15l4.5-4.5a1.5 1.5 0 0 1 2.1 0L13 13"/><circle cx="9" cy="9" r="1.3"/><path d="M18 16v6m-3-3h6"/></svg>
                                                <span class="eb-brand-fallback-name">{{ $brand->name }}</span>
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif

                    <div class="eb-bar">
                        <button type="button" class="eb-filter-btn"
                                id="ebFilterOpen" aria-controls="ebSide" aria-expanded="false">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M7 12h10M10 18h4"/></svg>
                            Filters
                        </button>

                        <p class="eb-count">{{ $products->total() }} Products</p>

                        <div class="eb-view nav">
                            <a class="active" href="#shop-1" data-bs-toggle="tab" aria-label="Grid view">
                                <svg viewBox="0 0 24 24" fill="currentColor"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                            </a>
                            <a href="#shop-2" data-bs-toggle="tab" aria-label="List view">
                                <svg viewBox="0 0 24 24" fill="currentColor"><rect x="3" y="4" width="18" height="4" rx="1.5"/><rect x="3" y="10" width="18" height="4" rx="1.5"/><rect x="3" y="16" width="18" height="4" rx="1.5"/></svg>
                            </a>
                        </div>

                        <form method="GET" action="{{ route('categories.shop') }}" id="sortForm" class="eb-sort">
                            @foreach(request()->except(['sort','page']) as $key => $value)
                                @if(in_array($key, ['attributes', 'specifications'], true) && is_array($value))
                                    @foreach($value as $groupKey => $groupValues)
                                        @foreach((array) $groupValues as $groupValue)
                                            <input type="hidden" name="{{ $key }}[{{ $groupKey }}][]" value="{{ $groupValue }}">
                                        @endforeach
                                    @endforeach
                                @elseif(is_array($value))
                                    @foreach($value as $v)
                                        <input type="hidden" name="{{ $key }}[]" value="{{ $v }}">
                                    @endforeach
                                @else
                                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                                @endif
                            @endforeach
                            <label for="ebSort">Sort By:</label>
                            <select name="sort" id="ebSort" onchange="document.getElementById('sortForm').submit()">
                                <option value="" {{ request('sort') == '' ? 'selected' : '' }}>Sort by newness</option>
                                <option value="a-z" {{ request('sort') == 'a-z' ? 'selected' : '' }}>A to Z</option>
                                <option value="z-a" {{ request('sort') == 'z-a' ? 'selected' : '' }}>Z to A</option>
                                <option value="in_stock" {{ request('sort') == 'in_stock' ? 'selected' : '' }}>In stock</option>
                            </select>
                        </form>
                    </div>

                    <div class="tab-content">
                        {{-- Grid --}}
                        <div id="shop-1" class="tab-pane active">
                            <div class="row eb-shop-row">
                                @forelse($products as $product)
                                    @include('frontend.categories.partials.product-list-item', ['product' => $product])
                                @empty
                                    <div class="col-12">
                                        <div class="eb-empty">No Products Found.</div>
                                    </div>
                                @endforelse
                            </div>
                        </div>

                        {{-- List --}}
                        <div id="shop-2" class="tab-pane">
                            <div class="row eb-shop-row">
                                @forelse($products as $product)
                                    @include('frontend.categories.partials.product-list-item', ['product' => $product, 'colClass' => 'col-12 eb-list-col'])
                                @empty
                                    <div class="col-12">
                                        <div class="eb-empty">No Products Found.</div>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <div class="eb-pagi-wrap">
                        {{ $products->onEachSide(1)->links('pagination.custom') }}
                    </div>

                </div>
            </div>

        </div>
    </section>

    <script>
        (function () {
            const sidebar = document.getElementById('ebSide');
            const backdrop = document.getElementById('ebFilterBackdrop');
            const openButton = document.getElementById('ebFilterOpen');
            const closeButton = document.getElementById('ebFilterClose');

            function closeFilters() {
                sidebar?.classList.remove('is-open');
                backdrop?.classList.remove('is-open');
                document.body.classList.remove('eb-filter-lock');
                openButton?.setAttribute('aria-expanded', 'false');
                backdrop?.setAttribute('aria-hidden', 'true');
            }

            openButton?.addEventListener('click', function () {
                sidebar?.classList.add('is-open');
                backdrop?.classList.add('is-open');
                document.body.classList.add('eb-filter-lock');
                openButton.setAttribute('aria-expanded', 'true');
                backdrop?.setAttribute('aria-hidden', 'false');
            });
            closeButton?.addEventListener('click', closeFilters);
            backdrop?.addEventListener('click', closeFilters);
            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') closeFilters();
            });

            const range = document.getElementById('ebPriceRange');
            const minRange = document.getElementById('ebMinRange');
            const maxRange = document.getElementById('ebMaxRange');
            const minPrice = document.getElementById('ebMinPrice');
            const maxPrice = document.getElementById('ebMaxPrice');
            const caption = document.querySelector('.eb-price-caption');
            const filterForm = document.getElementById('filterForm');
            let priceSubmitTimer;

            function submitPriceFilter() {
                window.clearTimeout(priceSubmitTimer);
                priceSubmitTimer = window.setTimeout(() => filterForm?.requestSubmit(), 450);
            }

            filterForm?.addEventListener('change', function (event) {
                if (event.target.matches('input[type="checkbox"][name^="brands"], input[type="checkbox"][name^="attributes"], input[type="checkbox"][name^="specifications"]')) {
                    filterForm.requestSubmit();
                }

                if (event.target.matches('#ebMinRange, #ebMaxRange, #ebMinPrice, #ebMaxPrice')) {
                    submitPriceFilter();
                }
            });

            if (!range || !minRange || !maxRange || !minPrice || !maxPrice) return;

            const maxValue = Number(maxRange.max) || 1;
            const formatPrice = value => '৳' + Number(value).toLocaleString('en-US');
            function syncPrice(source) {
                let minValue = Math.max(0, Math.min(maxValue, Number(minRange.value) || 0));
                let maxPriceValue = Math.max(0, Math.min(maxValue, Number(maxRange.value) || 0));

                if (minValue > maxPriceValue) {
                    if (source === 'min') maxPriceValue = minValue;
                    else minValue = maxPriceValue;
                    minRange.value = minValue;
                    maxRange.value = maxPriceValue;
                }

                minPrice.value = minValue;
                maxPrice.value = maxPriceValue;
                range.style.setProperty('--min', ((minValue / maxValue) * 100) + '%');
                range.style.setProperty('--max', ((maxPriceValue / maxValue) * 100) + '%');
                if (caption) caption.textContent = 'Price: ' + formatPrice(minValue) + ' – ' + formatPrice(maxPriceValue);
            }

            minRange.addEventListener('input', () => syncPrice('min'));
            maxRange.addEventListener('input', () => syncPrice('max'));
            minPrice.addEventListener('input', function () {
                minRange.value = Math.min(maxValue, Math.max(0, Number(this.value) || 0));
                syncPrice('min');
                submitPriceFilter();
            });
            maxPrice.addEventListener('input', function () {
                maxRange.value = Math.min(maxValue, Math.max(0, Number(this.value) || 0));
                syncPrice('max');
                submitPriceFilter();
            });
        })();
    </script>

@endsection
