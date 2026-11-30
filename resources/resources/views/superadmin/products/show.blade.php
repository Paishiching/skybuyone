@extends('layouts.superadmin.app')

@section('title', 'Product Preview')

@section('content')
    <div class="page-wrapper">
        <div class="page-content">
            <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
                <div class="breadcrumb-title pe-3">Products</div>
                <div class="ps-3">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0 p-0">
                            <li class="breadcrumb-item"><a href="{{ route('superadmin.dashboards') }}"><i class="bx bx-home-alt"></i></a></li>
                            <li class="breadcrumb-item"><a href="{{ route('superadmin.products.index') }}">Products</a></li>
                            <li class="breadcrumb-item active" aria-current="page">#{{ $product->id }}</li>
                        </ol>
                    </nav>
                </div>
                <div class="ms-auto d-flex gap-2">
                    <a href="{{ route('superadmin.products.index') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="bx bx-arrow-back"></i> Back to list
                    </a>
                    <a href="{{ route('superadmin.products.edit', $product->id) }}" class="btn btn-sm btn-primary">
                        <i class="bx bxs-edit"></i> Edit
                    </a>
                    <a href="{{ route('products.details', $product->slug) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">
                        <i class="bx bx-link-external"></i> Open frontend page
                    </a>
                </div>
            </div>

            <div class="d-flex align-items-center justify-content-between">
                <h6 class="mb-0 text-uppercase">Frontend Product Details Preview</h6>
                <span class="text-muted small">{{ $product->name }}</span>
            </div>
            <hr/>

            <div class="card">
                <div class="card-body p-0">
                    <iframe src="{{ route('products.details', $product->slug) }}?preview=1"
                            title="Frontend product details for {{ $product->name }}"
                            class="w-100"
                            style="height: calc(100vh - 230px); min-height: 700px; border: 0;"></iframe>
                </div>
            </div>
        </div>
    </div>
@endsection
