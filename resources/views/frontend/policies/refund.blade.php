@extends('layouts.frontend.app')

@section('title', 'Refund Policy')

@section('content')
    <!-- Hero -->
    <section class="sp-hero">
        <div class="container">
            <div class="sp-crumb">
                <a href="{{ route('homes') }}">Home</a><span>/</span><span>Refund Policy</span>
            </div>
            <span class="sp-badge">Buydor BD</span>
            <h1>Refund Policy</h1>
        </div>
    </section>

    <!-- Body -->
    <section class="container py-5 my-lg-3">
        <div class="row g-4 g-lg-5">
            <div class="col-lg-3">
                @include('frontend.policies._sidebar')
            </div>

            <div class="col-lg-9">
                {{-- Refund Policy --}}
                <h3 class="sp-section-title">Refund Policy</h3>
                <div class="sp-panel mb-5">
                    <ul class="sp-checks ok">
                        <li>Approved refunds will be processed within 7–10 working days after the returned product has been received, inspected, and approved by Buydor BD.</li>
                        <li>Refunds will generally be issued through the original payment method or another mutually agreed payment method.</li>
                        <li>Shipping and delivery charges are non-refundable unless the return is caused by an incorrect, defective, or damaged product attributable to Buydor BD.</li>
                        <li>The actual time for the refunded amount to appear in your account may vary depending on your bank, payment provider, or financial institution.</li>
                    </ul>
                </div>

                {{-- 9. Non-Refundable Items & Exceptions --}}
                <h3 class="sp-section-title">9. Non-Refundable Items &amp; Exceptions</h3>
                <p class="sp-section-sub">The following products and situations are generally not eligible for returns or refunds:</p>
                <div class="sp-panel mb-5">
                    <ul class="sp-checks no">
                        <li>Consumables and personal care products.</li>
                        <li>Clearance sale items and selected special-offer products, unless defective or incorrectly supplied.</li>
                        <li>Products showing signs of use, physical damage, wear, or unauthorized alteration after delivery.</li>
                        <li>Products returned without original packaging, accessories, manuals, or applicable warranty documentation.</li>
                        <li>Products that do not meet the return eligibility conditions outlined in this policy.</li>
                    </ul>
                </div>

                {{-- Important --}}
                <div class="sp-note mb-5">
                    <i class="ion-information-circled"></i>
                    <div>
                        <p class="mb-0"><b>Important:</b> All refund requests are subject to product inspection, return eligibility, and approval by Buydor BD.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @include('frontend.partials.static-area')
@endsection
