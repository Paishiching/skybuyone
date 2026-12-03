@extends('customer.account.layout')

@section('account')

    <div class="dsh-card">
        <div class="dsh-card-head"><h3>My Orders</h3></div>

        @if($orders->count())
            <div class="table-responsive">
                <table class="dsh-table">
                    <thead>
                    <tr><th>Order No</th><th>Date</th><th>Items</th><th>Total</th><th>Payment</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                    @foreach($orders as $order)
                        <tr>
                            <td><span class="dsh-ordno">#{{ $order->order_number }}</span></td>
                            <td class="dsh-date">{{ $order->created_at->format('d M Y') }}<small>{{ $order->created_at->format('h:i A') }}</small></td>
                            <td>
                                {{ $order->orderItems->count() }} item{{ $order->orderItems->count() === 1 ? '' : 's' }}
                                @foreach($order->orderItems as $item)
                                    @php
                                        $selectedAttributes = is_array($item->selected_attributes) ? $item->selected_attributes : [];
                                        $hasCapacityAttribute = collect(array_keys($selectedAttributes))->contains(fn ($name) => preg_match('/(capacity|ton|cooling)/i', (string) $name));
                                    @endphp
                                    <div class="small text-muted mt-1">
                                        <strong>{{ $item->product->name ?? 'Product' }}</strong>
                                        @include('orders.partials.item-attributes', ['item' => $item, 'class' => 'small text-muted'])
                                        @if(!$hasCapacityAttribute && ($item->ac_spec['product_capacity'] ?? null))
                                            <div>Product capacity: {{ $item->ac_spec['product_capacity'] }}</div>
                                        @endif
                                    </div>
                                @endforeach
                            </td>
                            <td><strong>Tk. {{ number_format($order->total, 2) }}</strong></td>
                            <td><span class="dsh-badge {{ $order->payment_status }}">{{ $order->payment_status ?: 'unpaid' }}</span></td>
                            @php($orderStatus = $order->shipments->sortByDesc('id')->first()?->status ?: $order->status)
                            @php($orderStatusLabel = str($orderStatus)->replace('_', ' ')->title())
                            <td><span class="dsh-badge {{ $orderStatus }}">{{ $orderStatusLabel }}</span></td>
                            <td><a class="dsh-view" href="{{ route('account.orders.show', $order->order_number) }}" target="_blank" rel="noopener">Invoice</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            @if($orders->hasPages())
                <div class="dsh-foot">{{ $orders->links() }}</div>
            @endif
        @else
            <div class="dsh-empty">
                <svg fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4zM3 6h18M16 10a4 4 0 01-8 0"/></svg>
                <p>Apni ekhono kono order koren ni.</p>
                <a href="{{ route('homes') }}" class="dsh-btn">Start Shopping</a>
            </div>
        @endif
    </div>

@endsection