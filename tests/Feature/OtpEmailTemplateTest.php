<?php

namespace Tests\Feature;

use App\Models\WebsiteSetting;
use App\Notifications\LoginOtpNotification;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class OtpEmailTemplateTest extends TestCase
{
    public function test_html_email_is_short_and_offers_a_copy_button(): void
    {
        $html = view('emails.otp', [
            'subject'  => 'Your Buydor verification code',
            'code'     => '525412',
            'minutes'  => 5,
            'siteName' => 'Buydor',
        ])->render();

        $this->assertStringContainsString('525412', $html);
        $this->assertStringContainsString('Copy code', $html);
        $this->assertStringContainsString('verification code is 525412', $html);
        $this->assertStringContainsString('navigator.clipboard.writeText(c)', $html);
        $this->assertStringContainsString('selectNodeContents(el)', $html);
        $this->assertStringContainsString('document.execCommand(\'copy\')', $html);
        $this->assertStringContainsString('#otp=525412', $html);
        $this->assertStringContainsString('tap the code once to select it', $html);
        $this->assertStringNotContainsString('Tap and hold', $html);
        $this->assertStringNotContainsString('Paste code', $html);
        $this->assertStringNotContainsString('Regards,', $html);
    }

    public function test_text_email_contains_only_the_essential_information(): void
    {
        $text = view('emails.otp-text', [
            'code'     => '525412',
            'minutes'  => 5,
            'siteName' => 'Buydor',
        ])->render();

        $this->assertStringContainsString('Buydor verification code: 525412', $text);
        $this->assertStringContainsString('Expires in 5 minutes', $text);
        $this->assertStringNotContainsString('Tap and hold', $text);
    }

    public function test_verify_page_restores_a_leading_zero_when_pasting_five_digits(): void
    {
        view()->share('errors', new \Illuminate\Support\ViewErrorBag());

        $html = view('frontend.auth.otp-verify', [
            'email' => 'buyer@example.test',
            'wait'  => 0,
        ])->render();

        $this->assertStringContainsString("digits.length === 5", $html);
        $this->assertStringContainsString("fillCode('0' + digits, true)", $html);
        $this->assertStringContainsString('Added leading 0 and verifying.', $html);
        $this->assertStringContainsString("codeInput.value = '0' + codeInput.value", $html);
        $this->assertStringContainsString('function pasteFailed', $html);
        $this->assertStringContainsString('First tap Copy code in Gmail.', $html);
        $this->assertStringContainsString('function handlePaste', $html);
        $this->assertStringContainsString("document.addEventListener('paste', function (e)", $html);
        $this->assertStringContainsString('function applyEmailCode', $html);
        $this->assertStringContainsString('otp=(\\d{6})', $html);
        $this->assertStringContainsString('Code copied and applied.', $html);
    }

    public function test_html_email_renders_inline_logo_when_available(): void
    {
        $html = view('emails.otp', [
            'subject'  => 'Your Buydor verification code',
            'code'     => '054630',
            'minutes'  => 5,
            'siteName' => 'Buydor',
            'logoCid'  => 'buydor-logo@buydorbd.com',
        ])->render();

        $this->assertStringContainsString('cid:buydor-logo@buydorbd.com', $html);
        $this->assertStringContainsString('pointer-events:none', $html);
        $this->assertStringNotContainsString('title="Show verification code"', $html);
        $this->assertStringContainsString('id="otp-code"', $html);
        $this->assertStringContainsString('user-select:all', $html);
        $this->assertStringContainsString('tap the code once to select it', $html);
    }

    public function test_html_email_falls_back_to_url_and_then_text_brand(): void
    {
        $withUrl = view('emails.otp', [
            'subject'  => 'Your Buydor verification code',
            'code'     => '054630',
            'minutes'  => 5,
            'siteName' => 'Buydor',
            'logoUrl'  => 'https://buydorbd.com/storage/settings/logo.png',
        ])->render();

        $this->assertStringContainsString('https://buydorbd.com/storage/settings/logo.png', $withUrl);

        $withText = view('emails.otp', [
            'subject'  => 'Your Buydor verification code',
            'code'     => '054630',
            'minutes'  => 5,
            'siteName' => 'Buydor',
        ])->render();

        $this->assertStringContainsString('>Buydor</span>', $withText);
    }

    public function test_notification_embeds_configured_logo_as_inline_image(): void
    {
        $relative = 'settings/otp-email-logo-test.png';
        $absolute = storage_path('app/public/' . $relative);

        if (! is_dir(dirname($absolute))) {
            mkdir(dirname($absolute), 0755, true);
        }

        // 1x1 transparent PNG.
        file_put_contents($absolute, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M/wHwAE/wL+8ZoDBAAAAABJRU5ErkJggg=='
        ));

        Cache::forever('website_settings', new WebsiteSetting([
            'site_name' => 'Buydor',
            'logo'      => $relative,
        ]));

        try {
            $this->assertSame($relative, WebsiteSetting::current()->logo);
            $this->assertFileExists($absolute);

            $mail = (new LoginOtpNotification('054630'))->toMail((object) []);

            $this->assertSame('Buydor', $mail->from[1] ?? null);
            $this->assertSame('buydor-logo@buydorbd.com', $mail->data()['logoCid'] ?? null);

            $symfony = new Email();
            foreach ($mail->callbacks as $callback) {
                $callback($symfony);
            }

            $ids = array_map(
                fn ($part) => method_exists($part, 'getContentId') ? $part->getContentId() : null,
                $symfony->getAttachments()
            );

            $this->assertContains('buydor-logo@buydorbd.com', $ids);
        } finally {
            Cache::forget('website_settings');
            if (is_file($absolute)) {
                unlink($absolute);
            }
        }
    }

    public function test_notification_also_embeds_logo_from_public_storage(): void
    {
        $relative = 'settings/otp-email-public-logo-test.png';
        $absolute = public_path('storage/' . $relative);

        if (! is_dir(dirname($absolute))) {
            mkdir(dirname($absolute), 0755, true);
        }

        file_put_contents($absolute, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M/wHwAE/wL+8ZoDBAAAAABJRU5ErkJggg=='
        ));

        Cache::forever('website_settings', new WebsiteSetting([
            'site_name' => 'Buydor',
            'logo'      => $relative,
        ]));

        try {
            $mail = (new LoginOtpNotification('054630'))->toMail((object) []);

            $this->assertSame('Buydor', $mail->from[1] ?? null);
            $this->assertSame('buydor-logo@buydorbd.com', $mail->data()['logoCid'] ?? null);
        } finally {
            Cache::forget('website_settings');
            if (is_file($absolute)) {
                unlink($absolute);
            }
        }
    }
}
