<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $subject }}</title>
</head>
<body style="margin:0;padding:0;background:#f1f2f8;font-family:Arial,Helvetica,sans-serif;">

{{-- Inbox list preheader: Gmail/Outlook dikhay eta, image list-e render hoy na. Code eta-te rakha hoy na. --}}
<div style="display:none;max-height:0;overflow:hidden;opacity:0;mso-hide:all;font-size:1px;line-height:1px;color:#f1f2f8;">
    Your {{ $siteName }} verification code is {{ $code }}. Expires in {{ $minutes }} minutes.
</div>

<table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="background:#f1f2f8;padding:30px 12px;">
    <tr>
        <td align="center">

            <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="max-width:560px;background:#ffffff;border-radius:12px;overflow:hidden;border-top:5px solid #fd6801;">
                {{-- Brand header only. It is deliberately not a link/button so a tap
                     never opens the raw image. The code and copy action are below. --}}
                <tr>
                    <td align="center" style="padding:18px 20px 4px;">
                        @if(!empty($logoCid ?? null))
                            <img src="cid:{{ $logoCid }}" alt="{{ $siteName }}" width="120" style="display:block;max-width:120px;height:auto;border:0;outline:none;text-decoration:none;pointer-events:none;cursor:default;">
                        @elseif(!empty($logoUrl ?? null))
                            <img src="{{ $logoUrl }}" alt="{{ $siteName }}" width="120" style="display:block;max-width:120px;height:auto;border:0;outline:none;text-decoration:none;pointer-events:none;cursor:default;">
                        @else
                            <span style="font-size:20px;font-weight:700;color:#2a3582;">{{ $siteName }}</span>
                        @endif
                    </td>
                </tr>

                <tr>
                    <td align="center" style="padding:10px 32px 4px;color:#6b7280;font-size:13px;line-height:1.5;">
                        Your {{ $siteName }} verification code
                    </td>
                </tr>

                {{-- Single uninterrupted text node. user-select:all means one tap/click
                     selects the whole code even in Gmail web, where sender JS is stripped. --}}
                <tr>
                    <td align="center" style="padding:4px 32px 6px;">
                        <div id="otp-code" role="button" tabindex="0" aria-label="Verification code: {{ $code }}. Tap once to select." title="Tap once to select, then Copy" style="display:inline-block;background:#fff4ec;border-radius:8px;padding:12px 24px;font-family:Arial,Helvetica,sans-serif;font-size:32px;font-weight:700;letter-spacing:6px;line-height:1.2;color:#2a3582;cursor:pointer;-webkit-user-select:all;user-select:all;">{{ $code }}</div>
                    </td>
                </tr>

                {{-- Never navigate to the site from this button. In JS-capable
                     clients it copies the code; in Gmail (JS stripped) it only
                     jumps to the code above so it can be selected/copied there. --}}
                <tr>
                    <td align="center" style="padding:0 32px 12px;">
                        <a href="{{ rtrim(config('app.url'), '/') }}/login-verify/code#otp={{ $code }}" role="button" aria-label="Copy verification code" onclick="try{var c='{{ $code }}',ok=false;if(navigator.clipboard){navigator.clipboard.writeText(c);ok=true;}if(!ok){var t=document.createElement('textarea');t.value=c;t.style.position='fixed';t.style.opacity='0';document.body.appendChild(t);t.select();ok=document.execCommand('copy');document.body.removeChild(t);}if(ok){this.textContent='Copied!';return false;}var el=document.getElementById('otp-code');var r=document.createRange();r.selectNodeContents(el);var s=window.getSelection();s.removeAllRanges();s.addRange(r);return false;}catch(e){return true;}}" style="display:inline-block;background:#fd6801;color:#ffffff;text-decoration:none;padding:10px 22px;border-radius:6px;font-size:14px;font-weight:700;">Copy code</a>
                    </td>
                </tr>

                <tr>
                    <td align="center" style="padding:0 32px 8px;color:#6b7280;font-size:11px;line-height:1.5;">
                        In Gmail, tap the code once to select it, then press Ctrl+C (or long-press → Copy). If copying is blocked, the button opens the verify page with the code ready.
                    </td>
                </tr>

                <tr>
                    <td align="center" style="padding:0 32px 24px;color:#6b7280;font-size:12px;line-height:1.6;">
                        Expires in {{ $minutes }} minutes. If you did not request this code, you can ignore this email.
                    </td>
                </tr>

            </table>

        </td>
    </tr>
</table>

</body>
</html>
