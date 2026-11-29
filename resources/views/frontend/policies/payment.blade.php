@extends('layouts.frontend.app')

@section('title', 'EMI & Payment Policy')

@section('content')
    <style>
        .emi-payment-policy{color:#2a3582;line-height:1.75}
        .emi-payment-policy h1{font-size:26px;font-weight:800;margin:0 0 4px;color:#2a3582}
        .emi-payment-policy h2{font-size:22px;font-weight:800;margin-bottom:6px;color:#2a3582}
        .emi-payment-policy h3{font-size:20px;font-weight:800;margin:26px 0 10px;color:#2a3582}
        .emi-payment-policy h5{font-size:16px;font-weight:700;margin:18px 0 6px;color:#2a3582}
        .emi-payment-policy p{margin:0 0 12px;opacity:.82}
        .emi-payment-policy ul,.emi-payment-policy ol{margin:8px 0 12px;padding-left:22px}
        .emi-payment-policy li{margin-bottom:6px;opacity:.85}
        .emi-payment-policy strong{color:#2a3582}
        .emi-payment-policy .sp-brand{font-weight:700;opacity:.9;margin-bottom:18px}
        .emi-payment-policy .sp-note-text{font-style:italic;opacity:.75}
        @media(max-width:767px){.emi-payment-policy h1{font-size:22px}.emi-payment-policy h2{font-size:19px}.emi-payment-policy h3{font-size:18px}}
    </style>

    <!-- Hero -->
    <section class="sp-hero">
        <div class="container">
            <div class="sp-crumb">
                <a href="{{ route('homes') }}">Home</a><span>/</span><span>EMI &amp; Payment Policy</span>
            </div>
            <span class="sp-badge">Buydor BD</span>
            <h1>EMI &amp; Payment Policy</h1>
            <p>Secure payment options and flexible EMI facilities for a smooth shopping experience.</p>
        </div>
    </section>

    <!-- Body -->
    <section class="container py-5 my-lg-3">
        <div class="row g-4 g-lg-5">
            <div class="col-lg-3">
                @include('frontend.policies._sidebar')
            </div>

            <div class="col-lg-9">
                <article class="emi-payment-policy">
                    <div class="sp-panel mb-4">
                        <h1>EMI &amp; Payment Policy</h1>
                        <h2>Buydor BD</h2>

                        <h3>1. Payment Methods</h3>
                        <p>At Buydor BD, we offer multiple secure and convenient payment options to ensure a smooth and hassle-free shopping experience.</p>
                        <p>Customers can choose from the following payment methods:</p>
                        <ul>
                            <li><strong>Credit / Debit Cards:</strong> Visa, MasterCard, American Express.</li>
                            <li><strong>Mobile Banking:</strong> bKash, Nagad.</li>
                            <li><strong>Internet Banking:</strong> Available through supported banking channels.</li>
                            <li><strong>Cash on Delivery (COD):</strong> Available for selected products and eligible delivery areas.</li>
                            <li><strong>Bank Transfer / Deposit:</strong> Available for advance payments and corporate orders.</li>
                        </ul>
                        <p><strong>Note:</strong> All product prices displayed on our website are exclusive of applicable VAT, TAX, and AIT unless otherwise mentioned.</p>
                    </div>

                    <div class="sp-panel mb-4">
                        <h3>2. EMI (Equated Monthly Instalments) Facility</h3>
                        <p>Buydor BD offers Easy EMI facilities, including 0% interest EMI options, through selected banks and financial partners for eligible products.</p>
                        <p><strong>Participating Banks:</strong></p>
                        <p>City Bank, BRAC Bank, Eastern Bank (EBL), Standard Chartered, United Commercial Bank (UCB), Prime Bank, and other participating banks, subject to availability.</p>

                        <h5>EMI Eligibility &amp; Conditions</h5>
                        <ul>
                            <li><strong>Minimum Purchase Amount:</strong> BDT 5,000 (may vary depending on bank policy).</li>
                            <li><strong>Eligible Cards:</strong> Valid credit cards issued by participating banks.</li>
                            <li><strong>EMI Tenure:</strong> 3, 6, 9, 12, 18, 24, or up to 36 months, depending on bank policy and availability.</li>
                            <li>EMI availability and applicable terms may vary depending on the selected product, bank, and promotional offer.</li>
                        </ul>

                        <h5>EMI Processing Time</h5>
                        <p>Once your order is confirmed, your EMI request will be submitted to the respective bank for processing.</p>
                        <p>The EMI conversion process generally takes approximately 7–10 working days, depending on the bank's processing time.</p>
                        <p><strong>Important:</strong> If your EMI request is rejected by the respective bank, the full transaction amount will remain payable against your credit card.</p>
                    </div>

                    <div class="sp-panel mb-4">
                        <h3>3. Payment Confirmation &amp; Order Processing</h3>
                        <ul>
                            <li>Orders will be processed after successful payment verification.</li>
                            <li>For deliveries outside Dhaka, partial advance payment or full prepayment may be required, depending on the product and delivery location.</li>
                            <li>Customers will receive an order confirmation through SMS, email, or phone once payment is successfully verified.</li>
                            <li>Buydor BD reserves the right to verify payment details before processing an order.</li>
                        </ul>
                    </div>

                    <div class="sp-panel mb-4">
                        <h3>4. Refunds for EMI Transactions</h3>
                        <p>In case of order cancellation, return, or an approved refund:</p>
                        <ul>
                            <li>Refunds will be processed within 7–10 working days after the returned product has been received and inspected, subject to the applicable Return &amp; Refund Policy.</li>
                            <li>For EMI transactions, refund processing and adjustment will depend on the respective bank's EMI and refund policies.</li>
                            <li>Buydor BD will assist customers with EMI-related refund requests; however, the final processing and approval are subject to the concerned bank.</li>
                            <li>Any applicable non-refundable EMI processing charges will remain non-refundable.</li>
                        </ul>
                    </div>

                    <div class="sp-panel mb-4">
                        <h3>5. Security &amp; Data Protection</h3>
                        <p>Buydor BD prioritizes the security and privacy of customer payment information.</p>
                        <ul>
                            <li>All online payment transactions are processed through secure and encrypted payment gateways.</li>
                            <li>We do not store sensitive card details such as CVV or complete card information on our website.</li>
                            <li>Customer financial information is handled securely and is not shared with unauthorized third parties.</li>
                        </ul>
                    </div>

                    <div class="sp-panel mb-4">
                        <h3>6. EMI Payment Through SSL Gateway</h3>
                        <p>For EMI transactions made through the SSL Payment Gateway, the EMI processing charge is non-refundable in case of customer-initiated order cancellation or change of mind.</p>

                        <h5>EMI Documentation &amp; Processing Procedure</h5>
                        <ol>
                            <li>The EMI application form will be provided along with the product or delivered separately by our delivery team.</li>
                            <li>Customers must properly complete and sign the EMI application form.</li>
                            <li>The signed EMI form must be handed over to the Buydor BD delivery representative at the time of product delivery or as instructed by our team.</li>
                            <li>After receiving the signed document, Buydor BD will submit it to the concerned bank to initiate the EMI conversion process.</li>
                            <li>The EMI conversion will be handled directly by the respective bank and generally takes approximately 10 working days.</li>
                            <li>Once the EMI is successfully activated, the instalment amount will be charged according to the customer's credit card billing cycle.</li>
                            <li>The customer's available credit limit will be adjusted according to the outstanding EMI balance and the bank's applicable terms.</li>
                        </ol>
                        <p class="sp-note-text"><strong>Important:</strong> EMI activation, processing time, interest rates, applicable charges, and credit limit adjustments are subject to the respective bank's policies and approval.</p>
                    </div>
                </article>
            </div>
        </div>
    </section>

    @include('frontend.partials.static-area')
@endsection
