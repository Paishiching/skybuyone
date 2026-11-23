@extends('layouts.frontend.app')

@section('title','Compare')

@section('content')
    @push('styles')
        <style>
            .compare-page{padding:28px 0 64px;background:#f3f4f8;min-height:48vh}
            .compare-page-head{display:flex;align-items:flex-end;justify-content:space-between;gap:16px;margin:0 0 20px}
            .compare-page-head h1{margin:0;color:#293681;font-size:28px;font-weight:800}
            .compare-page-head p{margin:6px 0 0;color:#77809a;font-size:14px}
            .compare-page-count{padding:8px 13px;border-radius:999px;background:#fff;color:#293681;font-weight:700;white-space:nowrap}
            .compare-table{overflow:auto;border:1px solid #e4e7f0;border-radius:14px;background:#fff;box-shadow:0 8px 28px rgba(30,42,99,.07)}
            .compare-table table{min-width:720px;border-collapse:separate;border-spacing:0}
            .compare-table .table tbody tr:first-child{border-top:0}
            .compare-table .table tbody tr td{padding:18px 20px;border-bottom:1px solid #edf0f5;border-left:1px solid #edf0f5;color:#333e59}
            .compare-table .table tbody tr:last-child td{border-bottom:0}
            .compare-table .table tbody tr td.first-column{position:sticky;left:0;z-index:1;min-width:160px;background:#f8f9fc;color:#293681;font-size:14px}
            .compare-table .table tbody tr td.product-image-title{min-width:250px;vertical-align:top;padding-top:22px}
            .compare-table .table tbody tr td.product-image-title .image{display:flex;align-items:center;justify-content:center;width:100%;height:190px;margin:0 0 14px;clear:none}
            .compare-table .table tbody tr td.product-image-title .image img{width:100%;height:100%;max-width:190px;object-fit:contain}
            .compare-table .table tbody tr td.product-image-title .category,.compare-table .table tbody tr td.product-image-title .title{float:none;display:block;clear:none;text-align:left}
            .compare-table .table tbody tr td.product-image-title .category{margin-bottom:6px;color:#7b849b}
            .compare-table .table tbody tr td.product-image-title .title{min-height:42px;color:#293681;line-height:1.45}
            .compare-table .table tbody tr td.pro-desc p{text-align:left;line-height:1.65;color:#626c84}
            .compare-table .table tbody tr td.pro-price{color:#293681;white-space:nowrap}
            .compare-table .table tbody tr td.pro-stock{font-size:14px}
            .compare-table .table tbody tr td.pro-addtocart .add-to-cart{width:auto;padding:12px 20px;border-radius:8px;background:#ff6900;color:#fff;font-weight:700}
            .compare-table .table tbody tr td.pro-addtocart .add-to-cart:hover{background:#293681}
            .compare-empty{padding:72px 20px;text-align:center;border:1px solid #e4e7f0;border-radius:14px;background:#fff}
            .compare-empty h2{margin:0 0 8px;color:#293681;font-size:22px}
            .compare-empty p{margin:0 0 20px;color:#77809a}
            .compare-continue{display:inline-flex;padding:12px 20px;border-radius:8px;background:#293681;color:#fff;font-weight:700}
            .compare-continue:hover{background:#ff6900;color:#fff}
            .compare-mobile-list{display:none}
            .compare-mobile-card{overflow:hidden;margin:0 0 16px;border:1px solid #e4e7f0;border-radius:14px;background:#fff;box-shadow:0 6px 20px rgba(30,42,99,.06)}
            .compare-mobile-product{display:grid;grid-template-columns:112px minmax(0,1fr);align-items:center;gap:14px;padding:16px;border-bottom:1px solid #edf0f5}
            .compare-mobile-image{display:flex;align-items:center;justify-content:center;width:112px;height:112px;padding:8px;border-radius:10px;background:#f7f8fb}
            .compare-mobile-image img{width:100%;height:100%;object-fit:contain}
            .compare-mobile-category{margin:0 0 5px;color:#77809a;font-size:12px}
            .compare-mobile-title{display:block;color:#293681;font-size:15px;font-weight:700;line-height:1.45;overflow-wrap:anywhere}
            .compare-mobile-description{padding:12px 16px;color:#626c84;font-size:13px;line-height:1.6;border-bottom:1px solid #edf0f5}
            .compare-mobile-specs{margin:0;padding:4px 16px}
            .compare-mobile-spec{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;padding:12px 0;border-bottom:1px solid #edf0f5;font-size:13px}
            .compare-mobile-spec:last-child{border-bottom:0}
            .compare-mobile-spec dt{margin:0;color:#77809a;font-weight:500}
            .compare-mobile-spec dd{margin:0;color:#293681;font-weight:700;text-align:right;overflow-wrap:anywhere}
            .compare-mobile-price del{display:block;margin-top:3px;color:#8991a5;font-size:12px;font-weight:500}
            .compare-mobile-actions{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:10px;padding:14px 16px;background:#fafbfe}
            .compare-mobile-cart{min-height:44px;padding:10px 14px;border:0;border-radius:8px;background:#ff6900;color:#fff;font-size:13px;font-weight:700}
            .compare-mobile-cart:hover{background:#293681}
            .compare-mobile-remove{min-width:44px;min-height:44px;padding:0 12px;border:1px solid #f3d4d4;border-radius:8px;background:#fff;color:#d83c3c;font-size:13px;font-weight:700}
            @media(max-width:767px){.compare-page{padding:20px 0 42px}.compare-page .container{padding-left:14px;padding-right:14px}.compare-page-head{align-items:flex-start;flex-direction:row}.compare-page-head h1{font-size:22px}.compare-page-head p{max-width:250px;font-size:12px;line-height:1.5}.compare-page-count{padding:7px 10px;font-size:12px}.compare-table{display:none!important}.compare-mobile-list{display:block}.compare-empty{padding:48px 18px}.compare-empty h2{font-size:20px}.compare-empty p{font-size:14px;line-height:1.6}}
            @media(max-width:380px){.compare-mobile-product{grid-template-columns:88px minmax(0,1fr);gap:11px;padding:13px}.compare-mobile-image{width:88px;height:88px}.compare-mobile-title{font-size:14px}.compare-mobile-specs{padding-right:13px;padding-left:13px}}
        </style>
    @endpush

    <!-- Breadcrumb Area Start -->
    <div class="breadcrumb-area">
        <div class="container">
            <div class="row">
                <div class="col-md-12">
                    <div class="breadcrumb-content">
                        <ul class="nav">
                            <li><a href="{{ route('homes') }}">Home</a></li>
                            <li>Compare</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Breadcrumb Area End-->

    <!-- Compare area start -->
    <div class="compare-page">
        <div class="container">

            <div class="compare-page-head">
                <div><h1>Compare Products</h1><p>Review product details side by side to choose the right one.</p></div>
                @if($items->count())<span class="compare-page-count">{{ $items->count() }} {{ \Illuminate\Support\Str::plural('product', $items->count()) }}</span>@endif
            </div>

            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            <div class="row">
                <div class="col-12">
                @if($items->count())
                    <!-- Compare Table -->
                        <div class="compare-mobile-list">
                            @foreach($items as $item)
                                @php
                                    $product = $item->product;
                                    $stock = (int) ($product->inventories_sum_quantity ?? 0);
                                    $rating = round(((float) ($product->reviews_avg_rating ?? 0)) * 2) / 2;
                                    $description = \Illuminate\Support\Str::limit(strip_tags($product->short_description ?: $product->description), 180);
                                @endphp
                                <article class="compare-mobile-card">
                                    <div class="compare-mobile-product">
                                        <a class="compare-mobile-image" href="{{ route('products.details', $product->slug) }}" aria-label="View {{ $product->name }}">
                                            <img src="{{ $product->display_image }}" alt="{{ $product->name }}" loading="lazy">
                                        </a>
                                        <div>
                                            <p class="compare-mobile-category">{{ $product->category->name ?? 'Uncategorized' }}</p>
                                            <a class="compare-mobile-title" href="{{ route('products.details', $product->slug) }}">{{ $product->name }}</a>
                                        </div>
                                    </div>
                                    @if($description)<div class="compare-mobile-description">{{ $description }}</div>@endif
                                    <dl class="compare-mobile-specs">
                                        <div class="compare-mobile-spec">
                                            <dt>Price</dt>
                                            <dd class="compare-mobile-price">৳ {{ number_format($product->is_on_sale ? $product->discount_price : $product->price, 2) }}@if($product->is_on_sale)<del>৳ {{ number_format($product->price, 2) }}</del>@endif</dd>
                                        </div>
                                        <div class="compare-mobile-spec"><dt>Color</dt><dd>{{ $product->colorValues->pluck('value')->implode(', ') ?: '—' }}</dd></div>
                                        <div class="compare-mobile-spec"><dt>Availability</dt><dd style="color:{{ $stock > 0 ? '#16834a' : '#d83c3c' }}">{{ $stock > 0 ? 'In Stock' : 'Out of Stock' }}</dd></div>
                                        <div class="compare-mobile-spec"><dt>Rating</dt><dd>{{ number_format($rating, 1) }} / 5</dd></div>
                                    </dl>
                                    <div class="compare-mobile-actions">
                                        <form action="{{ route('cart.add') }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                                            <input type="hidden" name="quantity" value="1">
                                            <button type="submit" class="compare-mobile-cart" {{ $stock < 1 ? 'disabled' : '' }}>Add to Cart</button>
                                        </form>
                                        <form action="{{ route('compare.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Remove this product from compare list?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="compare-mobile-remove" aria-label="Remove {{ $product->name }}">Remove</button>
                                        </form>
                                    </div>
                                </article>
                            @endforeach
                        </div>

                        <div class="compare-table table-responsive d-none d-md-block">
                            <table class="table mb-0">
                                <tbody>

                                {{-- Product --}}
                                <tr>
                                    <td class="first-column">Product</td>
                                    @foreach($items as $item)
                                        @php
                                            $product = $item->product;
                                            $image = $product->display_image;
                                        @endphp
                                        <td class="product-image-title">
                                            <a href="{{ route('products.details', $product->slug) }}" class="image">
                                                <img class="img-responsive" src="{{ $image }}" alt="{{ $product->name }}" />
                                            </a>
                                            <a href="#" class="category">{{ $product->category->name ?? 'Uncategorized' }}</a>
                                            <a href="{{ route('products.details', $product->slug) }}" class="title">{{ $product->name }}</a>
                                        </td>
                                    @endforeach
                                </tr>

                                {{-- Description --}}
                                <tr>
                                    <td class="first-column">Description</td>
                                    @foreach($items as $item)
                                        <td class="pro-desc">
                                            <p>{{ \Illuminate\Support\Str::limit(strip_tags($item->product->short_description ?: $item->product->description), 150) }}</p>
                                        </td>
                                    @endforeach
                                </tr>

                                {{-- Price --}}
                                <tr>
                                    <td class="first-column">Price</td>
                                    @foreach($items as $item)
                                        @php $product = $item->product; @endphp
                                        <td class="pro-price">
                                            @if($product->is_on_sale)
                                                ৳ {{ number_format($product->discount_price, 2) }}
                                                <del style="color:#8991a5;font-size:13px;">৳ {{ number_format($product->price, 2) }}</del>
                                            @else
                                                ৳ {{ number_format($product->price, 2) }}
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>

                                {{-- Color --}}
                                <tr>
                                    <td class="first-column">Color</td>
                                    @foreach($items as $item)
                                        <td class="pro-color">
                                            {{ $item->product->colorValues->pluck('value')->implode(', ') ?: '—' }}
                                        </td>
                                    @endforeach
                                </tr>

                                {{-- Stock --}}
                                <tr>
                                    <td class="first-column">Stock</td>
                                    @foreach($items as $item)
                                        @php $stock = (int) ($item->product->inventories_sum_quantity ?? 0); @endphp
                                        <td class="pro-stock">
                                            @if($stock > 0)
                                                <span style="color:#28a745;">In Stock</span>
                                            @else
                                                <span style="color:#dc3545;">Out of Stock</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>

                                {{-- Add to cart --}}
                                <tr>
                                    <td class="first-column">Add to cart</td>
                                    @foreach($items as $item)
                                        <td class="pro-addtocart">
                                            <form action="{{ route('cart.add') }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="product_id" value="{{ $item->product->id }}">
                                                <input type="hidden" name="quantity" value="1">
                                                <button type="submit" class="add-to-cart">
                                                    <span>ADD TO CART</span>
                                                </button>
                                            </form>
                                        </td>
                                    @endforeach
                                </tr>

                                {{-- Delete --}}
                                <tr>
                                    <td class="first-column">Delete</td>
                                    @foreach($items as $item)
                                        <td class="pro-remove">
                                            <form action="{{ route('compare.destroy', $item->id) }}" method="POST"
                                                  onsubmit="return confirm('Remove this product from compare list?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"><i class="ion-trash-b"></i></button>
                                            </form>
                                        </td>
                                    @endforeach
                                </tr>

                                {{-- Rating --}}
                                <tr>
                                    <td class="first-column">Rating</td>
                                    @foreach($items as $item)
                                        @php $rating = round(((float) ($item->product->reviews_avg_rating ?? 0)) * 2) / 2; @endphp
                                        <td class="pro-ratting">
                                            @for($i = 1; $i <= 5; $i++)
                                                @if($rating >= $i)
                                                    <i class="ion-android-star"></i>
                                                @elseif($rating >= $i - 0.5)
                                                    <i class="ion-android-star-half"></i>
                                                @else
                                                    <i class="ion-android-star-outline"></i>
                                                @endif
                                            @endfor
                                        </td>
                                    @endforeach
                                </tr>

                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="compare-empty">
                            <h2>Your compare list is empty</h2>
                            <p>Add products from their details page to compare them side by side.</p>
                            <a href="{{ route('homes') }}" class="compare-continue">Continue Shopping</a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    <!-- Compare area end -->
@endsection
