@extends('layouts.admin.app')
@section('title', 'Customer inquiry details')
@section('panel_content')
@php
    $isSuperadmin = request()->routeIs('superadmin.*');
    $indexRoute = $isSuperadmin ? route('superadmin.rfqs.index') : route('admin.rfqs.index');
@endphp
<div class="card mb-3">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between gap-2">
            <div>
                <h4>{{ $rfq->products_label }}</h4>
                <p class="text-muted mb-0">Received {{ $rfq->created_at->format('d M Y, g:i A') }}</p>
            </div>
            <a class="btn btn-outline-secondary align-self-start" href="{{ $indexRoute }}">Back to inquiries</a>
        </div>

        <h6 class="mt-4">Requested products</h6>
        @if($rfq->products->isNotEmpty())
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>#</th><th>Product</th><th>Qty</th><th>Expected price</th></tr></thead>
                    <tbody>
                    @foreach($rfq->products as $item)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $item->name }}</td>
                            <td>{{ number_format($item->quantity ?: 0) }}</td>
                            <td>{{ $item->expected_price ? 'BDT '.number_format($item->expected_price, 2) : '—' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="text-muted mb-0">{{ $rfq->product_name }}</p>
        @endif

        <h6 class="mt-4">Customer question / requirements</h6>
        <p class="border rounded p-3" style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $rfq->requirements }}</p>

        <h6>Customer details</h6>
        <div class="row g-2 small">
            <div class="col-md-6"><b>Name:</b> {{ $rfq->buyer_name }}</div>
            <div class="col-md-6"><b>Email:</b> {{ $rfq->buyer_email ?: '—' }}</div>
            @if($rfq->buyer_whatsapp && $rfq->buyer_whatsapp === $rfq->buyer_phone)
                <div class="col-md-6"><b>Mobile / WhatsApp:</b> {{ $rfq->buyer_phone }}</div>
            @else
                <div class="col-md-6"><b>Mobile:</b> {{ $rfq->buyer_phone ?: '—' }}</div>
                <div class="col-md-6"><b>WhatsApp:</b> {{ $rfq->buyer_whatsapp ?: '—' }}</div>
            @endif
            <div class="col-md-6"><b>Preferred payment:</b> {{ $rfq->payment_method ?: '—' }}</div>
            <div class="col-md-6"><b>Contact shared with suppliers:</b> {{ $rfq->share_business_card ? 'Yes' : 'No' }}</div>
        </div>

        @if($rfq->attachments)
            <h6 class="mt-4">Reference images</h6>
            <div class="d-flex gap-2 flex-wrap">
                @foreach($rfq->attachments as $path)
                    <a href="{{ asset('storage/'.$path) }}" target="_blank" rel="noopener"><img src="{{ asset('storage/'.$path) }}" alt="Product reference" style="width:100px;height:100px;object-fit:cover;border-radius:8px"></a>
                @endforeach
            </div>
        @endif
    </div>
</div>

<div class="card">
    <div class="card-body">
        <h5>Supplier replies</h5>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th>Supplier</th><th>Price</th><th>Lead time</th><th>Message</th></tr></thead>
                <tbody>
                @forelse($rfq->quotes as $quote)
                    <tr>
                        <td>{{ $quote->supplier->company_name }}</td>
                        <td>BDT {{ number_format($quote->unit_price, 2) }}</td>
                        <td>{{ $quote->lead_time_days ? $quote->lead_time_days.' days' : '—' }}</td>
                        <td>{{ $quote->message ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-muted">No supplier responses yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
