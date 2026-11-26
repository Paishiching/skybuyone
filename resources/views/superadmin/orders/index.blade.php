@extends('layouts.superadmin.app')

@section('title','Orders')

@section('content')
    @php
        $orderUser = auth()->user();
        $canDeleteOrders = $orderUser->can('superadmin.orders.destroy');
        $canViewOrderInvoice = $orderUser->can('superadmin.orders.invoice');
    @endphp
    <div class="page-wrapper">
        <div class="page-content">

            <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
                <div class="breadcrumb-title pe-3">Sales</div>
                <div class="ps-3">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0 p-0">
                            <li class="breadcrumb-item"><a href="{{ route('superadmin.dashboards') }}"><i class="bx bx-home-alt"></i></a></li>
                            <li class="breadcrumb-item active" aria-current="page">Orders</li>
                        </ol>
                    </nav>
                </div>
            </div>

            @foreach (['success' => 'success', 'error' => 'danger'] as $key => $type)
                @if (session($key))
                    <div class="alert alert-{{ $type }} alert-dismissible fade show" role="alert">
                        {{ session($key) }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
            @endforeach

            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="card">
                <div class="card-body">
                    <section class="order-filter-panel mb-4">
                        <div class="order-panel-title">Filter</div>
                        <form method="GET" action="{{ route('superadmin.orders.index') }}" class="row g-3 align-items-end">
                            <div class="col-12 col-md-6 col-xl-2">
                                <label class="form-label" for="order-info">Order info</label>
                                <input id="order-info" type="search" name="info" value="{{ request('info') }}" class="form-control" placeholder="Reference order info">
                            </div>
                            <div class="col-12 col-md-6 col-xl-2">
                                <label class="form-label" for="order-code">Order code</label>
                                <input id="order-code" type="search" name="code" value="{{ request('code') }}" class="form-control" placeholder="Reference order ID">
                            </div>
                            <div class="col-12 col-md-6 col-xl-5">
                                <label class="form-label" for="order-from">Order date</label>
                                <div class="order-date-filter-row">
                                    <div class="order-date-range">
                                        <input id="order-from" type="date" name="from" value="{{ request('from') }}" class="form-control" aria-label="Start date">
                                        <span aria-hidden="true">—</span>
                                        <input id="order-to" type="date" name="to" value="{{ request('to') }}" class="form-control" aria-label="End date">
                                    </div>
                                    <div class="order-date-actions">
                                        <button type="submit" class="btn btn-primary btn-sm"><i class="bx bx-search"></i> Filter</button>
                                        <a href="{{ route('superadmin.orders.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                                    </div>
                                </div>
                            </div>
                            @if($isSuperadmin)
                                <div class="col-12 col-md-6 col-xl-2">
                                    <label class="form-label" for="order-staff">Staff</label>
                                    <select id="order-staff" name="staff" class="form-select">
                                        <option value="">All staff</option>
                                        @foreach($staff as $member)
                                            <option value="{{ $member->id }}" @selected((string) request('staff') === (string) $member->id)>{{ $member->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-md-6 col-xl-1">
                                    <label class="form-label" for="order-activity">Activity</label>
                                    <select id="order-activity" name="activity" class="form-select">
                                        <option value="">All</option>
                                        <option value="confirmed" @selected($activity === 'confirmed')>Confirmed</option>
                                        <option value="completed" @selected($activity === 'completed')>Completed</option>
                                    </select>
                                </div>
                            @endif
                            @if($isSuperadmin)
                                <div class="col-12 d-flex flex-wrap gap-2">
                                    <button type="button" class="btn btn-outline-primary" id="toggleStaffActivity" aria-expanded="false" aria-controls="staffActivityPanel"><i class="bx bx-bar-chart-alt-2"></i> Staff activity</button>
                                </div>
                            @endif
                        </form>
                    </section>

                    @if($isSuperadmin)
                        <section class="order-staff-summary mb-4" id="staffActivityPanel" hidden>
                            <div class="order-panel-title">Staff order activity</div>
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead><tr><th>Staff</th><th>Confirmed</th><th>Completed</th><th></th></tr></thead>
                                    <tbody>
                                    @forelse($staff as $member)
                                        @php
                                            $activityCounts = $staffActivityCounts->get($member->id);
                                        @endphp
                                        <tr>
                                            <td>{{ $member->name }}</td>
                                            <td>{{ $activityCounts->confirmed_orders ?? 0 }}</td>
                                            <td>{{ $activityCounts->completed_orders ?? 0 }}</td>
                                            <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('superadmin.orders.index', array_merge(request()->except('page'), ['staff' => $member->id])) }}">View</a></td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="text-muted">No staff order activity recorded yet.</td></tr>
                                    @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    @endif

                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2"><h5 class="mb-0">Order list</h5><span class="text-muted small">{{ $orders->total() }} orders</span></div>

                    <div class="table-responsive superadmin-orders-table-wrap">
                        <table class="table table-striped table-bordered mb-0 superadmin-orders-table">
                            <thead class="table-light">
                            <tr>
                                <th>Order reference</th>
                                <th>Ordered at</th>
                                <th>Customer</th>
                                <th>Address</th>
                                <th>City</th>
                                <th>Product</th>
                                <th>Staff activity</th>
                                <th>Total</th>
                                <th>Payment</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse ($orders as $order)
                                <tr>
                                    @php
                                        $confirmedNote = $order->orderNotes->filter(fn($note) => str_contains($note->note, ' to processing'))->sortByDesc('id')->first();
                                        $completedNote = $order->orderNotes->filter(fn($note) => str_contains($note->note, ' to completed'))->sortByDesc('id')->first();
                                        $address = $order->shippingAddress;
                                    @endphp
                                    <td><h6 class="mb-0 font-14">{{ $order->order_number ?? '#' . $order->id }}</h6><span class="badge bg-light text-dark">{{ ucfirst($order->source ?? 'website') }}</span></td>
                                    <td class="text-nowrap">{{ $order->created_at->format('d/m/Y') }}<small class="d-block text-muted">{{ $order->created_at->format('h:i A') }}</small></td>
                                    <td>
                                        {{ $order->name ?? '—' }}
                                        <div class="text-muted small">{{ $order->phone ?? $order->email }}</div>
                                    </td>
                                    <td class="order-address">{{ trim(($address?->address_line1 ?? $order->billing_address_line1 ?? '') . ' ' . ($address?->address_line2 ?? $order->billing_address_line2 ?? '')) ?: '—' }}</td>
                                    <td>{{ $address?->city ?? $order->billing_city ?? '—' }}</td>
                                    <td class="order-products">
                                        @forelse($order->orderItems->take(2) as $item)
                                            <div>{{ $item->product?->name ?? 'Product unavailable' }} <span class="text-muted">×{{ $item->quantity }}</span></div>
                                        @empty
                                            —
                                        @endforelse
                                        @if($order->order_items_count > 2)<small class="text-muted">+{{ $order->order_items_count - 2 }} more</small>@endif
                                    </td>
                                    <td class="order-staff-cell">
                                        @if($confirmedNote)<div><span class="text-muted">Confirmed:</span> {{ $confirmedNote->createdBy?->name ?? '—' }}</div>@endif
                                        @if($completedNote)<div><span class="text-muted">Completed:</span> {{ $completedNote->createdBy?->name ?? '—' }}</div>@endif
                                        @if(!$confirmedNote && !$completedNote){{ $order->createdBy?->name ?? '—' }}@endif
                                    </td>
                                    <td>Tk. {{ number_format($order->total, 2) }}</td>
                                    <td>@include('superadmin.orders._badge', ['type' => 'payment_statuses', 'value' => $order->payment_status])</td>
                                    <td>@include('superadmin.orders._badge', ['type' => 'statuses', 'value' => $order->status])</td>
                                    <td class="order-actions-cell">
                                        <div class="order-actions">
                                            <a href="{{ route('superadmin.orders.show', $order->id) }}"
                                               class="btn btn-primary btn-sm order-action-button" title="View order">
                                                <i class="bx bx-show"></i> View
                                            </a>

                                            @if ($canViewOrderInvoice)
                                                <a href="{{ route('superadmin.orders.invoice', $order->id) }}"
                                                   target="_blank"
                                                   class="btn btn-outline-secondary btn-sm order-action-button" title="Invoice">
                                                    <i class="bx bx-printer"></i>
                                                </a>
                                            @endif

                                            @if ($canDeleteOrders)
                                                @if (in_array($order->status, config('order.deletable', []), true))
                                                    <button type="submit" form="deleteForm{{ $order->id }}"
                                                            class="btn btn-danger btn-sm order-action-button" title="Delete"
                                                            onclick="return confirm('Delete this order?');">
                                                        <i class="bx bx-trash"></i>
                                                    </button>
                                                @else
                                                    <button type="button" class="btn btn-outline-danger btn-sm order-action-button" disabled
                                                            title="Only cancelled orders can be deleted">
                                                        <i class="bx bx-trash"></i>
                                                    </button>
                                                @endif
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="11" class="text-center py-4">No orders found.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- Single delete forms --}}
                    @foreach ($orders as $order)
                        @if ($canDeleteOrders && in_array($order->status, config('order.deletable', []), true))
                            <form id="deleteForm{{ $order->id }}"
                                  action="{{ route('superadmin.orders.destroy', $order->id) }}"
                                  method="POST" class="d-none">
                                @csrf
                                @method('DELETE')
                            </form>
                        @endif
                    @endforeach

                    <div class="mt-3">
                        {{ $orders->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .superadmin-orders-table-wrap { -webkit-overflow-scrolling: touch; }
        .order-filter-panel,
        .order-staff-summary { border: 1px solid #e5e7eb; border-radius: 10px; padding: 16px; background: #fff; }
        .order-panel-title { font-weight: 700; margin-bottom: 14px; }
        .order-filter-panel .form-label { font-size: 13px; font-weight: 600; margin-bottom: 5px; }
        .order-date-filter-row { display:flex; align-items:center; gap:10px; min-width:0; }
        .order-date-range { display:flex; align-items:center; gap:6px; flex:1 1 auto; min-width:0; }
        .order-date-range .form-control { min-width:0; padding-left:8px; padding-right:8px; }
        .order-date-range input[type="date"] { flex:1 1 0; width:0; }
        .order-date-actions { display:flex; align-items:center; gap:6px; flex:0 0 auto; }
        .order-date-actions .btn { white-space:nowrap; }
        .order-staff-summary .table { min-width: 420px; }
        .superadmin-orders-table { min-width: 1500px; }
        .superadmin-orders-table th,
        .superadmin-orders-table td { vertical-align: middle; }

        /* Column gulo nowrap, jate kete na jay */
        .superadmin-orders-table td:nth-child(1),
        .superadmin-orders-table td:nth-child(2),
        .superadmin-orders-table td:nth-child(5),
        .superadmin-orders-table td:nth-child(8),
        .superadmin-orders-table td:nth-child(9),
        .superadmin-orders-table td:nth-child(10) { white-space: nowrap; }

        .superadmin-orders-table td.order-address { min-width: 200px; max-width: 260px; white-space: normal; }
        .superadmin-orders-table td.order-products { min-width: 220px; max-width: 300px; white-space: normal; }
        .superadmin-orders-table td.order-staff-cell { min-width: 155px; white-space: normal; }

        /* Action column: sticky, fixed width */
        .superadmin-orders-table th:last-child,
        .superadmin-orders-table td.order-actions-cell {
            position: sticky;
            right: 0;
            z-index: 2;
            background: #fff;
            box-shadow: -4px 0 6px -4px rgba(0,0,0,.15);
            width: 150px;
            min-width: 150px;
            max-width: 150px;
            white-space: nowrap;
            padding-left: 8px;
            padding-right: 8px;
        }
        .superadmin-orders-table th:last-child { background: #f8f9fa; z-index: 3; }

        html.dark-theme .order-filter-panel,
        html.dark-theme .order-staff-summary { background: #16181f; border-color: rgb(255 255 255 / 14%); color: #e4e5e6; }
        html.dark-theme .order-panel-title,
        html.dark-theme .order-filter-panel .form-label { color: #e4e5e6!important; }
        html.dark-theme .superadmin-orders-table td.order-actions-cell { background: #1c1f27; color: #e4e5e6; }
        html.dark-theme .superadmin-orders-table th:last-child { background: #262a34; color: #fff; }

        .superadmin-orders-table .order-actions {
            display: flex;
            align-items: center;
            gap: 4px;
            flex-wrap: nowrap;
        }

        /* Theme-er override bad diye fixed size button */
        .superadmin-orders-table .order-actions .order-action-button {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            flex: 0 0 auto !important;
            gap: 4px !important;
            height: 32px !important;
            min-height: 32px !important;
            max-height: 32px !important;
            padding: 0 8px !important;
            margin: 0 !important;
            font-size: 13px !important;
            line-height: 1 !important;
            border-radius: 6px !important;
            position: static !important;
            float: none !important;
            transform: none !important;
            white-space: nowrap !important;
        }
        .superadmin-orders-table .order-actions a.order-action-button:first-child {
            min-width: 66px !important;
            width: auto !important;
        }
        .superadmin-orders-table .order-actions .order-action-button:not(:first-child) {
            width: 32px !important;
            min-width: 32px !important;
            max-width: 32px !important;
            padding: 0 !important;
        }
        .superadmin-orders-table .order-actions .order-action-button i {
            margin: 0 !important;
            font-size: 16px !important;
            line-height: 1 !important;
        }
        @media (max-width: 767.98px) {
            .order-filter-panel, .order-staff-summary { padding: 12px; }
            .superadmin-orders-table th:last-child,
            .superadmin-orders-table td.order-actions-cell { width: 130px; min-width: 130px; max-width: 130px; }
        }
        @media (max-width: 575.98px) {
            .order-date-filter-row { flex-wrap:wrap; }
            .order-date-range { flex:1 1 100%; }
            .order-date-actions { justify-content:flex-start; }
        }
    </style>
    @if($isSuperadmin)
        <script>
            (() => {
                const button = document.getElementById('toggleStaffActivity');
                const panel = document.getElementById('staffActivityPanel');
                if (!button || !panel) return;
                button.addEventListener('click', () => {
                    const show = panel.hidden;
                    panel.hidden = !show;
                    button.setAttribute('aria-expanded', String(show));
                    button.innerHTML = show
                        ? '<i class="bx bx-bar-chart-alt-2"></i> Hide staff activity'
                        : '<i class="bx bx-bar-chart-alt-2"></i> Staff activity';
                });
            })();
        </script>
    @endif
@endsection

<!--@push('scripts')-->
<!--    <script>-->
<!--        (function () {-->
<!--            const form     = document.getElementById('bulkForm');-->
<!--            const checkAll = document.getElementById('checkAll');-->
<!--            const counter  = document.getElementById('selectedCount');-->
<!--            const courier  = document.getElementById('bulkCourier');-->
<!--            if (!form || !checkAll || !counter) return;-->
<!--            const rows     = () => document.querySelectorAll('.row-check');-->
<!--            const checked  = () => document.querySelectorAll('.row-check:checked');-->

<!--            function refresh() {-->
<!--                counter.textContent = checked().length;-->
<!--                checkAll.checked = rows().length > 0 && checked().length === rows().length;-->
<!--            }-->

<!--            checkAll.addEventListener('change', function () {-->
<!--                rows().forEach(b => b.checked = checkAll.checked);-->
<!--                refresh();-->
<!--            });-->
<!--            rows().forEach(b => b.addEventListener('change', refresh));-->
<!--            refresh();-->

<!--            form.addEventListener('submit', function (e) {-->
<!--                const btn = e.submitter;-->
<!--                const n   = checked().length;-->

<!--                if (n === 0) {-->
<!--                    e.preventDefault();-->
<!--                    alert('Select at least one order.');-->
<!--                    return;-->
<!--                }-->

<!--                if (btn && btn.id === 'btnCourier') {-->
<!--                    if (!courier.value) {-->
<!--                        e.preventDefault();-->
<!--                        alert('Select a courier first.');-->
<!--                        return;-->
<!--                    }-->
<!--                    if (n > 20) {-->
<!--                        e.preventDefault();-->
<!--                        alert('Select up to 20 orders at a time.');-->
<!--                        return;-->
<!--                    }-->
<!--                    if (!confirm('Send ' + n + ' order(s) to ' + courier.selectedOptions[0].text + '?')) {-->
<!--                        e.preventDefault();-->
<!--                        return;-->
<!--                    }-->
<!--                } else if (btn && btn.id === 'btnDelete') {-->
<!--                    if (!confirm('Delete ' + n + ' order(s)? Only cancelled orders will be deleted.')) {-->
<!--                        e.preventDefault();-->
<!--                        return;-->
<!--                    }-->
<!--                } else if (btn && btn.classList.contains('bulk-status')) {-->
<!--                    if (!confirm('Change status of ' + n + ' order(s) to ' + btn.textContent.trim() + '?')) {-->
<!--                        e.preventDefault();-->
<!--                        return;-->
<!--                    }-->
<!--                }-->

<!--                if (btn) {-->
                    // disabled button er name/value jeno haray na jay
<!--                    const hidden = document.createElement('input');-->
<!--                    hidden.type = 'hidden';-->
<!--                    hidden.name = btn.name || '_';-->
<!--                    hidden.value = btn.value || '';-->
<!--                    form.appendChild(hidden);-->

<!--                    btn.disabled = true;-->
<!--                    btn.innerHTML = 'Please wait...';-->
<!--                }-->
<!--            });-->
<!--        })();-->
<!--    </script>-->
<!--@endpush-->
