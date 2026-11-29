@extends('layouts.frontend.app')

@section('title', 'Delivery Terms & Conditions')

@section('content')
    <style>
        .delivery-policy{color:#2a3582;line-height:1.75}
        .delivery-policy h1{font-size:26px;font-weight:800;margin:0 0 4px;color:#2a3582}
        .delivery-policy h2{font-size:22px;font-weight:800;margin-bottom:10px;color:#2a3582}
        .delivery-policy h3{font-size:20px;font-weight:800;margin:26px 0 10px;color:#2a3582}
        .delivery-policy h5{font-size:16px;font-weight:700;margin:18px 0 6px;color:#2a3582}
        .delivery-policy p{margin:0 0 12px;opacity:.82}
        .delivery-policy ul{margin:8px 0 12px;padding-left:22px}
        .delivery-policy li{margin-bottom:6px;opacity:.85}
        .delivery-policy hr{border:0;border-top:1px solid rgba(42,53,130,.15);margin:28px 0}
        .delivery-policy .sp-signoff strong{display:block;font-size:17px;color:#2a3582}
        .delivery-policy .sp-note-text{font-style:italic;opacity:.7}
        @media(max-width:767px){.delivery-policy h1{font-size:22px}.delivery-policy h2{font-size:19px}.delivery-policy h3{font-size:18px}}
    </style>

    <!-- Hero -->
    <section class="sp-hero">
        <div class="container">
            <div class="sp-crumb">
                <a href="{{ route('homes') }}">Home</a><span>/</span><span>Delivery Terms &amp; Conditions</span>
            </div>
            <span class="sp-badge">Buydor BD Delivery Policy</span>
            <h1>Delivery Terms &amp; Conditions</h1>
            <p>At Buydor BD, we are committed to ensuring a smooth, reliable, and secure delivery experience for every customer.</p>
        </div>
    </section>

    <!-- Body -->
    <section class="container py-5 my-lg-3">
        <div class="row g-4 g-lg-5">
            <div class="col-lg-3">
                @include('frontend.policies._sidebar')
            </div>

            <div class="col-lg-9">
                <article class="delivery-policy">
                    <div class="sp-panel mb-4">
                        <h1>Delivery Terms &amp; Conditions</h1>
                        <h2>Buydor BD – Delivery Policy</h2>
                        <p>At Buydor BD, we are committed to ensuring a smooth, reliable, and secure delivery experience for every customer. Please review our delivery terms and conditions before placing an order.</p>

                        <h3>A. Delivery Time</h3>
                        <h5>A.1. Inside Khulna</h5>
                        <p>The estimated delivery time is 24–48 hours from order confirmation, subject to product availability and operational conditions.</p>

                        <h5>A.2. Outside Khulna</h5>
                        <p>The estimated delivery time is 5–7 working days, depending on the courier service, delivery location, distance, and transportation conditions.</p>

                        <h5>A.3. Booking Invoice Orders</h5>
                        <p>For orders placed through a booking invoice, the delivery timeline will be calculated from the booking date. Delivery will be arranged based on product availability, confirmed booking details, and operational capacity.</p>

                        <h3>B. Delivery Methods</h3>
                        <h5>B.1. Inside Khulna</h5>
                        <p>All deliveries within Khulna are managed by our dedicated in-house delivery team to ensure safe handling and secure transportation of products.</p>

                        <h5>B.2. Outside Khulna</h5>
                        <p>Deliveries outside Khulna are handled through trusted third-party courier services, depending on the destination and service availability.</p>

                        <h3>C. Delivery Hours</h3>
                        <p>Buydor BD generally operates its delivery service between 10:00 AM and 8:00 PM. Actual delivery times may vary depending on daily schedules, delivery routes, workload, and operational circumstances.</p>
                    </div>

                    <div class="sp-panel mb-4 sp-panel-warn">
                        <h3>D. Factors Affecting Delivery Time</h3>
                        <p>Delivery timelines may be affected by unforeseen circumstances and operational limitations, including but not limited to the following:</p>

                        <h5>D.1. Inside Khulna – In-house Delivery</h5>
                        <p>Delivery may be delayed due to:</p>
                        <ul>
                            <li>Product unavailability or stock-related issues.</li>
                            <li>Adverse weather conditions, including heavy rain, storms, or flooding.</li>
                            <li>Political unrest, strikes, or movement restrictions.</li>
                            <li>Technical difficulties or operational challenges.</li>
                            <li>Unexpected transportation or logistical issues.</li>
                        </ul>

                        <h5>Ground Floor Delivery &amp; Upstairs Carrying Policy</h5>
                        <p>Our standard delivery service covers delivery up to the ground floor only. Carrying products to upper floors, including stairs or lifts, is not included in the standard delivery service. Any additional arrangements or charges for upstairs delivery must be managed and borne by the customer.</p>
                        <p>Our delivery team may continue deliveries until 8:00 PM to complete scheduled deliveries safely and efficiently.</p>
                        <p>In case of any significant delay, our customer support team will inform the customer accordingly.</p>

                        <h5>D.2. Outside Khulna – Courier Delivery</h5>
                        <p>Delivery may be delayed due to:</p>
                        <ul>
                            <li>Product unavailability or stock-related issues.</li>
                            <li>Adverse weather conditions, including heavy rain, storms, or flooding.</li>
                            <li>Political unrest, strikes, or movement restrictions.</li>
                            <li>Delays caused by third-party courier companies.</li>
                            <li>Technical or operational difficulties.</li>
                            <li>Limited transportation access in remote or rural areas.</li>
                            <li>Difficult geographical conditions, including river crossings and hilly terrain.</li>
                            <li>Poor road infrastructure or damaged transportation routes.</li>
                        </ul>

                        <h5>Courier Delivery &amp; Floor Restrictions</h5>
                        <p>Standard courier home delivery is available up to the ground floor only. Any additional arrangements required for carrying products to upper floors will be the customer's responsibility.</p>

                        <h5>Advance Delivery Charge</h5>
                        <p>For orders delivered outside Dhaka, customers are required to pay the applicable delivery charge in advance before the order is dispatched.</p>
                    </div>

                    <div class="sp-panel mb-4">
                        <h3>E. Customer Communication</h3>
                        <h5>E.1. Pre-delivery Confirmation</h5>
                        <p>Our delivery team or assigned courier representative may contact customers before delivery to confirm their availability, delivery address, and expected delivery time.</p>

                        <h5>E.2. Contact Availability</h5>
                        <p>Customers are requested to keep their registered phone numbers active and reachable during the expected delivery period to ensure smooth coordination.</p>

                        <h3>F. Delivery Address &amp; Contact Information</h3>
                        <h5>F.1. Accurate Information</h5>
                        <p>Customers must provide a complete and accurate delivery address, including relevant landmarks, along with a valid and active contact number when placing an order.</p>

                        <h5>F.2. Incorrect Information or Unavailability</h5>
                        <p>Buydor BD shall not be responsible for delivery delays, failed delivery attempts, or additional delivery arrangements resulting from incorrect addresses, unreachable phone numbers, or customer unavailability.</p>
                        <p>Customers are encouraged to verify their delivery information carefully before confirming an order.</p>
                    </div>

                    <div class="sp-panel mb-4 sp-panel-warn">
                        <h3>G. Express Delivery Terms &amp; Conditions</h3>
                        <p>Buydor BD offers an Express Delivery service for customers who require faster delivery. While our regular delivery service follows the standard estimated delivery timeline, Express Delivery ensures eligible orders are delivered within 4 hours of order confirmation.</p>

                        <h5>G.1. Express Delivery Coverage</h5>
                        <p>Express Delivery is available in the following selected locations:</p>
                        <p><strong>Inside Khulna City:</strong></p>
                        <ul>
                            <li>Khulna City</li>
                        </ul>
                        <p><strong>Outside Khulna City:</strong></p>
                        <ul>
                            <li>Daulatpur</li>
                            <li>Fultola</li>
                        </ul>
                        <p><strong>Outside Khulna District:</strong></p>
                        <ul>
                            <li>Jashore</li>
                            <li>Noapara</li>
                        </ul>
                        <p>Express Delivery is subject to product availability and operational capacity in the respective locations.</p>

                        <h5>G.2. Express Delivery Timeline</h5>
                        <ul>
                            <li><strong>Regular Delivery:</strong> Estimated delivery within 24–48 hours inside Khulna and 5–7 working days outside Khulna.</li>
                            <li><strong>Express Delivery:</strong> Eligible orders will be delivered within 4 hours of confirmed order placement.</li>
                        </ul>
                        <p>The 4-hour delivery period will begin once the order is confirmed and product availability is verified.</p>

                        <h5>G.3. Ground Floor Delivery Policy</h5>
                        <p>Regardless of whether customers choose Regular Delivery or Express Delivery, Buydor BD provides standard delivery services up to the ground floor of the customer's residence only.</p>
                        <ul>
                            <li>Delivery to upper floors, including staircases or lifts, is not included in the standard delivery service.</li>
                            <li>Any additional arrangements or charges for carrying products to upper floors will be the customer's responsibility.</li>
                            <li>This policy applies equally to all delivery locations, including Khulna City, surrounding areas, and locations outside Khulna.</li>
                        </ul>

                        <h5>G.4. Express Delivery Charges</h5>
                        <p>Express Delivery is a premium service and carries an additional delivery charge compared to Regular Delivery.</p>
                        <ul>
                            <li>Applicable Express Delivery charges will be communicated before order confirmation.</li>
                            <li>The additional charge may vary depending on the delivery location, product size, and transportation requirements.</li>
                            <li>Customers must agree to the applicable Express Delivery charge before dispatch.</li>
                        </ul>

                        <h5>G.5. Important Conditions</h5>
                        <ul>
                            <li>Express Delivery is subject to product availability and order confirmation.</li>
                            <li>The 4-hour delivery commitment applies only to eligible locations and confirmed Express Delivery orders.</li>
                            <li>Customers must provide accurate delivery information and remain reachable during the delivery period.</li>
                            <li>Unforeseen circumstances, including severe weather, transportation disruptions, or other operational emergencies, may affect the delivery timeline.</li>
                        </ul>
                        <p>Buydor BD reserves the right to determine Express Delivery eligibility based on product availability, delivery location, and operational capacity.</p>
                    </div>

                    <div class="sp-panel mb-4">
                        <hr>

                        <div class="sp-signoff">
                            <strong>Buydor BD</strong>
                            <p>Your Trusted Destination for Electronics &amp; Home Appliances in Bangladesh.</p>
                            <p class="sp-note-text">Note: All delivery timelines are estimates and may vary depending on product availability, location, transportation conditions, and other unforeseen circumstances.</p>
                        </div>
                    </div>
                </article>
            </div>
        </div>
    </section>
@endsection
