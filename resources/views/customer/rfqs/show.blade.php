@extends('customer.account.layout')
@section('title', $rfq->products_label)
@section('account')
<div class="dsh-card">
    <div class="dsh-card-head"><h3>{{ $rfq->products_label }}</h3><a href="{{ route('customer.rfqs.index') }}">All inquiries</a></div>

    <div class="rfq-content">
        @if($rfq->products->isNotEmpty())
            <h4>Requested products</h4>
            <div class="rfq-products">
                @foreach($rfq->products as $item)
                    <div class="rfq-product">
                        <strong>{{ $item->name }}</strong>
                        <span class="rfq-product-meta">
                            Qty: {{ number_format($item->quantity ?: 0) }}
                            @if($item->expected_price) · Expected price: BDT {{ number_format($item->expected_price, 2) }} @endif
                        </span>
                    </div>
                @endforeach
            </div>
        @endif

        <h4>Your details</h4>
        <div class="rfq-details">
            <span><b>Name:</b> {{ $rfq->buyer_name }}</span>
            @if($rfq->buyer_whatsapp && $rfq->buyer_whatsapp === $rfq->buyer_phone)
                <span><b>Mobile / WhatsApp:</b> {{ $rfq->buyer_phone }}</span>
            @else
                <span><b>Mobile:</b> {{ $rfq->buyer_phone ?: '—' }}</span>
                <span><b>WhatsApp:</b> {{ $rfq->buyer_whatsapp ?: '—' }}</span>
            @endif
            <span><b>Email:</b> {{ $rfq->buyer_email ?: '—' }}</span>
            <span><b>Preferred payment:</b> {{ $rfq->payment_method ?: '—' }}</span>
        </div>

        <h4>Requirements</h4>
        <p class="rfq-text">{{ $rfq->requirements }}</p>

        @if($rfq->attachments)
            <h4>Photos</h4>
            <div class="rfq-images">
                @foreach($rfq->attachments as $path)
                    <a href="{{ asset('storage/'.$path) }}" target="_blank" rel="noopener"><img src="{{ asset('storage/'.$path) }}" alt="Product reference photo"></a>
                @endforeach
            </div>
        @endif

        <h4>Supplier replies ({{ $rfq->quotes->count() }})</h4>
        @forelse($rfq->quotes as $quote)
            <article class="rfq-quote">
                <b>{{ $quote->supplier->company_name }}</b>
                <strong>BDT {{ number_format($quote->unit_price, 2) }}</strong>
                @if($quote->lead_time_days)<span>{{ $quote->lead_time_days }} days lead time</span>@endif
                @if($quote->message)<p>{{ $quote->message }}</p>@endif
            </article>
        @empty
            <p>Suppliers have not replied yet. Their replies will appear here.</p>
        @endforelse
    </div>
</div>
<style>
    .rfq-content{padding:22px;overflow-wrap:anywhere}
    .rfq-content h4{margin:22px 0 8px;font-size:15px;color:#1d2b3f}
    .rfq-content h4:first-child{margin-top:0}
    .rfq-text{white-space:pre-wrap}
    .rfq-products{display:grid;gap:8px}
    .rfq-product{border:1px solid #e8edf5;border-radius:10px;padding:12px 14px;background:#fcfdff;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px}
    .rfq-product-meta{color:#c84f05;font-size:13px;font-weight:700}
    .rfq-details{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px 18px;font-size:13px;color:#344054}
    .rfq-images{display:flex;gap:10px;flex-wrap:wrap}
    .rfq-images img{width:96px;height:96px;object-fit:cover;border-radius:8px}
    .rfq-quote{display:grid;gap:6px;padding:16px;margin:12px 0;border:1px solid #e8edf5;border-radius:12px}
    .rfq-quote strong{color:#de5c0a}
    @media(max-width:600px){.rfq-details{grid-template-columns:1fr}}
</style>
@endsection
