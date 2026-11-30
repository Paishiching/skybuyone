<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class OtpLoginPhoneRequiredTest extends TestCase
{
    public function test_missing_mobile_number_blocks_otp_email(): void
    {
        Notification::fake();

        $response = $this->from('http://localhost/login-verify')->post('http://localhost/login-verify/send', [
            'email' => 'no-phone-' . uniqid() . '@example.test',
        ]);

        $response->assertRedirect('http://localhost/login-verify');
        $response->assertSessionHasErrors(['phone' => 'Please enter your mobile number.']);
        Notification::assertNothingSent();
    }

    public function test_login_view_requires_mobile_number(): void
    {
        view()->share('errors', new \Illuminate\Support\ViewErrorBag());
        view()->share('brandName', 'Buydor');

        $html = view('frontend.auth.otp-login')->render();

        $this->assertStringContainsString('name="phone"', $html);
        $this->assertStringContainsString('autocomplete="tel" required', $html);
        $this->assertStringContainsString('Please enter your mobile number.', $html);
    }
}
