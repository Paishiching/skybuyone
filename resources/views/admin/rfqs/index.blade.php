@extends('layouts.admin.app')
@section('title', 'Customer inquiries')
@section('panel_content')
@php
    $isSuperadmin = request()->routeIs('superadmin.*');
    $showRouteName = $isSuperadmin ? 'superadmin.rfqs.show' : 'admin.rfqs.show';
@endphp
<div class="card">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h4 class="mb-1">Customer inquiries</h4>
                <p class="text-muted mb-0">Product questions and price requests sent by customers.</p>
            </div>
            <span class="badge bg-primary">{{ $rfqs->total() }} total</span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Product / inquiry</th><th>Customer</th><th>Qty / budget</th><th>Payment method</th><th>Replies</th><th>Received</th><th></th></tr></thead>
                <tbody>
                @forelse($rfqs as $rfq)
                    <tr>
                        <td>
                            <strong>{{ $rfq->products_label }}</strong>
                            <div class="small text-muted text-truncate" style="max-width:280px">{{ $rfq->requirements }}</div>
                        </td>
                        <td>{{ $rfq->buyer_name }}<div class="small text-muted">{{ $rfq->buyer_email }}</div></td>
                        <td>{{ number_format($rfq->total_quantity) }}<div class="small text-muted">{{ $rfq->expected_price_label ?: '—' }}</div></td>
                        <td>{{ $rfq->payment_method ?: '—' }}</td>
                        <td>{{ $rfq->quotes_count }}</td>
                        <td>{{ $rfq->created_at->format('d M Y, g:i A') }}</td>
                        <td><a class="btn btn-sm btn-outline-primary" href="{{ route($showRouteName, $rfq) }}">View inquiry</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center py-5 text-muted">No customer inquiries yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $rfqs->links() }}
    </div>
</div>
@endsection
