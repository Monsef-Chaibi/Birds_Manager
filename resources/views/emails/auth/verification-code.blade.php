<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Your Birds Manager verification code') }}</title>
</head>

<body style="margin:0;background:#f3f8f2;padding:32px 16px;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;margin:0 auto;border-collapse:separate;background:#fff;border:1px solid #e3ece2;border-radius:20px;overflow:hidden;">
        <tr>
            <td style="padding:32px 28px 20px;text-align:center;">
                <div style="display:inline-block;width:52px;height:52px;line-height:52px;border-radius:16px;background:#1B5E20;color:#fff;font-size:17px;font-weight:800;">BM</div>
                <p style="margin:14px 0 0;color:#388e3c;font-size:13px;font-weight:700;letter-spacing:.08em;">Birds Manager</p>
            </td>
        </tr>
        <tr>
            <td style="padding:4px 28px 32px;text-align:center;">
                <h1 style="margin:0;color:#17231a;font-size:24px;line-height:1.3;">{{ __('Your sign-in code') }}</h1>
                <p style="margin:12px auto 24px;max-width:400px;color:#647367;font-size:15px;line-height:1.6;">
                    {{ __('Use this one-time code to securely access your Birds Manager account.') }}
                </p>
                <div style="display:inline-block;border:1px solid #dce9dc;border-radius:14px;background:#f8fbf8;padding:16px 24px;color:#1B5E20;font-family:monospace;font-size:36px;font-weight:800;letter-spacing:10px;">
                    {{ $code }}
                </div>
                <p style="margin:22px 0 0;color:#647367;font-size:14px;line-height:1.6;">
                    {{ __('This code expires in five minutes.') }}
                </p>
                <p style="margin:14px 0 0;color:#7b5541;font-size:13px;line-height:1.6;">
                    {{ __('For your security, never share this code with anyone. Birds Manager support will never ask you for it.') }}
                </p>
            </td>
        </tr>
    </table>
    <p style="max-width:560px;margin:18px auto 0;text-align:center;color:#879188;font-size:12px;line-height:1.5;">
        {{ __('If you did not request this code, you can safely ignore this email.') }}
    </p>
</body>

</html>
