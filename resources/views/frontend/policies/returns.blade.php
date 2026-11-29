@extends('layouts.frontend.app')

@section('title', 'Return & Exchange Policy')

@section('content')
    <!-- Hero -->
    <section class="sp-hero">
        <div class="container">
            <div class="sp-crumb">
                <a href="{{ route('homes') }}">Home</a><span>/</span><span>Return &amp; Exchange Policy</span>
            </div>
            <span class="sp-badge">Buydor BD</span>
            <h1>Return &amp; Exchange Policy</h1>
            <p>At Buydor BD, customer satisfaction is one of our top priorities. We aim to provide a smooth and reliable shopping experience. If you receive a product that does not meet our return eligibility requirements, we are here to assist you through a transparent return and exchange process.</p>
        </div>
    </section>

    <!-- Body -->
    <section class="container py-5 my-lg-3">
        <div class="row g-4 g-lg-5">
            <div class="col-lg-3">
                @include('frontend.policies._sidebar')
            </div>

            <div class="col-lg-9">
                {{-- 1. Return Eligibility --}}
                <h3 class="sp-section-title">1. Return Eligibility</h3>
                <p class="sp-section-sub">You may request a return if the following conditions are met:</p>
                <div class="sp-panel mb-4">
                    <ul class="sp-checks ok">
                        <li>The return request must be submitted within 3 days of receiving the product.</li>
                        <li>The product must be unused, in its original packaging, and include all original accessories, manuals, and warranty cards.</li>
                        <li>A valid purchase receipt or order confirmation from Buydor BD must be provided.</li>
                        <li>The product must not be physically damaged, altered, or installed.</li>
                    </ul>
                </div>

                <p class="sp-section-sub">Products are not eligible for return under the following circumstances:</p>
                <div class="sp-panel mb-5">
                    <ul class="sp-checks no">
                        <li>Change of mind or personal preference.</li>
                        <li>Products purchased under special offers, flash sales, or clearance sales, unless the product is defective or incorrect.</li>
                        <li>Non-returnable items such as hygiene products, consumables, and digital goods.</li>
                        <li>Products showing signs of physical damage, misuse, unauthorized modification, or improper handling after delivery.</li>
                    </ul>
                </div>

                {{-- 2. How to Request a Return --}}
                <h3 class="sp-section-title">2. How to Request a Return</h3>
                <p class="sp-section-sub">To initiate a return request, please contact our customer support team within the eligible return period.</p>
                <div class="sp-panel mb-5">
                    <p class="mb-2"><b>Please provide the following information:</b></p>
                    <ul class="sp-checks ok">
                        <li>Order Number</li>
                        <li>Customer Name</li>
                        <li>Product Name and Model</li>
                        <li>Delivery Date</li>
                        <li>Reason for Return</li>
                        <li>Relevant Photos or Videos (if applicable)</li>
                    </ul>
                    <p class="mt-3 mb-0">Once your request has been reviewed, our support team will provide the necessary instructions for returning the product or arranging a pickup, where applicable.</p>
                </div>

                {{-- 3. Return Process --}}
                <h3 class="sp-section-title">3. Return Process</h3>
                <p class="sp-section-sub">After receiving your return request, the following process will apply:</p>
                <ul class="sp-steps mb-5">
                    <li>
                        <span class="sp-num">1</span>
                        <div class="sp-step-body">Our customer support team will review your request and provide an initial response within 1–3 working days.</div>
                    </li>
                    <li>
                        <span class="sp-num">2</span>
                        <div class="sp-step-body">Once the return is approved for inspection, the product will be checked by our Quality Control Team to verify its condition and eligibility.</div>
                    </li>
                    <li>
                        <span class="sp-num">3</span>
                        <div class="sp-step-body">You will be notified via email or phone regarding the approval or rejection of your return.</div>
                    </li>
                    <li>
                        <span class="sp-num">4</span>
                        <div class="sp-step-body">If approved, you may be eligible for a replacement, exchange, or refund in accordance with our Refund Policy.</div>
                    </li>
                </ul>

                {{-- 4. Return Shipping --}}
                <h3 class="sp-section-title">4. Return Shipping</h3>
                <div class="sp-panel mb-5">
                    <ul class="sp-checks ok">
                        <li>If the return is due to an error on our part, such as receiving an incorrect or defective product, Buydor BD will bear the applicable return shipping costs.</li>
                        <li>If the return is approved for any other eligible reason, the customer will be responsible for the return shipping costs, where applicable.</li>
                        <li>Products must be securely packed in their original packaging to prevent damage during return transportation.</li>
                        <li>Return pickup or transportation arrangements will be communicated by our customer support team.</li>
                    </ul>
                </div>

                {{-- 5. Return Timeline --}}
                <h3 class="sp-section-title">5. Return Timeline</h3>
                <p class="sp-section-sub">Once the returned product is received by Buydor BD:</p>
                <div class="sp-panel mb-4">
                    <ul class="sp-checks ok">
                        <li><b>Inspection &amp; Verification:</b> 2–3 working days.</li>
                        <li><b>Refund or Replacement Processing:</b> 5–7 working days after approval.</li>
                        <li><b>Estimated Total Return Cycle:</b> Usually 7–10 working days, depending on the pickup, inspection, and processing requirements.</li>
                    </ul>
                </div>
                <div class="sp-note mb-5">
                    <i class="ion-information-circled"></i>
                    <div>
                        <h6>Processing times may vary</h6>
                        <p>Please note that actual processing times may vary depending on the product, location, and payment method.</p>
                    </div>
                </div>

                {{-- 6. Important Notes --}}
                <h3 class="sp-section-title">6. Important Notes</h3>
                <div class="sp-panel mb-5">
                    <ul class="sp-checks ok">
                        <li>Return requests submitted after the specified 3-day period may not be accepted, except where applicable under warranty or other relevant policies.</li>
                        <li>Customers are advised to inspect their products upon delivery.</li>
                        <li>Any product-related issue should be reported to Buydor BD as soon as possible.</li>
                        <li>Approval of a return request is subject to product inspection and compliance with this policy.</li>
                        <li>Manufacturer warranty claims are handled separately under our Warranty Policy.</li>
                    </ul>
                </div>

                {{-- 7. Contact Information --}}
                <h3 class="sp-section-title">7. Contact Information</h3>
                <p class="sp-section-sub">For any questions or assistance regarding returns and exchanges, please contact our customer support team through our official communication channels.</p>

                {{-- CTA --}}
                <div class="sp-cta">
                    <h4>Buydor BD – Your Trusted Destination for Electronics &amp; Home Appliances.</h4>
                    <p>Our 24/7 support team is always by your side.</p>
                    <a href="{{ route('policy.support') }}" class="sp-btn">Contact Support</a>
                </div>
            </div>
        </div>
    </section>

    @include('frontend.partials.static-area')
@endsection
