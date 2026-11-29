@extends(auth()->user()->hasRole('superadmin') ? 'layouts.superadmin.panel' : 'layouts.admin.app')
@section('title', 'Order '.$order->formatted_reference)
@section('panel_content')
@php($ordersIndexRoute = auth()->user()->hasRole('superadmin') ? 'superadmin.manual-orders.index' : 'admin.orders.orders.index')
@php($transportCreateRoute = auth()->user()->hasRole('superadmin') ? 'superadmin.delivery-transport.create' : 'admin.orders.shipments.create')
@php($depositReceiptRoute = auth()->user()->hasRole('superadmin') ? 'superadmin.payment-deposits.receipt' : 'admin.payment-deposits.receipt')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3"><div><h3 class="mb-1">Order {{ $order->formatted_reference }}</h3><div class="text-muted">{{ $order->created_at?->format('d M Y, g:i A') }}</div></div><div class="d-flex gap-2"><a class="btn btn-primary" href="{{ route('admin.orders.orders.invoice', $order) }}" target="_blank" rel="noopener"><i class="bx bx-printer"></i> View / Print Invoice</a><a class="btn btn-outline-secondary" href="{{ route($ordersIndexRoute) }}">Back to orders</a></div></div>
<div class="card mb-3">
    <div class="card-body">
        <h5>Order items</h5>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th>Product</th><th>Quantity</th><th>Unit price</th><th>Total</th></tr></thead>
                <tbody>
                @foreach($order->orderItems as $item)
                    @php
                        $acSpec = $item->ac_spec;
                        $selectedAttributes = is_array($item->selected_attributes) ? $item->selected_attributes : [];
                        $hasCapacityAttribute = collect(array_keys($selectedAttributes))->contains(fn ($name) => preg_match('/(capacity|ton|cooling)/i', (string) $name));
                        $actualProductCapacity = $hasCapacityAttribute ? null : ($acSpec['product_capacity'] ?? $item->product?->productSpecifications->first(function ($spec) {
                            return preg_match('/(ton|capacity|cooling)/i', (string) $spec->name);
                        })?->value);
                    @endphp
                    <tr>
                        <td>
                            {{ $item->product->name ?? 'Product' }}
                            @include('orders.partials.item-attributes', ['item' => $item])
                            @if($actualProductCapacity)<div class="small text-success mt-1"><strong>Product capacity:</strong> {{ $actualProductCapacity }}</div>@endif
                            @if($acSpec)
                                <div class="small text-primary mt-1">
                                    <strong>Room recommendation:</strong> {{ $acSpec['capacity'] ?? 'Sizing requested' }}{{ !empty($acSpec['btu']) ? ' · '.number_format((int) $acSpec['btu']).' BTU/hr' : '' }}{{ !empty($acSpec['room_size']) ? ' · '.$acSpec['room_size'] : '' }}
                                    <br><span class="text-muted">Sunlight: {{ $acSpec['sun_walls'] ?? '—' }} · Wall: {{ $acSpec['wall_type'] ?? '—' }} · Position: {{ $acSpec['room_position'] ?? '—' }} · Windows: {{ $acSpec['windows'] ?? '—' }} · Doors: {{ $acSpec['doors'] ?? '—' }} · People: {{ $acSpec['people'] ?? '—' }}</span>
                                </div>
                            @endif
                        </td>
                        <td>{{ $item->quantity }}</td>
                        <td>BDT {{ number_format($item->unit_price ?? $item->price ?? 0, 2) }}</td>
                        <td>BDT {{ number_format($item->total_price ?? $item->total ?? 0, 2) }}</td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot><tr><th colspan="3" class="text-end">Order total</th><th>BDT {{ number_format($order->total, 2) }}</th></tr></tfoot>
            </table>
        </div>
    </div>
</div>
<div class="card"><div class="card-body"><h5>Payment and deposit details</h5>@forelse($order->payments as $payment)<div class="border rounded p-3 mb-3"><div class="d-flex justify-content-between"><b>{{ \Illuminate\Support\Str::headline($payment->paymentMethod?->name ?? $payment->payment_method_code ?? 'Payment') }}</b><span>BDT {{ number_format($payment->amount, 2) }} · {{ ucfirst($payment->status) }}</span></div>
@if($payment->payer_account || $payment->transaction_ref || $payment->submitted_amount !== null)<div class="small mt-2">@if($payment->payer_account)Sender account: {{ $payment->payer_account }} · @endif@if($payment->transaction_ref)Transfer / transaction ID: {{ $payment->transaction_ref }} · @endif@if($payment->submitted_amount !== null)Amount submitted: BDT {{ number_format($payment->submitted_amount, 2) }}@endif</div>@endif
@if($payment->depositDetails)@php $deposit=$payment->depositDetails; @endphp<div class="mt-3"><div>Deposit date: {{ $deposit->deposit_date->format('d M Y') }}</div><div>Depositor bank: {{ $deposit->depositor_bank }} · {{ $deposit->depositor_branch }}</div><div>Type: {{ \Illuminate\Support\Str::headline($deposit->deposit_type) }} · Amount: BDT {{ number_format($deposit->amount,2) }}</div><div>Receiving account: {{ $deposit->company_account }} · {{ $deposit->bank_name }} · {{ $deposit->company_name }}</div>@if($deposit->receipt_id)<div>Receipt ID: {{ $deposit->receipt_id }}</div>@endif @if($deposit->remark)<p class="mt-2">{{ $deposit->remark }}</p>@endif<a href="{{ route($depositReceiptRoute,$deposit) }}" class="btn btn-sm btn-outline-primary mt-2" target="_blank" rel="noopener">View deposit receipt</a></div>@endif
</div>@empty<p class="text-muted mb-0">No payment record found.</p>@endforelse</div></div>
<div class="card mt-3"><div class="card-body"><div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3"><h5 class="mb-0">Delivery transport</h5>@if(!$order->shipments->count())<a class="btn btn-sm btn-outline-primary" href="{{ route($transportCreateRoute) }}">Add transport details</a>@endif</div>
@forelse($order->shipments as $shipment)<div class="row g-3"><div class="col-md-4"><div class="small text-muted">Driver</div><strong>{{ $shipment->driver_name ?: '—' }}</strong><div>{{ $shipment->driver_phone }}</div></div><div class="col-md-4"><div class="small text-muted">Vehicle</div><strong>{{ $shipment->vehicle_number ?: '—' }}</strong><div>{{ $shipment->vehicle_owner }}</div></div><div class="col-md-4"><div class="small text-muted">Expected arrival</div><strong>{{ $shipment->expected_arrival_at?->format('d M Y') ?? '—' }}</strong></div></div>@empty<p class="text-muted mb-0">No delivery transport details have been added yet.</p>@endforelse
</div></div>
@endsection
