@extends(auth()->user()->hasRole('superadmin') ? 'layouts.superadmin.panel' : 'layouts.admin.app')
@section('title', 'New Order')
@section('panel_content')
@php($ordersIndexRoute = auth()->user()->hasRole('superadmin') ? 'superadmin.manual-orders.index' : 'admin.orders.orders.index')
@php($ordersStoreRoute = auth()->user()->hasRole('superadmin') ? 'superadmin.manual-orders.store' : 'admin.orders.orders.store')
@php($couponApplyRoute = auth()->user()->hasRole('superadmin') ? 'superadmin.manual-orders.apply-coupon' : 'admin.orders.orders.apply-coupon')
<style>
    .manual-order{--mo-orange:#f97316;--mo-navy:#263780;--mo-ink:#253047;--mo-muted:#74809a;--mo-border:#e5e9f2;--mo-wash:#f7f8fc;color:var(--mo-ink)}
    .manual-order .card{border:1px solid var(--mo-border);border-radius:16px;box-shadow:0 8px 28px rgba(35,48,90,.06);overflow:hidden}
    .manual-order .card-body{padding:22px}.manual-order .section-title{font-weight:750;color:var(--mo-navy);display:flex;align-items:center;gap:10px}
    .manual-order .section-number{display:inline-grid;place-items:center;width:29px;height:29px;border-radius:9px;background:#fff0e6;color:var(--mo-orange);font-size:13px}
    .manual-order .form-label{font-weight:650;color:#46516d;font-size:.88rem}
    .manual-order .form-control,.manual-order .form-select{min-height:44px;border-color:#dfe3f0;border-radius:10px;box-shadow:none}
    .manual-order .form-control:focus,.manual-order .form-select:focus{border-color:#fd9b5e;box-shadow:0 0 0 .2rem rgba(249,115,22,.12)}
    .manual-order .btn-primary{background:var(--mo-orange);border-color:var(--mo-orange);border-radius:10px;font-weight:650}
    .manual-order .btn-primary:hover{background:#e95d00;border-color:#e95d00}
    .manual-order .btn-outline-secondary{border-radius:10px}
    .manual-order .party-card{background:linear-gradient(135deg,#fff8f2,#f6f7ff);border:1px solid #f0e4dc;border-radius:12px;padding:16px}
    .manual-order .party-number{color:var(--mo-orange);font-weight:750}.manual-order .table thead th{white-space:nowrap;color:var(--mo-navy);font-size:.84rem;border-bottom-color:var(--mo-border)}
    .manual-order .line-input{min-width:86px;max-width:130px}.manual-order .grand-total{font-size:21px;font-weight:800;color:var(--mo-navy)}
    .manual-order .summary-card{position:static}.manual-order .summary-line{display:flex;justify-content:space-between;gap:12px;padding:8px 0;color:#63708a}
    .manual-order .summary-total{border-top:1px solid var(--mo-border);margin-top:6px;padding-top:15px;font-weight:800;color:var(--mo-navy);font-size:1.08rem}
    .manual-order .icon-tile{width:36px;height:36px;border-radius:11px;display:inline-grid;place-items:center;background:#fff0e6;color:var(--mo-orange);font-size:18px}
    .manual-order .muted-hint{color:var(--mo-muted);font-size:.84rem}.manual-order .shipping-same{background:var(--mo-wash);border:1px solid var(--mo-border);border-radius:10px;padding:10px 12px}
    .manual-product-layout{display:grid;grid-template-columns:minmax(0,1.25fr) minmax(0,1fr);gap:12px;align-items:stretch}
    .manual-product-layout>.card,.manual-customer-address-grid>.card{margin:0!important}
    .manual-product-layout .manual-product-card{grid-column:1;grid-row:1}
    .manual-product-layout .manual-items-card{grid-column:2;grid-row:1 / span 2;min-width:0}
    .manual-product-layout .manual-items-card .card-body{height:100%;display:flex;flex-direction:column}
    .manual-product-layout .manual-items-card .table-responsive{flex:1;min-height:180px}
    .manual-product-layout .manual-setup-card{grid-column:1;grid-row:2}
    .manual-customer-address-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
    .manual-customer-address-grid>.card{min-width:0}
    #manualOrderForm .manual-items-card .table-responsive{max-height:480px;overflow:auto}
    #manualOrderForm .manual-items-card #itemsTable{width:100%;min-width:0;table-layout:fixed}
    #manualOrderForm .manual-items-card #itemsTable th,
    #manualOrderForm .manual-items-card #itemsTable td{padding:.5rem .3rem;font-size:.8rem}
    #manualOrderForm .manual-items-card #itemsTable th:nth-child(1){width:30%}
    #manualOrderForm .manual-items-card #itemsTable th:nth-child(2){width:18%}
    #manualOrderForm .manual-items-card #itemsTable th:nth-child(3){width:22%}
    #manualOrderForm .manual-items-card #itemsTable th:nth-child(4){width:20%}
    #manualOrderForm .manual-items-card #itemsTable th:nth-child(5){width:10%}
    #manualOrderForm .manual-items-card #itemsTable td:first-child{white-space:normal;overflow-wrap:anywhere}
    #manualOrderForm .manual-items-card #itemsTable td:nth-child(2),
    #manualOrderForm .manual-items-card #itemsTable td:nth-child(3){padding-left:.15rem;padding-right:.15rem}
    #manualOrderForm .manual-items-card #itemsTable .line-input{font-size:.72rem}
    #manualOrderForm .manual-items-card #itemsTable td:nth-child(2),
    #manualOrderForm .manual-items-card #itemsTable td:nth-child(3),
    #manualOrderForm .manual-items-card #itemsTable td:nth-child(4),
    #manualOrderForm .manual-items-card #itemsTable td:last-child{text-align:center;white-space:nowrap}
    #manualOrderForm .manual-items-card .line-input{padding:.25rem .15rem;text-align:center}
    #manualOrderForm .manual-items-card .remove-item{display:inline-flex!important;align-items:center;justify-content:center;width:32px!important;min-width:32px;height:32px!important;padding:0!important;border:1px solid #ffd3d3!important;border-radius:8px!important;background:#fff1f1!important;color:#dc3545!important}
    #manualOrderForm .manual-items-card .remove-item i{margin:0!important;font-size:16px;line-height:1}
    #manualOrderForm .manual-product-card .quantity-control{display:flex!important;flex-flow:row nowrap!important;align-items:stretch;gap:4px;width:100%;min-width:0}
    #manualOrderForm .manual-product-card .quantity-control>.quantity-step{display:inline-flex;align-items:center;justify-content:center;flex:0 0 40px;width:40px;min-width:40px;height:44px;padding:0;border-radius:9px!important}
    #manualOrderForm .manual-product-card .quantity-control>.form-control{flex:1 1 48px;width:auto;min-width:48px;height:44px;padding:0 .25rem}
    #manualOrderForm .manual-product-card #addItem{width:120px!important;min-width:120px!important;max-width:100%;flex:0 0 120px;padding-left:10px;padding-right:10px}
    .manual-history summary{padding:14px 18px;font-weight:700;cursor:pointer}
    .manual-history[open] summary{border-bottom:1px solid var(--mo-border)}
    #manualOrderForm .manual-items-card .line-input{min-width:0;width:100%;padding:.25rem .3rem}
    #manualOrderForm .manual-items-card .table-responsive{overflow-x:auto}
    html.dark-theme .manual-order{color:#e4e5e6}
    html.dark-theme .manual-order .card{background:#16181f;border-color:rgb(255 255 255 / 16%)}
    html.dark-theme .manual-order .section-title,
    html.dark-theme .manual-order h3{color:#e4e5e6!important}
    html.dark-theme .manual-order .form-label{color:#d5d9e2}
    html.dark-theme .manual-order .muted-hint,
    html.dark-theme .manual-order .text-muted{color:#aeb4c0!important}
    html.dark-theme .manual-order .party-card{background:#1c2029;border-color:#383d49;color:#e4e5e6}
    html.dark-theme .manual-order .party-number{color:#ff9b54}
    html.dark-theme .manual-order .shipping-same{background:#1c2029;border-color:#383d49;color:#e4e5e6}
    html.dark-theme .manual-order .table{--bs-table-color:#e4e5e6;--bs-table-bg:transparent;--bs-table-border-color:rgb(255 255 255 / 14%)}
    html.dark-theme .manual-order .table thead th{color:#e4e5e6;border-bottom-color:rgb(255 255 255 / 20%)}
    html.dark-theme .manual-order .summary-line{color:#bbc1cc}
    html.dark-theme .manual-order .summary-total{color:#f3f4f6;border-color:rgb(255 255 255 / 18%)}
    html.dark-theme .manual-order .icon-tile,
    html.dark-theme .manual-order .section-number{background:#38251a;color:#ff9b54}
    html.dark-theme #manualOrderForm .manual-items-card .remove-item{background:#351f22!important;border-color:#643238!important;color:#ff7780!important}
    @media(max-width:991.98px){.manual-product-layout{grid-template-columns:minmax(0,1fr)}.manual-product-layout .manual-product-card,.manual-product-layout .manual-items-card,.manual-product-layout .manual-setup-card{grid-column:1;grid-row:auto}.manual-customer-address-grid{grid-template-columns:minmax(0,1fr)}}
    @media(max-width:575.98px){.manual-order .card-body{padding:16px}.manual-order .input-group:not(.quantity-control){flex-wrap:wrap}.manual-order .input-group:not(.quantity-control)>.form-control{flex:1 1 100%;width:100%;border-radius:10px!important}.manual-order .input-group:not(.quantity-control)>.btn{margin-top:8px;border-radius:8px!important}#manualOrderForm .manual-product-card .quantity-control>.quantity-step{flex-basis:36px;width:36px;min-width:36px}#manualOrderForm .manual-product-card .quantity-control>.form-control{flex-basis:40px;min-width:40px}}
</style>
<div class="manual-order">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex align-items-center gap-3"><span class="icon-tile" style="width:48px;height:48px;font-size:23px"><i class="bx bx-receipt"></i></span><div><div class="text-uppercase small fw-bold text-muted mb-1">Order management</div><h3 class="mb-1 fw-bold" style="color:var(--mo-navy)">Create new order</h3><p class="text-muted mb-0">Add customer details, choose products and confirm the order summary.</p></div></div>
        <a href="{{ route($ordersIndexRoute) }}" class="btn btn-outline-secondary">Back to orders</a>
    </div>
    @if($errors->any())<div class="alert alert-danger"><strong>Please check the form:</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form method="POST" action="{{ route($ordersStoreRoute) }}" id="manualOrderForm">
        @csrf
        <div class="manual-product-layout mb-3">
        <div class="card mb-3 manual-product-card"><div class="card-body">
            <h5 class="section-title mb-1"><span class="section-number">01</span> Select product</h5>
            <p class="muted-hint mb-3 ms-1">Choose a product, set quantity and confirm the unit price.</p>
            <div class="row g-3 align-items-end">
                <div class="col-12"><label class="form-label" for="productSearch">Search product</label><input class="form-control mb-2" type="search" id="productSearch" placeholder="Search product name or SKU"><select class="form-select" id="productSelect"><option value="">Select product</option>
                    @foreach($products as $product)@php($unitPrice = $product->discount_price > 0 ? $product->discount_price : $product->price)
                        <option value="{{ $product->id }}" data-name="{{ $product->name }}" data-sku="{{ $product->sku }}" data-original-price="{{ $product->price }}" data-price="{{ $unitPrice }}">{{ $product->name }}{{ $product->sku ? ' · '.$product->sku : '' }}</option>
                    @endforeach
                </select></div>
                <div class="col-6 col-lg-3"><label class="form-label" for="originalPrice">Original price (৳)</label><input class="form-control" type="text" id="originalPrice" placeholder="0.00" readonly></div>
                <div class="col-6 col-lg-3"><label class="form-label" for="linePrice">Product price (৳)</label><input class="form-control" type="number" min="0" step="0.01" id="linePrice" placeholder="0.00"></div>
                <div class="col-6 col-lg-3"><label class="form-label" for="lineQuantity">Quantity</label><div class="input-group quantity-control"><button type="button" class="btn btn-outline-secondary quantity-step" data-step="-1" aria-label="Decrease quantity">−</button><input class="form-control text-center" type="number" min="1" step="1" id="lineQuantity" value="1"><button type="button" class="btn btn-outline-secondary quantity-step" data-step="1" aria-label="Increase quantity">+</button></div></div>
                <div class="col-6 col-lg-3 d-flex justify-content-end"><button type="button" class="btn btn-primary text-nowrap" style="min-height:44px" id="addItem" aria-label="Add product" title="Add product"><i class="bx bx-plus-circle"></i> Add</button></div>
            </div>
        </div></div>

        <div class="card mb-3 manual-items-card"><div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-2"><h5 class="section-title mb-0"><span class="section-number">02</span> Product list</h5><span class="badge rounded-pill text-bg-light border" id="itemCount">0 items</span></div><div class="table-responsive"><table class="table align-middle" id="itemsTable">
                <thead><tr><th>Product / model</th><th>Quantity</th><th>Unit price</th><th>Line total</th><th></th></tr></thead>
                <tbody id="itemsBody"><tr id="emptyRow"><td colspan="5" class="text-center text-muted py-4">No products added yet.</td></tr></tbody>
            </table></div>
        </div></div>

        <div class="card mb-3 summary-card manual-setup-card"><div class="card-body">
            <h5 class="section-title mb-3"><span class="section-number">03</span> Price and status</h5>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label" for="orderStatus">Order status <span class="text-danger">*</span></label><select class="form-select" name="status" id="orderStatus" required>@foreach(config('order.initial_statuses', ['pending', 'processing']) as $status)<option value="{{ $status }}" @selected(old('status', 'pending_payment') === $status)>{{ config("order.statuses.$status.label", str($status)->replace('_', ' ')->title()) }}</option>@endforeach</select></div>
                <div class="col-md-6"><label class="form-label" for="orderSource">Order source <span class="text-danger">*</span></label><select class="form-select" name="source" id="orderSource" required><option value="">Select source</option>@foreach(config('order.initial_sources', ['reference', 'website']) as $sourceValue)<option value="{{ $sourceValue }}" @selected(old('source', 'reference') === $sourceValue)>{{ config("order.sources.$sourceValue.label", str($sourceValue)->replace('_', ' ')->title()) }}</option>@endforeach</select></div>
                <div class="col-md-4"><label class="form-label" for="shippingCost">Shipping cost (৳)</label><input class="form-control amount-input" type="number" min="0" step="0.01" name="shipping_cost" id="shippingCost" value="{{ old('shipping_cost', 0) }}"></div>
                <div class="col-md-4"><label class="form-label" for="extraCharge">Extra charge (৳)</label><input class="form-control amount-input" type="number" min="0" step="0.01" name="extra_charge" id="extraCharge" value="{{ old('extra_charge', 0) }}"></div>
                <div class="col-md-4"><label class="form-label" for="discount">Discount (৳)</label><input class="form-control amount-input" type="number" min="0" step="0.01" name="discount" id="discount" value="{{ old('discount', 0) }}"></div>
                <div class="col-12 col-lg-6"><label class="form-label" for="couponCode">Coupon code</label><div class="input-group flex-nowrap"><input class="form-control" type="text" name="coupon_code" id="couponCode" value="{{ old('coupon_code') }}" maxlength="50" placeholder="Enter coupon code" autocomplete="off"><button type="button" class="btn btn-outline-primary text-nowrap" id="applyCoupon">Apply</button><button type="button" class="btn btn-light text-danger d-none" id="removeCoupon" aria-label="Remove coupon"><i class="bx bx-x"></i></button></div><div class="small mt-2" id="couponFeedback" aria-live="polite"></div></div>
                <div class="col-12 col-lg-6"><div class="summary-line"><span>Subtotal</span><strong>৳ <span id="subtotalAmount">0.00</span></strong></div><div class="summary-line"><span>Shipping cost</span><strong>৳ <span id="shippingAmount">0.00</span></strong></div><div class="summary-line"><span>Extra charge</span><strong>৳ <span id="extraChargeAmount">0.00</span></strong></div><div class="summary-line"><span>Discount</span><strong class="text-danger">− ৳ <span id="discountAmount">0.00</span></strong></div><div class="summary-line d-none" id="couponSummaryLine"><span>Coupon (<span id="appliedCouponLabel"></span>)</span><strong class="text-danger">− ৳ <span id="couponDiscountAmount">0.00</span></strong></div><div class="summary-line summary-total"><span>Total payable</span><span>৳ <span id="grandTotal">0.00</span></span></div></div>
                <div class="col-12"><label class="form-label" for="orderNotes">Delivery instruction / order note</label><textarea class="form-control" name="notes" id="orderNotes" rows="2" maxlength="2000" placeholder="Add delivery or customer instructions">{{ old('notes') }}</textarea></div>
            </div>
        </div></div>
        </div>

        <div class="card mb-3 manual-customer-card"><div class="card-body p-4">
            <h5 class="section-title mb-3"><span class="section-number">04</span> Search customer</h5>
            <div class="row g-3 align-items-end"><div class="col-lg-5"><label class="form-label" for="customerSearch">Find customer</label><input class="form-control" id="customerSearch" type="search" placeholder="Search by name, phone or email"></div><div class="col-lg-7"><label class="form-label" for="customerSelect">Customer <span class="text-danger">*</span></label><select class="form-select" name="customer_id" id="customerSelect" required><option value="">Select a customer</option>@foreach($customers as $customer)@php($user = $customer->user)<option value="{{ $customer->id }}" data-name="{{ $user->name }}" data-phone="{{ $user->phone }}" data-email="{{ $user->email }}" data-search="{{ strtolower($customer->id.' '.$user->name.' '.$user->phone.' '.$user->email) }}" @selected(old('customer_id') == $customer->id)>Party #{{ $customer->id }} · {{ $user->name }} · {{ $user->phone ?: $user->email }}</option>@endforeach</select></div></div>
            <div class="party-card mt-3" id="partyCard" hidden><div class="row g-3"><div class="col-sm-3"><div class="small text-muted">Party number</div><div class="party-number" id="partyNumber">—</div></div><div class="col-sm-4"><div class="small text-muted">Name</div><strong id="partyName">—</strong></div><div class="col-sm-5"><div class="small text-muted">Contact</div><span id="partyContact">—</span></div></div></div>
        </div></div>

        <div class="manual-customer-address-grid mb-3">

        <div class="card mb-3 manual-billing-card" id="billingSection"><div class="card-body">
            <h5 class="section-title mb-3"><span class="section-number">05</span> Billing information</h5>
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label" for="orderName">Full name <span class="text-danger">*</span></label><input class="form-control" name="name" id="orderName" value="{{ old('name') }}" maxlength="150" required></div>
                <div class="col-md-4"><label class="form-label" for="orderPhone">Mobile number <span class="text-danger">*</span></label><input class="form-control" name="phone" id="orderPhone" value="{{ old('phone') }}" maxlength="20" required></div>
                <div class="col-md-4"><label class="form-label" for="orderEmail">Email <span class="text-muted fw-normal">(optional)</span></label><input class="form-control" type="email" name="email" id="orderEmail" value="{{ old('email') }}" maxlength="150"></div>
                <div class="col-md-6"><label class="form-label" for="billingDivisionSelect">Division</label><select class="form-select billing-address" id="billingDivisionSelect"><option value="">Select division</option></select><input type="hidden" name="billing_state" id="billingStateHidden" value="{{ old('billing_state') }}"></div>
                <div class="col-md-6"><label class="form-label" for="billingCitySelect">City</label><select class="form-select billing-address" id="billingCitySelect"><option value="">Select city</option></select><input type="hidden" name="billing_city" id="billingCityHidden" value="{{ old('billing_city') }}"></div>
                <div class="col-md-6"><label class="form-label" for="billingPostCode">Post code</label><input class="form-control billing-address" name="billing_postal_code" id="billingPostCode" value="{{ old('billing_postal_code') }}" maxlength="20"></div>
                <div class="col-md-6"><label class="form-label" for="billingAddress1">Address line 1</label><input class="form-control billing-address" name="billing_address_line1" id="billingAddress1" value="{{ old('billing_address_line1') }}" maxlength="255"></div>
                <div class="col-md-6"><label class="form-label" for="billingAddress2">Address line 2</label><input class="form-control billing-address" name="billing_address_line2" id="billingAddress2" value="{{ old('billing_address_line2') }}" maxlength="255"></div>
            </div>
        </div></div>

        <div class="card mb-3 manual-shipping-card"><div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><h5 class="section-title mb-0"><span class="section-number">06</span> Shipping information</h5><label class="shipping-same form-check mb-0"><input class="form-check-input me-2" type="checkbox" id="sameAsBilling">Copy billing information to shipping</label></div>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label" for="shippingName">Recipient name</label><input class="form-control shipping-address" name="shipping[recipient_name]" id="shippingName" value="{{ old('shipping.recipient_name') }}" maxlength="150"></div>
                <div class="col-md-6"><label class="form-label" for="shippingPhone">Mobile number</label><input class="form-control shipping-address" name="shipping[phone]" id="shippingPhone" value="{{ old('shipping.phone') }}" maxlength="20"></div>
                <div class="col-md-6"><label class="form-label" for="shippingDivisionSelect">Division</label><select class="form-select shipping-address" id="shippingDivisionSelect"><option value="">Select division</option></select><input type="hidden" name="shipping[state]" id="shippingStateHidden" value="{{ old('shipping.state') }}"></div>
                <div class="col-md-6"><label class="form-label" for="shippingCitySelect">City</label><select class="form-select shipping-address" id="shippingCitySelect"><option value="">Select city</option></select><input type="hidden" name="shipping[city]" id="shippingCityHidden" value="{{ old('shipping.city') }}"></div>
                <div class="col-md-6"><label class="form-label" for="shippingPostCode">Post code</label><input class="form-control shipping-address" name="shipping[postal_code]" id="shippingPostCode" value="{{ old('shipping.postal_code') }}" maxlength="20"></div>
                <div class="col-md-6"><label class="form-label" for="shippingAddress1">Address line 1</label><input class="form-control shipping-address" name="shipping[address_line1]" id="shippingAddress1" value="{{ old('shipping.address_line1') }}" maxlength="255"></div>
                <div class="col-md-6"><label class="form-label" for="shippingAddress2">Address line 2</label><input class="form-control shipping-address" name="shipping[address_line2]" id="shippingAddress2" value="{{ old('shipping.address_line2') }}" maxlength="255"></div>
            </div>
            <div class="muted-hint mt-3">Leave shipping address blank to use the billing address automatically, or enter a separate shipping address.</div>
        </div></div>
        </div>

        <details class="card mb-3 manual-history"><summary>Order edit history</summary><div class="card-body text-muted">A new order does not have any edit history yet.</div></details>

        <div class="manual-form-actions d-flex flex-wrap justify-content-end gap-2 mb-3"><button type="reset" class="btn btn-outline-secondary px-4">Reset</button><button type="submit" class="btn btn-primary px-4" id="submitOrder" disabled>Submit order</button></div>
    </form>
</div>
<script>
(() => {
    const customerSelect = document.getElementById('customerSelect');
    const customerSearch = document.getElementById('customerSearch');
    const productSearch = document.getElementById('productSearch');
    const productSelect = document.getElementById('productSelect');
    const quantityInput = document.getElementById('lineQuantity');
    const priceInput = document.getElementById('linePrice');
    const originalPriceInput = document.getElementById('originalPrice');
    const shippingCostInput = document.getElementById('shippingCost');
    const extraChargeInput = document.getElementById('extraCharge');
    const discountInput = document.getElementById('discount');
    const couponCodeInput = document.getElementById('couponCode');
    const applyCouponButton = document.getElementById('applyCoupon');
    const removeCouponButton = document.getElementById('removeCoupon');
    const couponFeedback = document.getElementById('couponFeedback');
    const sameAsBilling = document.getElementById('sameAsBilling');
    const orderForm = document.getElementById('manualOrderForm');
    const submitButton = document.getElementById('submitOrder');
    const state=new Map();
    let appliedCouponCode = '';
    let appliedCouponDiscount = 0;
    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[ch]));
    const money = (value) => Number(value || 0).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});

    /* ===== Division -> City dropdown (checkout-er sathe same mapping) ===== */
    const allDistricts = @json(collect($districts)->values());
    const postCodes = @json($postCodes);
    const norm = (s) => String(s || '').toLowerCase().replace(/[^a-z]/g, '');
    const divisionDefs = {
        'Dhaka': [
            ['Dhaka Metro', 'Dhaka Metro|Dhaka City|Dhaka'],
            ['Dhaka Suburb', 'Dhaka Suburb|Dhaka'],
            ['Faridpur'], ['Gazipur'], ['Gopalganj'], ['Kishoreganj'], ['Madaripur'], ['Manikganj'],
            ['Munshiganj', 'Munshiganj|Munsiganj|Munsigonj'], ['Narayanganj'],
            ['Narsingdi', 'Narsingdi|Narshingdi'], ['Rajbari'], ['Shariatpur'], ['Tangail']
        ],
        'Chattogram': [
            ['Chattogram', 'Chattogram|Chittagong'],
            ["Cox's Bazar", 'Coxs Bazar|Cox Bazar|Coxsbazar'],
            ['Cumilla', 'Cumilla|Comilla'], ['Feni'], ['Brahmanbaria'], ['Noakhali'],
            ['Lakshmipur', 'Lakshmipur|Laxmipur'], ['Chandpur'],
            ['Khagrachhari', 'Khagrachhari|Khagrachari'], ['Rangamati'], ['Bandarban']
        ],
        'Rajshahi': [
            ['Rajshahi'], ['Bogura', 'Bogura|Bogra'], ['Pabna'], ['Sirajganj'], ['Natore'], ['Naogaon'],
            ['Chapainawabganj', 'Chapainawabganj|Chapai Nawabganj'], ['Joypurhat']
        ],
        'Khulna': [
            ['Khulna'], ['Jashore', 'Jashore|Jessore'], ['Satkhira'], ['Bagerhat'], ['Kushtia'], ['Chuadanga'],
            ['Meherpur'], ['Magura'], ['Narail'], ['Jhenaidah']
        ],
        'Barishal': [
            ['Barishal', 'Barishal|Barisal'], ['Bhola'], ['Patuakhali'], ['Pirojpur'],
            ['Jhalokati', 'Jhalokati|Jhalakathi'], ['Barguna']
        ],
        'Sylhet': [
            ['Sylhet'], ['Moulvibazar', 'Moulvibazar|Maulvibazar'], ['Habiganj'], ['Sunamganj']
        ],
        'Rangpur': [
            ['Rangpur'], ['Dinajpur'], ['Kurigram'], ['Gaibandha'], ['Nilphamari'], ['Lalmonirhat'],
            ['Thakurgaon'], ['Panchagarh']
        ],
        'Mymensingh': [
            ['Mymensingh'], ['Jamalpur'], ['Netrokona'], ['Sherpur']
        ]
    };
    const divCities = {}, cityIndex = {}, usedDistricts = {};
    Object.keys(divisionDefs).forEach(div => {
        divCities[div] = [];
        divisionDefs[div].forEach(def => {
            const label = def[0];
            const aliases = (def[1] || label).split('|').map(norm);
            const district = allDistricts.find(d => aliases.indexOf(norm(d)) !== -1);
            if (district) {
                divCities[div].push(label);
                cityIndex[label] = district;
                usedDistricts[district] = true;
            }
        });
    });
    function labelOfDistrict(district) {
        let found = '';
        Object.keys(divCities).some(div => divCities[div].some(lb => {
            if (cityIndex[lb] === district) { found = lb; return true; }
            return false;
        }));
        return found;
    }
    function fillCities(citySelect, div, selectedLabel) {
        citySelect.innerHTML = '<option value="">Select city</option>';
        (divCities[div] || []).forEach(lb => {
            const o = document.createElement('option');
            o.value = lb; o.textContent = lb;
            if (selectedLabel && lb === selectedLabel) o.selected = true;
            citySelect.appendChild(o);
        });
    }
    function initLocation(cfg) {
        const divSelect = document.getElementById(cfg.div);
        const citySelect = document.getElementById(cfg.cityId);
        const cityHidden = document.getElementById(cfg.cityHidden);
        const stateHidden = document.getElementById(cfg.stateHidden);
        const postInput = document.getElementById(cfg.postcodeId);
        if (!divSelect || !citySelect || !cityHidden || !stateHidden) return;

        Object.keys(divCities).forEach(div => {
            if (!divCities[div].length) return;
            const o = document.createElement('option');
            o.value = div; o.textContent = div;
            divSelect.appendChild(o);
        });

        let initLabel = labelOfDistrict(cfg.selectedCity);
        if (cfg.selectedState && divCities[cfg.selectedState] && initLabel && divCities[cfg.selectedState].indexOf(initLabel) !== -1) {
            divSelect.value = cfg.selectedState;
        } else if (initLabel) {
            Object.keys(divCities).some(div => {
                if (divCities[div].indexOf(initLabel) !== -1) { divSelect.value = div; return true; }
                return false;
            });
        }
        if (divSelect.value) fillCities(citySelect, divSelect.value, initLabel);
        else if (cfg.selectedCity) {
            const o = document.createElement('option');
            o.value = cfg.selectedCity; o.textContent = cfg.selectedCity; o.selected = true;
            citySelect.appendChild(o);
        }
        cityHidden.value = cfg.selectedCity || '';
        stateHidden.value = divSelect.value || cfg.selectedState || '';
        if (postInput && postCodes[cityHidden.value]) postInput.value = postCodes[cityHidden.value];

        divSelect.addEventListener('change', function () {
            stateHidden.value = this.value;
            cityHidden.value = '';
            fillCities(citySelect, this.value, '');
            document.dispatchEvent(new Event('locationchange'));
        });
        citySelect.addEventListener('change', function () {
            const district = cityIndex[this.value] || this.value || '';
            cityHidden.value = district;
            stateHidden.value = divSelect.value;
            // Post code auto-fill; mapping na thakle existing value rakhe (user type korte parbe)
            if (postInput && postCodes[district]) postInput.value = postCodes[district];
            document.dispatchEvent(new Event('locationchange'));
        });
    }
    initLocation({div:'billingDivisionSelect', cityId:'billingCitySelect', cityHidden:'billingCityHidden', stateHidden:'billingStateHidden', postcodeId:'billingPostCode', selectedCity: @json(old('billing_city')), selectedState: @json(old('billing_state'))});
    initLocation({div:'shippingDivisionSelect', cityId:'shippingCitySelect', cityHidden:'shippingCityHidden', stateHidden:'shippingStateHidden', postcodeId:'shippingPostCode', selectedCity: @json(old('shipping.city')), selectedState: @json(old('shipping.state'))});
    document.addEventListener('locationchange', syncShipping);

    function syncShipping() {
        const same = sameAsBilling.checked;

        // City dropdown copy korar age shipping-er city options gulo populate korte hobe.
        // Na korle value set kora hoy na (option thake na), kintu hidden city chole jay —
        // tai dropdown faka dekhai.
        if (same) {
            const bDiv  = document.getElementById('billingDivisionSelect');
            const sDiv  = document.getElementById('shippingDivisionSelect');
            const bCity = document.getElementById('billingCitySelect');
            const sCity = document.getElementById('shippingCitySelect');
            if (bDiv && sDiv && bCity && sCity) {
                const bHidden = document.getElementById('billingCityHidden');
                const label = bCity.value || labelOfDistrict(bHidden ? bHidden.value : '');
                fillCities(sCity, bDiv.value, label);
                if (label) sCity.value = label;
            }
        }

        const pairs = [
            ['orderName', 'shippingName'], ['orderPhone', 'shippingPhone'],
            ['billingAddress1', 'shippingAddress1'], ['billingAddress2', 'shippingAddress2'],
            ['billingDivisionSelect', 'shippingDivisionSelect'], ['billingStateHidden', 'shippingStateHidden'],
            ['billingCitySelect', 'shippingCitySelect'], ['billingCityHidden', 'shippingCityHidden'],
            ['billingPostCode', 'shippingPostCode']
        ];
        pairs.forEach(([sourceId, targetId]) => {
            const source = document.getElementById(sourceId);
            const target = document.getElementById(targetId);
            if (!source || !target) return;
            if (same) target.value = source.value;
            if (target.tagName === 'SELECT') target.disabled = same;
            else target.readOnly = same;
        });
    }

    function chooseCustomer() {
        const option = customerSelect.selectedOptions[0];
        const card = document.getElementById('partyCard');
        if (!option?.value) { card.hidden = true; return; }
        card.hidden = false;
        document.getElementById('partyNumber').textContent = '#' + option.value;
        document.getElementById('partyName').textContent = option.dataset.name || 'Customer';
        document.getElementById('partyContact').textContent = [option.dataset.phone, option.dataset.email].filter(Boolean).join(' · ') || 'No contact details';
        document.getElementById('orderName').value = option.dataset.name || '';
        document.getElementById('orderPhone').value = option.dataset.phone || '';
        document.getElementById('orderEmail').value = option.dataset.email || '';
        syncShipping();
    }

    function showCouponFeedback(message, success = false) {
        couponFeedback.textContent = message;
        couponFeedback.className = 'small mt-2 ' + (success ? 'text-success' : 'text-danger');
    }

    function invalidateAppliedCoupon() {
        if (!appliedCouponCode) return;
        appliedCouponCode = '';
        appliedCouponDiscount = 0;
        couponCodeInput.value = '';
        removeCouponButton.classList.add('d-none');
        showCouponFeedback('Order items changed. Enter and apply the coupon again.');
    }

    function render() {
        const body = document.getElementById('itemsBody');
        const rows = Array.from(state.values());
        body.innerHTML = '';
        if (!rows.length) body.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4"><i class="bx bx-package fs-4 d-block mb-1"></i>No products added yet.</td></tr>';

        rows.forEach((item, index) => {
            const line = item.quantity * item.unitPrice;
            const tr = document.createElement('tr');
            tr.innerHTML = '<td><strong>'+escapeHtml(item.name)+'</strong>'+(item.sku?'<div class="small text-muted">'+escapeHtml(item.sku)+'</div>':'')+'<input type="hidden" name="items['+index+'][product_id]" value="'+item.id+'"></td>'+
                '<td><input class="form-control form-control-sm line-input item-quantity" type="number" min="1" step="1" name="items['+index+'][quantity]" value="'+item.quantity+'" aria-label="Quantity for '+escapeHtml(item.name)+'"></td>'+
                '<td><input class="form-control form-control-sm line-input item-price" type="number" min="0" step="0.01" name="items['+index+'][unit_price]" value="'+item.unitPrice.toFixed(2)+'" aria-label="Unit price for '+escapeHtml(item.name)+'"></td>'+
                '<td class="fw-semibold text-nowrap">৳ '+money(line)+'</td><td><button type="button" class="btn btn-sm btn-light text-danger remove-item" aria-label="Remove '+escapeHtml(item.name)+'"><i class="bx bx-trash"></i></button></td>';
            tr.querySelector('.item-quantity').addEventListener('change', event => { invalidateAppliedCoupon(); item.quantity = Math.max(1, parseInt(event.target.value || '1', 10)); render(); });
            tr.querySelector('.item-price').addEventListener('change', event => { invalidateAppliedCoupon(); item.unitPrice = Math.max(0, parseFloat(event.target.value || '0')); render(); });
            tr.querySelector('.remove-item').addEventListener('click', () => { invalidateAppliedCoupon(); state.delete(item.id); render(); });
            body.appendChild(tr);
        });

        const subtotal = rows.reduce((sum, item) => sum + item.quantity * item.unitPrice, 0);
        const charges = Math.max(0, parseFloat(shippingCostInput.value || '0')) + Math.max(0, parseFloat(extraChargeInput.value || '0'));
        const discount = Math.max(0, parseFloat(discountInput.value || '0'));
        const totalDiscount = discount + appliedCouponDiscount;
        const invalidDiscount = totalDiscount > subtotal + charges;
        discountInput.setCustomValidity(invalidDiscount ? 'Discount cannot be greater than the order amount.' : '');
        document.getElementById('itemCount').textContent = rows.length + (rows.length === 1 ? ' item' : ' items');
        document.getElementById('subtotalAmount').textContent = money(subtotal);
        document.getElementById('shippingAmount').textContent = money(shippingCostInput.value);
        document.getElementById('extraChargeAmount').textContent = money(extraChargeInput.value);
        document.getElementById('discountAmount').textContent = money(discount);
        document.getElementById('couponDiscountAmount').textContent = money(appliedCouponDiscount);
        document.getElementById('appliedCouponLabel').textContent = appliedCouponCode;
        document.getElementById('couponSummaryLine').classList.toggle('d-none', !appliedCouponCode);
        document.getElementById('grandTotal').textContent = money(Math.max(0, subtotal + charges - totalDiscount));
        submitButton.disabled = !rows.length || invalidDiscount;
    }

    async function applyCoupon() {
        const code = couponCodeInput.value.trim();
        const rows = Array.from(state.values());
        if (!code) { showCouponFeedback('Enter a coupon code first.'); couponCodeInput.focus(); return; }
        if (!rows.length) { showCouponFeedback('Add at least one product before applying a coupon.'); return; }

        const payload = new URLSearchParams();
        payload.append('_token', document.querySelector('#manualOrderForm input[name="_token"]').value);
        payload.append('code', code);
        rows.forEach((item, index) => {
            payload.append(`items[${index}][product_id]`, item.id);
            payload.append(`items[${index}][quantity]`, item.quantity);
            payload.append(`items[${index}][unit_price]`, item.unitPrice);
        });

        applyCouponButton.disabled = true;
        applyCouponButton.textContent = 'Checking…';
        try {
            const response = await fetch("{{ route($couponApplyRoute) }}", {
                method: 'POST',
                headers: {'Accept': 'application/json', 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'},
                credentials: 'same-origin',
                body: payload.toString()
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                appliedCouponCode = '';
                appliedCouponDiscount = 0;
                removeCouponButton.classList.add('d-none');
                showCouponFeedback(result.message || 'Could not apply this coupon.');
                render();
                return;
            }
            appliedCouponCode = result.code;
            appliedCouponDiscount = Number(result.discount || 0);
            couponCodeInput.value = result.code;
            removeCouponButton.classList.remove('d-none');
            showCouponFeedback(result.message, true);
            render();
        } catch (error) {
            showCouponFeedback('Could not verify the coupon. Please try again.');
        } finally {
            applyCouponButton.disabled = false;
            applyCouponButton.textContent = 'Apply';
        }
    }

    customerSelect.addEventListener('change', chooseCustomer);
    customerSearch.addEventListener('input', () => {
        const term = customerSearch.value.trim().toLowerCase();
        Array.from(customerSelect.options).forEach((option, index) => { if (index > 0) option.hidden = term !== '' && !option.dataset.search.includes(term); });
        if (customerSelect.selectedOptions[0]?.hidden) { customerSelect.value = ''; chooseCustomer(); }
    });
    productSearch.addEventListener('input', () => {
        const term = productSearch.value.trim().toLowerCase();
        Array.from(productSelect.options).forEach((option, index) => {
            const text = ((option.dataset.name || '') + ' ' + (option.dataset.sku || '')).toLowerCase();
            if (index > 0) option.hidden = term !== '' && !text.includes(term);
        });
        if (productSelect.selectedOptions[0]?.hidden) {
            productSelect.value = '';
            priceInput.value = '';
            originalPriceInput.value = '';
        }
    });
    productSelect.addEventListener('change', () => {
        const option = productSelect.selectedOptions[0];
        priceInput.value = option?.dataset.price || '';
        originalPriceInput.value = option?.dataset.originalPrice || '';
    });
    document.querySelectorAll('.quantity-step').forEach(button => button.addEventListener('click', () => {
        quantityInput.value = Math.max(1, (parseInt(quantityInput.value || '1', 10) || 1) + Number(button.dataset.step));
    }));
    document.querySelectorAll('.amount-input').forEach(input => input.addEventListener('input', render));
    sameAsBilling.addEventListener('change', syncShipping);
    document.querySelectorAll('.billing-address, #orderName, #orderPhone').forEach(input => input.addEventListener('input', syncShipping));
    applyCouponButton.addEventListener('click', applyCoupon);
    orderForm.addEventListener('reset', () => {
        setTimeout(() => {
            state.clear();
            appliedCouponCode = '';
            appliedCouponDiscount = 0;
            couponFeedback.textContent = '';
            couponFeedback.className = 'small mt-2';
            removeCouponButton.classList.add('d-none');
            customerSearch.value = '';
            Array.from(customerSelect.options).forEach(option => { option.hidden = false; });
            productSearch.value = '';
            Array.from(productSelect.options).forEach(option => { option.hidden = false; });
            productSelect.value = '';
            quantityInput.value = '1';
            priceInput.value = '';
            originalPriceInput.value = '';
            sameAsBilling.checked = true;
            if (customerSelect.value) chooseCustomer();
            else document.getElementById('partyCard').hidden = true;
            syncShipping();
            render();
        }, 0);
    });
    orderForm.addEventListener('submit', () => {
        if (!appliedCouponCode) couponCodeInput.value = '';
    });
    couponCodeInput.addEventListener('input', () => {
        if (appliedCouponCode && couponCodeInput.value.trim().toUpperCase() !== appliedCouponCode.toUpperCase()) {
            appliedCouponCode = '';
            appliedCouponDiscount = 0;
            removeCouponButton.classList.add('d-none');
            showCouponFeedback('Apply the edited code to verify it.');
            render();
        }
    });
    couponCodeInput.addEventListener('keydown', event => { if (event.key === 'Enter') { event.preventDefault(); applyCoupon(); } });
    removeCouponButton.addEventListener('click', () => {
        appliedCouponCode = '';
        appliedCouponDiscount = 0;
        couponCodeInput.value = '';
        removeCouponButton.classList.add('d-none');
        showCouponFeedback('Coupon removed.', true);
        render();
    });
    document.getElementById('addItem').addEventListener('click', () => {
        const option = productSelect.selectedOptions[0];
        const quantity = parseInt(quantityInput.value || '0', 10);
        const unitPrice = parseFloat(priceInput.value);
        if (!option?.value) { productSelect.focus(); return; }
        if (quantity < 1 || !Number.isFinite(quantity)) { quantityInput.focus(); return; }
        if (!Number.isFinite(unitPrice) || unitPrice < 0) { priceInput.focus(); return; }
        invalidateAppliedCoupon();
        state.set(option.value, {id: option.value, name: option.dataset.name, sku: option.dataset.sku, quantity, unitPrice});
        productSelect.value = '';
        productSearch.value = '';
        Array.from(productSelect.options).forEach(option => { option.hidden = false; });
        quantityInput.value = '1';
        priceInput.value = '';
        originalPriceInput.value = '';
        render();
    });
    if (customerSelect.value) chooseCustomer();
    syncShipping();
    render();
})();
</script>
@endsection
