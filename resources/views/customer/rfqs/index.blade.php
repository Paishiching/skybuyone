@extends('customer.account.layout')
@section('title', 'My inquiries')
@section('account')
<div class="dsh-card">
    <div class="dsh-card-head"><h3>My inquiries</h3><a class="dsh-view" href="{{ route('customer.rfqs.create') }}">New inquiry</a></div>

    @forelse($rfqs as $rfq)
        <a class="rfq-row" href="{{ route('customer.rfqs.show', $rfq) }}">
            <span>
                <strong>{{ $rfq->products_label }}</strong>
                <small>Qty: {{ number_format($rfq->total_quantity) }}{{ $rfq->expected_price_label ? ' · Budget: '.$rfq->expected_price_label : '' }}{{ $rfq->payment_method ? ' · '.$rfq->payment_method : '' }} · {{ $rfq->created_at->format('d M Y') }}</small>
            </span>
            <span class="dsh-badge {{ $rfq->quotes_count ? '' : 'rfq-badge-muted' }}">{{ $rfq->quotes_count ? $rfq->quotes_count.' '.(\Illuminate\Support\Str::plural('reply', $rfq->quotes_count)) : 'Awaiting replies' }}</span>
        </a>
    @empty
        <p class="rfq-empty">No inquiries yet. Send an inquiry and collect supplier replies.</p>
    @endforelse

    <div class="dsh-foot">{{ $rfqs->links() }}</div>
</div>
<style>
    .rfq-row{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:18px 22px;border-bottom:1px solid #edf0f5;color:#24324a;text-decoration:none;min-width:0}
    .rfq-row>span:first-child{min-width:0}
    .rfq-row strong,.rfq-row small{display:block;overflow-wrap:anywhere}
    .rfq-row small{color:#667085;margin-top:5px}
    .rfq-empty{padding:24px}.rfq-badge-muted{background:#f2f4f7;color:#667085}
    .dsh-foot{padding:16px;overflow:auto}
</style>
@endsection
