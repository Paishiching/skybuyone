@extends('layouts.frontend.app')

@section('title', 'Privacy Policy')

@section('content')
    <!-- Hero -->
    <section class="sp-hero">
        <div class="container">
            <div class="sp-crumb">
                <a href="{{ route('homes') }}">Home</a><span>/</span><span>Privacy Policy</span>
            </div>
            <span class="sp-badge">Buydor BD</span>
            <h1>Privacy Policy</h1>
            <p>At Buydor BD (<a href="https://buydorbd.com/" target="_blank" rel="noopener" style="color:inherit;">https://buydorbd.com/</a>), we value your privacy and are committed to protecting your personal information. This Privacy Policy explains how we collect, use, store, and share your information when you visit our website, place an order, or interact with our services.</p>
        </div>
    </section>

    <!-- Body -->
    <section class="container py-5 my-lg-3">
        <div class="row g-4 g-lg-5">
            <div class="col-lg-3">
                @include('frontend.policies._sidebar')
            </div>

            <div class="col-lg-9">
                <div class="sp-note mb-5">
                    <i class="ion-information-circled"></i>
                    <div>
                        <p class="mb-0">By using our website, you agree to the practices described in this Privacy Policy.</p>
                    </div>
                </div>

                {{-- 1. Collection of Personal Information --}}
                <h3 class="sp-section-title">1. Collection of Personal Information</h3>
                <p class="sp-section-sub">When you visit our website, create an account, or place an order, we may collect the following information:</p>
                <div class="sp-panel mb-4">
                    <ul class="sp-checks ok">
                        <li><b>Personal Information:</b> Your full name, phone number, email address, and other contact details.</li>
                        <li><b>Delivery Information:</b> Your billing address, delivery address, and location details required for product delivery.</li>
                        <li><b>Order Information:</b> Purchased products, order history, order ID, and transaction details.</li>
                        <li><b>Payment Information:</b> Payment method and transaction-related information necessary to process your payments.</li>
                        <li><b>Technical Information:</b> IP address, browser type, device information, cookies, and website usage data.</li>
                    </ul>
                </div>
                <p class="mb-5">We collect only the information reasonably necessary to provide our services and improve your shopping experience.</p>

                {{-- 2. How We Use Your Personal Information --}}
                <h3 class="sp-section-title">2. How We Use Your Personal Information</h3>
                <p class="sp-section-sub">We may use your personal information for the following purposes:</p>
                <div class="sp-panel mb-5">
                    <ul class="sp-checks ok">
                        <li>To process, confirm, and deliver your orders.</li>
                        <li>To communicate with you regarding order confirmation, delivery updates, cancellations, returns, and refunds.</li>
                        <li>To provide customer support and after-sales assistance.</li>
                        <li>To process payments and verify transactions.</li>
                        <li>To send promotional offers, special discounts, and marketing updates, where permitted.</li>
                        <li>To improve our website, products, services, and overall customer experience.</li>
                        <li>To prevent fraudulent activities and maintain website security.</li>
                        <li>To comply with applicable laws and regulatory requirements.</li>
                    </ul>
                </div>

                {{-- 3. Disclosure of Personal Information --}}
                <h3 class="sp-section-title">3. Disclosure of Personal Information</h3>
                <p>Buydor BD respects your privacy and does not sell or rent your personal information to third parties for their independent marketing purposes without your consent.</p>
                <p class="sp-section-sub">However, we may share necessary information with trusted third parties when required to operate our business, including:</p>
                <div class="sp-panel mb-4">
                    <ul class="sp-checks ok">
                        <li><b>Delivery &amp; Logistics Partners:</b> To deliver your purchased products to the correct address.</li>
                        <li><b>Payment Service Providers:</b> To process and verify online transactions.</li>
                        <li><b>Technology &amp; Website Service Providers:</b> To maintain website functionality, security, and performance.</li>
                        <li><b>Customer Support Partners:</b> To assist with customer inquiries and service requests.</li>
                        <li><b>Legal &amp; Regulatory Authorities:</b> When disclosure is required by applicable laws or lawful requests.</li>
                    </ul>
                </div>
                <p class="mb-5">We share only the information reasonably necessary for these purposes.</p>

                {{-- 4. Security of Personal Information --}}
                <h3 class="sp-section-title">4. Security of Personal Information</h3>
                <p>Protecting your personal information is important to us. Buydor BD takes reasonable technical and organizational measures to safeguard your information against unauthorized access, misuse, alteration, disclosure, or loss.</p>
                <p>These measures may include secure data handling practices, access restrictions, encryption, and other appropriate security technologies.</p>
                <p class="mb-5">However, no online platform or electronic transmission method can guarantee absolute security.</p>

                {{-- 5. Access and Correction of Personal Information --}}
                <h3 class="sp-section-title">5. Access and Correction of Personal Information</h3>
                <p>You have the right to request access to, update, or correct your personal information held by Buydor BD.</p>
                <p>If you have an account on our website, you may update certain information through your account settings.</p>
                <p class="mb-5">For assistance with correcting or updating your information, please contact our customer support team.</p>

                {{-- 6. Cookies and Other Tracking Technologies --}}
                <h3 class="sp-section-title">6. Cookies and Other Tracking Technologies</h3>
                <p class="sp-section-sub">Buydor BD may use cookies and similar tracking technologies to improve your browsing experience and understand how visitors interact with our website.</p>
                <div class="sp-panel mb-4">
                    <ul class="sp-checks ok">
                        <li>Remember your preferences and shopping activities.</li>
                        <li>Maintain your shopping cart and session information.</li>
                        <li>Understand website traffic and visitor behavior.</li>
                        <li>Improve website performance and functionality.</li>
                        <li>Provide more relevant content and promotional offers.</li>
                    </ul>
                </div>
                <p class="mb-5">You can manage or disable cookies through your browser settings. However, disabling certain cookies may affect some website features and functionality.</p>

                {{-- 7. Data Retention --}}
                <h3 class="sp-section-title">7. Data Retention</h3>
                <p>We retain your personal information only for as long as necessary to fulfill the purposes described in this Privacy Policy, including order processing, customer support, warranty assistance, record keeping, and legal compliance.</p>
                <p class="mb-5">When your information is no longer required, we will take reasonable steps to securely delete or anonymize it, subject to applicable legal requirements.</p>

                {{-- 8. Third-Party Websites --}}
                <h3 class="sp-section-title">8. Third-Party Websites</h3>
                <p>Our website may contain links to third-party websites, payment gateways, or external services.</p>
                <p class="mb-5">Please note that Buydor BD is not responsible for the privacy practices, content, or security of external websites. We encourage you to review their respective privacy policies before sharing your personal information.</p>

                {{-- 9. Marketing Communications --}}
                <h3 class="sp-section-title">9. Marketing Communications</h3>
                <p>We may occasionally send you information about new products, special offers, promotions, and other updates from Buydor BD.</p>
                <p>You may opt out of receiving promotional communications at any time by following the unsubscribe instructions, where available, or by contacting our customer support team.</p>
                <p class="mb-5">Please note that you may still receive essential service-related communications regarding your orders and transactions.</p>

                {{-- 10. Changes to This Privacy Policy --}}
                <h3 class="sp-section-title">10. Changes to This Privacy Policy</h3>
                <p>Buydor BD reserves the right to update or modify this Privacy Policy from time to time to reflect changes in our business practices, website functionality, or applicable laws and regulations.</p>
                <p class="mb-5">Any updates will be published on this page with the revised effective date. We encourage customers to review this page periodically to stay informed about how their personal information is protected.</p>

                {{-- 11. Contact Us --}}
                <h3 class="sp-section-title">11. Contact Us</h3>
                <p class="mb-4">If you have any questions, concerns, or requests regarding this Privacy Policy or the handling of your personal information, please contact our customer support team through our official communication channels.</p>

                <div class="sp-note mb-5">
                    <i class="ion-android-star"></i>
                    <div>
                        <p class="mb-0"><b>Buydor BD – Your Trusted Destination for Electronics &amp; Home Appliances.</b></p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @include('frontend.partials.static-area')
@endsection
