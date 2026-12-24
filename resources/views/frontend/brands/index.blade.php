@extends('layouts.frontend.app')

@section('title', 'Featured Brands')

@section('content')
    <link rel="stylesheet" href="{{ asset('/') }}frontend/assets/css/eb-home.css?v=61">

    <style>
        .bd-brands{padding:34px 0 70px;background:#f6f8fc}
        .bd-brands .bd-hero{display:flex;align-items:flex-end;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:26px;padding:28px 30px;border-radius:18px;background:linear-gradient(135deg,#2a3582,#3b4aa8);color:#fff;box-shadow:0 14px 34px rgba(42,53,130,.22)}
        .bd-brands .bd-hero h1{margin:0 0 6px;font-size:30px;font-weight:800;line-height:1.2;color:#fff}
        .bd-brands .bd-hero p{margin:0;font-size:15px;color:rgba(255,255,255,.85);max-width:560px}
        .bd-brands .bd-count{display:inline-flex;align-items:center;gap:8px;padding:9px 18px;border-radius:50px;background:rgba(255,255,255,.16);border:1px solid rgba(255,255,255,.35);font-weight:700;font-size:14px;white-space:nowrap}
        .bd-brands .bd-count b{font-size:18px}

        .bd-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:18px}
        .bd-card{position:relative;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:12px;min-height:150px;padding:18px 14px 16px;background:#fff;border:1px solid #e6ebf3;border-radius:16px;text-decoration:none!important;text-align:center;box-shadow:0 6px 20px rgba(16,42,90,.05);transition:transform .22s ease,box-shadow .22s ease,border-color .22s ease}
        .bd-card:hover{transform:translateY(-4px);border-color:#fd6801;box-shadow:0 16px 34px rgba(16,42,90,.14)}
        .bd-logo{display:flex;align-items:center;justify-content:center;width:100%;height:54px}
        .bd-logo img{display:block;max-width:110px!important;max-height:54px!important;width:auto!important;height:auto!important;object-fit:contain;mix-blend-mode:multiply;background:transparent!important}
        .bd-logo .bd-initial{display:flex;align-items:center;justify-content:center;width:54px;height:54px;border-radius:50%;background:#eef1fb;color:#2a3582;font-size:22px;font-weight:800}
        .bd-name{display:block;font-size:13px;font-weight:800;letter-spacing:.4px;text-transform:uppercase;color:#14213d;line-height:1.3}
        .bd-meta{display:block;margin-top:3px;font-size:12px;font-weight:600;color:#94a3b8}
        .bd-card:hover .bd-name{color:#fd6801}
        .bd-arrow{position:absolute;right:12px;top:12px;width:26px;height:26px;display:flex;align-items:center;justify-content:center;border-radius:50%;background:#f1f4fa;color:#2a3582;opacity:0;transform:translateX(-4px);transition:all .22s ease}
        .bd-arrow svg{width:13px;height:13px}
        .bd-card:hover .bd-arrow{opacity:1;transform:none;background:#fd6801;color:#fff}

        .bd-empty{text-align:center;padding:70px 20px;background:#fff;border:1px solid #e6ebf3;border-radius:16px;color:#64748b}
        .bd-empty h3{margin:0 0 6px;font-size:20px;font-weight:800;color:#14213d}
        .bd-empty a{display:inline-block;margin-top:14px;padding:10px 26px;border-radius:50px;background:#fd6801;color:#fff;font-weight:700;text-decoration:none}

        .bd-pagination{display:flex;justify-content:center;margin-top:34px}
        .bd-pagination nav{max-width:100%;overflow-x:auto}
        .bd-pagination .pagination{margin:0;gap:6px;flex-wrap:wrap;justify-content:center}
        .bd-pagination .page-link{border-radius:10px!important;border:1px solid #dbe3f0;color:#2a3582;font-weight:700;min-width:40px;text-align:center}
        .bd-pagination .page-item.active .page-link{background:#2a3582;border-color:#2a3582;color:#fff}

        @media(max-width:1199px){.bd-grid{grid-template-columns:repeat(4,minmax(0,1fr))}}
        @media(max-width:991px){.bd-grid{grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}}
        @media(max-width:767px){
            .bd-brands{padding:20px 0 48px}
            .bd-brands .bd-hero{padding:20px 18px;border-radius:14px}
            .bd-brands .bd-hero h1{font-size:23px}
            .bd-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
            .bd-card{min-height:128px;padding:14px 10px 12px;border-radius:14px}
            .bd-logo{height:44px}
            .bd-logo img{max-width:88px!important;max-height:44px!important}
            .bd-logo .bd-initial{width:44px;height:44px;font-size:18px}
        }
    </style>

    <div class="breadcrumb-area">
        <div class="container">
            <div class="row">
                <div class="col-md-12">
                    <div class="breadcrumb-content">
                        <ul class="nav">
                            <li><a href="{{ route('homes') }}">Home</a></li>
                            <li>Brands</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <section class="bd-brands">
        <div class="container">

            <div class="bd-hero">
                <div>
                    <h1>Featured brands</h1>
                    <p>Authentic products from official and verified brand partners.</p>
                </div>
                <span class="bd-count"><b>{{ method_exists($brands, 'total') ? $brands->total() : $brands->count() }}</b> {{ \Illuminate\Support\Str::plural('brand', method_exists($brands, 'total') ? $brands->total() : $brands->count()) }}</span>
            </div>

            @if($brands->count())
                <div class="bd-grid">
                    @foreach($brands as $brand)
                        <a class="bd-card" href="{{ route('categories.shop', ['brands' => [$brand->slug]]) }}" title="Browse {{ $brand->name }} products">
                            <span class="bd-arrow" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                            </span>

                            <span class="bd-logo">
                                @if($brand->logo)
                                    <img src="{{ asset('storage/' . $brand->logo) }}" alt="{{ $brand->name }}" loading="lazy" onerror="this.parentNode.classList.add('is-fallback');this.remove();">
                                    <span class="eb-img-fallback" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M20 13V7a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h7"/><path d="M4 15l4.5-4.5a1.5 1.5 0 0 1 2.1 0L13 13"/><circle cx="9" cy="9" r="1.3"/><path d="M18 16v6m-3-3h6"/></svg>
                                    </span>
                                @else
                                    <span class="bd-initial">{{ mb_strtoupper(mb_substr($brand->name, 0, 1)) }}</span>
                                @endif
                            </span>

                            <span>
                                <span class="bd-name">{{ $brand->name }}</span>
                                @if(($brand->products_count ?? 0) > 0)
                                    <span class="bd-meta">{{ $brand->products_count }} {{ \Illuminate\Support\Str::plural('product', $brand->products_count) }}</span>
                                @endif
                            </span>
                        </a>
                    @endforeach
                </div>

                @if(method_exists($brands, 'hasPages') && $brands->hasPages())
                    <div class="bd-pagination">
                        {{ $brands->links() }}
                    </div>
                @endif
            @else
                <div class="bd-empty">
                    <h3>No brands found</h3>
                    <p>Brands will appear here once they are added.</p>
                    <a href="{{ route('homes') }}">Back to home</a>
                </div>
            @endif

        </div>
    </section>
@endsection