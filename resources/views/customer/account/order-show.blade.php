<!--@extends('layouts.frontend.app')-->

<!--@section('title', 'Order Details #' . $order->order_number)-->

<!--@php-->
<!--    $hasInvoiceRoute = \Illuminate\Support\Facades\Route::has('account.orders.invoice');-->
<!--    $homeUrl = \Illuminate\Support\Facades\Route::has('homes') ? route('homes') : url('/');-->
<!--    $ordersUrl = \Illuminate\Support\Facades\Route::has('account.orders') ? route('account.orders') : url('/account/orders');-->
<!--@endphp-->

<!--@section('content')-->
<!--    <link rel="stylesheet" href="{{ asset('/') }}frontend/assets/css/eb-checkout-success.css?v=3">-->

<!--    <div class="cs-page">-->
<!--        <div class="container">-->
<!--            <div class="cs-card cs-order-detail-page">-->
<!--                <div class="cs-detail-heading">-->
<!--                    <div>-->
<!--                        <h1>Order Details</h1>-->
<!--                        <p>Order <span class="no">#{{ $order->order_number }}</span> · {{ $order->created_at?->format('d M Y, h:i A') }}</p>-->
<!--                    </div>-->
<!--                    @if ($hasInvoiceRoute)-->
<!--                        <a href="{{ route('account.orders.invoice', $order->order_number) }}" class="cs-btn outline cs-print-button">View invoice / Print</a>-->
<!--                    @endif-->
<!--                </div>-->

<!--                <div class="cs-order-meta">-->
<!--                    <div><span>Order status</span><strong>{{ str($order->status)->replace('_', ' ')->title() }}</strong></div>-->
<!--                    <div><span>Payment status</span><strong>{{ str($order->payment_status ?: 'unpaid')->replace('_', ' ')->title() }}</strong></div>-->
<!--                    <div><span>Payment method</span><strong>{{ str($order->payments->first()?->paymentMethod?->name ?? $order->payments->first()?->payment_method_code ?? $order->payments->first()?->payment_method ?? '—')->replace('_', ' ')->title() }}</strong></div>-->
<!--                </div>-->

<!--                <section class="cs-order-section">-->
<!--                    <h2>Order items</h2>-->
<!--                    <div class="cs-table-wrap">-->
<!--                        <table class="cs-order-table">-->
<!--                            <thead><tr><th>Product</th><th>Qty</th><th>Unit price</th><th>Total</th></tr></thead>-->
<!--                            <tbody>-->
<!--                            @forelse ($order->orderItems as $item)-->
<!--                                <tr>-->
<!--                                    <td>-->
<!--                                        <strong>{{ $item->product->name ?? 'Product' }}</strong>-->
<!--                                        @php-->
<!--                                            $selectedAttributes = is_array($item->selected_attributes) ? $item->selected_attributes : [];-->
<!--                                            $hasCapacityAttribute = collect(array_keys($selectedAttributes))->contains(fn ($name) => preg_match('/(capacity|ton|cooling)/i', (string) $name));-->
<!--                                            $actualProductCapacity = $hasCapacityAttribute ? null : ($item->ac_spec['product_capacity'] ?? collect($item->product?->productSpecifications)->first(function ($spec) {-->
<!--                                                return preg_match('/(ton|capacity|cooling)/i', (string) $spec->name);-->
<!--                                            })?->value);-->
<!--                                        @endphp-->
<!--                                        @if (view()->exists('orders.partials.item-attributes'))-->
<!--                                            @include('orders.partials.item-attributes', ['item' => $item])-->
<!--                                        @endif-->
<!--                                        @if ($actualProductCapacity)-->
<!--                                            <small class="cs-ac-detail">Product capacity: {{ $actualProductCapacity }}</small>-->
<!--                                        @endif-->
<!--                                        @if ($item->ac_spec)-->
<!--                                            <small class="cs-ac-detail">Room recommendation: {{ $item->ac_spec['capacity'] ?? 'Sizing requested' }}{{ !empty($item->ac_spec['btu']) ? ' · '.number_format((int) $item->ac_spec['btu']).' BTU/hr' : '' }}{{ !empty($item->ac_spec['room_size']) ? ' · '.$item->ac_spec['room_size'] : '' }}</small>-->
<!--                                            <small class="cs-ac-detail">Sunlight: {{ $item->ac_spec['sun_walls'] ?? '—' }} · Wall: {{ $item->ac_spec['wall_type'] ?? '—' }} · Position: {{ $item->ac_spec['room_position'] ?? '—' }} · Windows: {{ $item->ac_spec['windows'] ?? '—' }} · Doors: {{ $item->ac_spec['doors'] ?? '—' }} · People: {{ $item->ac_spec['people'] ?? '—' }}</small>-->
<!--                                        @endif-->
<!--                                    </td>-->
<!--                                    <td>{{ $item->quantity }}</td>-->
<!--                                    <td>৳ {{ number_format($item->unit_price, 2) }}</td>-->
<!--                                    <td>৳ {{ number_format($item->total_price, 2) }}</td>-->
<!--                                </tr>-->
<!--                            @empty-->
<!--                                <tr><td colspan="4">No items in this order.</td></tr>-->
<!--                            @endforelse-->
<!--                            </tbody>-->
<!--                        </table>-->
<!--                    </div>-->
<!--                </section>-->

<!--                <section class="cs-order-section cs-delivery">-->
<!--                    <h2>Delivery details</h2>-->
<!--                    <p><strong>{{ $order->shippingAddress->recipient_name ?? $order->name ?? '—' }}</strong> · {{ $order->shippingAddress->phone ?? $order->phone ?? '—' }}</p>-->
<!--                    <p>{{ collect([$order->shippingAddress->address_line1 ?? null, $order->shippingAddress->address_line2 ?? null, $order->shippingAddress->city ?? null, $order->shippingAddress->state ?? null, $order->shippingAddress->postal_code ?? null])->filter()->implode(', ') ?: 'Address not provided' }}</p>-->
<!--                </section>-->

<!--                @if ($order->shipments->isNotEmpty())-->
<!--                    @php-->
<!--                        $latestShipment = $order->shipments->sortByDesc('id')->first();-->
<!--                    @endphp-->
<!--                    <section class="cs-order-section cs-delivery">-->
<!--                        <h2>Delivery tracking</h2>-->
<!--                        <p><strong>Status:</strong> {{ str($latestShipment->status)->replace('_', ' ')->title() }} · <strong>Courier:</strong> {{ $latestShipment->courier->name ?? '—' }}</p>-->
<!--                        @if ($latestShipment->tracking_number)-->
<!--                            <p><strong>Tracking number:</strong> {{ $latestShipment->tracking_number }}</p>-->
<!--                        @endif-->
<!--                        @if ($latestShipment->expected_arrival_at)-->
<!--                            <p><strong>Expected arrival:</strong> {{ \Illuminate\Support\Carbon::parse($latestShipment->expected_arrival_at)->format('d M Y') }}</p>-->
<!--                        @endif-->
<!--                    </section>-->
<!--                @endif-->

<!--                @if ($order->payments->isNotEmpty())-->
<!--                    <section class="cs-order-section">-->
<!--                        <h2>Payment records</h2>-->
<!--                        @foreach ($order->payments as $payment)-->
<!--                            <p>{{ str($payment->paymentMethod?->name ?? $payment->payment_method_code ?? $payment->payment_method ?? 'Payment')->replace('_', ' ')->title() }} · ৳ {{ number_format($payment->amount ?? 0, 2) }} · {{ str($payment->status ?? 'pending')->replace('_', ' ')->title() }}</p>-->
<!--                        @endforeach-->
<!--                    </section>-->
<!--                @endif-->

<!--                <div class="cs-order-total">-->
<!--                    <div><span>Subtotal</span><b>৳ {{ number_format($order->subtotal, 2) }}</b></div>-->
<!--                    <div><span>Discount</span><b>− ৳ {{ number_format($order->discount, 2) }}</b></div>-->
<!--                    <div><span>Shipping</span><b>৳ {{ number_format($order->shipping_cost, 2) }}</b></div>-->
<!--                    <div class="grand"><span>Order total</span><b>৳ {{ number_format($order->total, 2) }}</b></div>-->
<!--                </div>-->

<!--                <div class="cs-btns cs-actions">-->
<!--                    @if ($hasInvoiceRoute)-->
<!--                        <a href="{{ route('account.orders.invoice', $order->order_number) }}" class="cs-btn outline">View invoice / Print</a>-->
<!--                    @endif-->
<!--                    <a href="{{ $ordersUrl }}" class="cs-btn outline">My orders</a>-->
<!--                    <a href="{{ $homeUrl }}" class="cs-btn fill">Continue shopping</a>-->
<!--                </div>-->
<!--            </div>-->
<!--        </div>-->
<!--    </div>-->
<!--@endsection-->