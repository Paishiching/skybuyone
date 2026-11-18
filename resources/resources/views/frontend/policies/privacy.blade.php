@extends('layouts.frontend.app')

@section('title', 'Privacy Policy')

@section('content')
    <section class="sp-hero">
        <div class="container">
            <div class="sp-crumb"><a href="{{ route('homes') }}">Home</a><span>/</span><span>Privacy Policy</span></div>
            <span class="sp-badge">Your Information, Handled With Care</span>
            <h1>Privacy Policy</h1>
            <p>How Buydor BD collects, uses, shares and protects information when you use our website and services.</p>
        </div>
    </section>

    <section class="container py-5 my-lg-3">
        <div class="row g-4 g-lg-5">
            <div class="col-lg-3">@include('frontend.policies._sidebar')</div>
            <div class="col-lg-9">
                <p>At Buydor BD, protecting our customers' personal information is an important part of the way we do business. We value your trust and are committed to handling your information responsibly, with appropriate care and transparency.</p>
                <p>This Privacy Policy explains what information we may collect when you visit our website or purchase our products, how that information is used and shared, and the measures we take to help keep it secure. By accessing our website or using our services, you acknowledge the information practices described here.</p>

                <h3 class="sp-section-title">1. Information We Collect</h3>
                <p>To provide a smooth and reliable shopping experience, Buydor BD may collect details when you browse our website, place an order or contact support. Depending on your interaction, this may include:</p>
                <ul>
                    <li>Your full name and contact number.</li>
                    <li>Email address and delivery information.</li>
                    <li>Billing and shipping addresses.</li>
                    <li>Order history and purchase-related details.</li>
                    <li>Other information needed to complete transactions or provide customer assistance.</li>
                </ul>
                <p>We use this information to manage orders, arrange deliveries, provide updates, respond to enquiries, improve our website and services, understand customer preferences, share relevant product announcements and meet applicable legal requirements.</p>

                <h3 class="sp-section-title">2. How We Share Your Information</h3>
                <p>We may share limited information with service providers who help us fulfil orders and deliver services, including payment providers, courier and logistics companies, customer service and technical support providers, and website hosting and maintenance partners. Information may also be disclosed when required by law, a lawful court order or an authorized government request.</p>
                <p>Buydor BD does not sell or rent customers' personal information to third parties for their independent marketing activities without explicit consent.</p>

                <h3 class="sp-section-title">3. Protection of Personal Information</h3>
                <p>Buydor BD takes reasonable technical and administrative precautions to help protect customer data against unauthorized access, misuse, alteration, disclosure or loss. Depending on the services and technologies used, these measures may include access restrictions, firewalls, encryption and other appropriate safeguards. No online platform or electronic transmission can guarantee absolute security.</p>

                <h3 class="sp-section-title">4. Accessing and Updating Your Information</h3>
                <p>We encourage customers to keep their personal information accurate and up to date. Where account management features are available, you may review or update your information through your account. Contact customer support if you need help changing your details or correcting an error.</p>

                <h3 class="sp-section-title">5. Cookies and Tracking Technologies</h3>
                <p>Buydor BD may use cookies and similar technologies to support website functionality, remember preferences, understand how visitors use the website, analyze performance and improve our services. You can manage or disable cookies in your browser settings, though some website features may not work properly if certain cookies are restricted.</p>

                <h3 class="sp-section-title">6. Updates to This Privacy Policy</h3>
                <p>As our business, website features and legal requirements change, Buydor BD may update this Privacy Policy. Updated information will be published on this page. We encourage you to review it periodically to stay informed about how your information is handled.</p>
                <p>Your continued trust matters to us, and we remain committed to transparency in our privacy practices.</p>
            </div>
        </div>
    </section>

    @include('frontend.partials.static-area')
@endsection
