@extends('layouts.superadmin.app')

@section('title', 'Delivery Rates')

@section('content')
    <div class="page-wrapper">
        <div class="page-content">

            <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
                <div class="breadcrumb-title pe-3">Delivery</div>
                <div class="ps-3">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0 p-0">
                            <li class="breadcrumb-item"><a href="{{ route('superadmin.dashboards') }}"><i class="bx bx-home-alt"></i></a></li>
                            <li class="breadcrumb-item active" aria-current="page">Delivery Rates</li>
                        </ol>
                    </nav>
                </div>
                <div class="ms-auto">
                    <a href="{{ route('superadmin.delivery-rates.create') }}" class="btn btn-primary">
                        <i class="bx bx-plus"></i> Add Rate
                    </a>
                </div>
            </div>

            <div class="alert alert-info border-0 shadow-sm">
                <div class="fw-bold mb-1"><i class="bx bx-info-circle"></i> Product-based delivery setup</div>
                <ol class="mb-0 ps-3 small">
                    <li><a href="{{ route('superadmin.shipping-zones.index') }}" class="alert-link">Create delivery zones</a>: add the exact local region names <code>Khulna City</code>, <code>Khulna - Doulotpur</code>, <code>Khulna Fultola</code>, <code>Jessore - Nowapara</code> to one zone. Create an “Outside Khulna” zone and put <code>OTHERS</code> in its regions for the fallback.</li>
                    <li>Click <b>Add Rate</b>, choose a product/category once, then enter charges for one or two zones in the same form (for example Khulna inside ৳500 and Khulna outside ৳800).</li>
                    <li>Checkout applies the charge for the customer's matched zone. Leave product matching blank only for a general zone-wide fallback rate.</li>
                </ol>
                <div class="small mt-2">Specific product rates are charged per unit. A zone-wide fallback rate is charged once for unmatched cart items.</div>
            </div>

            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            {{-- STATS --}}
            <div class="row row-cols-1 row-cols-md-2 mb-3">
                @php
                    $cards = [
                        ['Total Rates', $stats['total'], 'bx-purchase-tag-alt', 'primary'],
                        ['Total Zones', $stats['zones'], 'bx-map-alt',          'info'],
                    ];
                @endphp
                @foreach ($cards as [$label, $count, $icon, $color])
                    <div class="col">
                        <div class="card radius-10 border-start border-0 border-4 border-{{ $color }}">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div>
                                        <p class="mb-0 text-secondary">{{ $label }}</p>
                                        <h4 class="my-1">{{ number_format($count) }}</h4>
                                    </div>
                                    <div class="ms-auto fs-1 text-{{ $color }}"><i class="bx {{ $icon }}"></i></div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- FILTERS --}}
            <div class="card mb-3">
                <div class="card-body">
                    <form method="GET" action="{{ route('superadmin.delivery-rates.index') }}" class="row g-2 align-items-end">
                        <div class="col-md-5">
                            <label class="form-label mb-1">Search</label>
                            <input type="text" name="search" class="form-control" placeholder="Rate name..." value="{{ request('search') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1">Zone</label>
                            <select name="zone" class="form-select">
                                <option value="">All Zones</option>
                                @foreach ($zones as $z)
                                    <option value="{{ $z->id }}" {{ (string) request('zone') === (string) $z->id ? 'selected' : '' }}>{{ $z->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 d-flex gap-2">
                            <button class="btn btn-primary flex-fill" type="submit"><i class="bx bx-filter-alt"></i> Filter</button>
                            <a href="{{ route('superadmin.delivery-rates.index') }}" class="btn btn-light">Reset</a>
                        </div>
                    </form>
                </div>
            </div>

            {{-- TABLE --}}
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table align-middle table-hover mb-0">
                            <thead class="table-light">
                            <tr>
                                <th>ID#</th>
                                <th>Name</th>
                                <th>Zones & charges</th>
                                <th>Applies to</th>
                                <th>Created</th>
                                <th class="text-end">Actions</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse ($rates as $rate)
                                <tr>
                                    <td>#{{ $rate->id }}</td>
                                    <td class="fw-bold">{{ $rate->name }}</td>
                                    <td class="small">
                                        <div>{{ $rate->shippingZone->name ?? '—' }}: <strong>৳{{ number_format($rate->rate, 2) }}</strong></div>
                                        @if($rate->alternateShippingZone)
                                            <div>{{ $rate->alternateShippingZone->name }}: <strong>৳{{ number_format($rate->alternate_rate, 2) }}</strong></div>
                                        @endif
                                    </td>
                                    <td class="small">
                                        @if($rate->category || $rate->subCategory || $rate->product_keyword)
                                            {{ $rate->category->name ?? 'Any category' }}{{ $rate->subCategory ? ' › ' . $rate->subCategory->name : '' }}{{ $rate->product_keyword ? ' · contains: ' . $rate->product_keyword : '' }}
                                        @else
                                            <span class="text-muted">Zone default</span>
                                        @endif
                                    </td>
                                    <td class="small text-muted">{{ $rate->created_at->format('d M Y') }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('superadmin.delivery-rates.show', $rate) }}" class="btn btn-sm btn-outline-info" title="View"><i class="bx bx-show"></i></a>
                                        <a href="{{ route('superadmin.delivery-rates.edit', $rate) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bx bx-edit"></i></a>
                                        <form action="{{ route('superadmin.delivery-rates.destroy', $rate) }}" method="POST" class="d-inline"
                                              onsubmit="return confirm('এই rate টি delete করবেন?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bx bx-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <i class="bx bx-purchase-tag-alt fs-1 d-block mb-2"></i>
                                        কোনো delivery rate পাওয়া যায়নি।
                                        <div class="mt-2">
                                            <a href="{{ route('superadmin.delivery-rates.create') }}" class="btn btn-sm btn-primary">Add your first rate</a>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3">
                        {{ $rates->links() }}
                    </div>
                </div>
            </div>

        </div>
    </div>
@endsection
