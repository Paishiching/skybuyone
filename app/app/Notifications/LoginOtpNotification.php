<?php

namespace App\Notifications;

use App\Models\WebsiteSetting;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Part\DataPart;
use Symfony\Component\Mime\Part\File;

class LoginOtpNotification extends Notification
{
    /** Stable inline image id used by the HTML email template. */
    private const LOGO_CID = 'buydor-logo@buydorbd.com';

    public function __construct(public string $code, public int $minutes = 5)
    {
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $site = null;

        try {
            $site = WebsiteSetting::current();
        } catch (\Throwable $e) {
            // ignore
        }

        $siteName = $site->site_name ?? config('app.name');
        // Keep the one-time code out of the subject so it is not exposed in
        // lock-screen previews and so the subject stays clearly transactional.
        $subject = 'Your ' . $siteName . ' verification code';

        [$logoUrl, $logoFile] = $this->logoData($site->logo ?? null);

        // MailMessage::text() replaces viewData, so both views must receive
        // the same data array or the HTML template loses the logo variables.
        $data = [
            'subject'  => $subject,
            'code'     => $this->code,
            'minutes'  => $this->minutes,
            'siteName' => $siteName,
            'logoUrl'  => $logoUrl,
            'logoCid'  => $logoFile ? self::LOGO_CID : null,
        ];

        $mail = (new MailMessage)
            ->from(config('mail.from.address'), $siteName)
            ->subject($subject)
            ->view('emails.otp', $data)
            ->text('emails.otp-text', $data);

        // Inline (CID) images render in Gmail/Outlook without an "display
        // images" click. The data() fallback above covers missing files.
        if ($logoFile) {
            $mail->withSymfonyMessage(function (Email $message) use ($logoFile) {
                $message->addPart(
                    (new DataPart(new File($logoFile), basename($logoFile)))
                        ->asInline()
                        ->setContentId(self::LOGO_CID)
                );
            });
        }

        return $mail;
    }

    /**
     * Resolve the configured logo into an absolute URL plus a local file path
     * that can be embedded inline. Missing/broken files simply fall back to
     * the URL (or the text brand in the template).
     *
     * @return array{0: ?string, 1: ?string}
     */
    private function logoData(mixed $logo): array
    {
        if (! is_string($logo) || trim($logo) === '') {
            return [null, null];
        }

        $relative = ltrim(trim($logo), '/');

        // Shared hosts often keep the public/storage files without mirroring
        // them into storage/app/public, so check both locations for embedding.
        foreach ([
            storage_path('app/public/' . $relative),
            public_path('storage/' . $relative),
        ] as $candidate) {
            if (is_file($candidate)) {
                return [asset('storage/' . $relative), $candidate];
            }
        }

        return [asset('storage/' . $relative), null];
    }
}
