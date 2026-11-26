@extends('layouts.supplier.app')
@section('title', 'Customer inquiries')
@section('content')
<div class="card">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div><h4 class="mb-1">Customer inquiries</h4><p class="text-muted mb-0">Reply to price and product questions sent by customers.</p></div>
            <span class="badge bg-primary">{{ $rfqs->total() }} total</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Product / inquiry</th><th>Qty / budget</th><th>Payment method</th><th>Received</th><th>Replies</th><th></th></tr></thead>
                <tbody>
                @forelse($rfqs as $rfq)
                    <tr>
                        <td><strong>{{ $rfq->products_label }}</strong><div class="small text-muted text-truncate" style="max-width:320px">{{ $rfq->requirements }}</div></td>
                        <td>{{ number_format($rfq->total_quantity) }}<div class="small text-muted">{{ $rfq->expected_price_label ?: '—' }}</div></td>
                        <td>{{ $rfq->payment_method ?: '—' }}</td>
                        <td>{{ $rfq->created_at->format('d M Y') }}</td>
                        <td>{{ $rfq->quotes_count }}</td>
                        <td><a class="btn btn-sm btn-outline-primary" href="{{ route('supplier.rfqs.show', $rfq) }}">View / reply</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-5 text-muted">No open customer inquiries yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $rfqs->links() }}
    </div>
</div>
@endsection
