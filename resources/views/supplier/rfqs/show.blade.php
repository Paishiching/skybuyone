@extends('layouts.supplier.app')
@section('title', 'Reply to '.$rfq->products_label)
@section('content')
<div class="card mb-3">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between gap-2">
            <div>
                <h4>{{ $rfq->products_label }}</h4>
                <p class="text-muted mb-0">Posted {{ $rfq->created_at->format('d M Y') }}</p>
            </div>
            <a class="btn btn-outline-secondary align-self-start" href="{{ route('supplier.rfqs.index') }}">All inquiries</a>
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

        <h6 class="mt-4">Requirements</h6>
        <p class="border rounded p-3" style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $rfq->requirements }}</p>

        @if($rfq->attachments)
            <div class="d-flex flex-wrap gap-2 mb-3">
                @foreach($rfq->attachments as $path)
                    <a href="{{ asset('storage/'.$path) }}" target="_blank" rel="noopener"><img src="{{ asset('storage/'.$path) }}" alt="Reference product" style="width:90px;height:90px;object-fit:cover;border-radius:8px"></a>
                @endforeach
            </div>
        @endif

        <div class="alert alert-info mb-0 small">
            <b>Customer:</b> {{ $rfq->buyer_name }} ·
            <b>Preferred payment:</b> {{ $rfq->payment_method ?: '—' }}
            @if($rfq->share_business_card)
                <br><b>Contact:</b> {{ $rfq->buyer_email ?: '—' }}
                @if($rfq->buyer_phone)
                    @if($rfq->buyer_whatsapp === $rfq->buyer_phone)
                        · Mobile / WhatsApp: {{ $rfq->buyer_phone }}
                    @else
                        · Mobile: {{ $rfq->buyer_phone }}
                        @if($rfq->buyer_whatsapp) · WhatsApp: {{ $rfq->buyer_whatsapp }} @endif
                    @endif
                @endif
            @else
                <br><span class="text-muted">Contact details were not shared by the customer.</span>
            @endif
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <h5>{{ $quote ? 'Update your reply' : 'Send a reply' }}</h5>
        <form action="{{ route('supplier.rfqs.quote', $rfq) }}" method="POST" class="row g-3">
            @csrf
            <div class="col-12 col-md-5">
                <label class="form-label">Your price (BDT) *</label>
                <input class="form-control" type="number" name="unit_price" step="0.01" min="0.01" required value="{{ old('unit_price', $quote?->unit_price) }}">
                @error('unit_price')<small class="text-danger">{{ $message }}</small>@enderror
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label">Lead time (days)</label>
                <input class="form-control" type="number" name="lead_time_days" min="1" value="{{ old('lead_time_days', $quote?->lead_time_days) }}">
            </div>
            <div class="col-12">
                <label class="form-label">Message</label>
                <textarea class="form-control" name="message" rows="4" maxlength="2000">{{ old('message', $quote?->message) }}</textarea>
            </div>
            <div class="col-12"><button class="btn btn-primary" type="submit">Send reply to customer</button></div>
        </form>
    </div>
</div>
@endsection
