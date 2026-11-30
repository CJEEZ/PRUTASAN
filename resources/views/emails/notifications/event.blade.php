<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ $eventNotification->title }}</title>
</head>
<body style="margin:0;background:#f3f7f4;color:#1f2937;font-family:Arial,Helvetica,sans-serif;">
    <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="padding:32px 12px;background:#f3f7f4;">
        <tr>
            <td align="center">
                <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="max-width:600px;background:#ffffff;border:1px solid #e5e7eb;border-radius:16px;overflow:hidden;">
                    <tr>
                        <td style="padding:22px 28px;background:#176b45;color:#ffffff;">
                            <p style="margin:0;font-size:13px;font-weight:bold;letter-spacing:1px;text-transform:uppercase;">FruitExpress</p>
                            <h1 style="margin:10px 0 0;font-size:24px;line-height:1.3;">{{ $eventNotification->title }}</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 16px;font-size:16px;line-height:1.6;">Hello {{ $recipientName }},</p>
                            <p style="margin:0 0 8px;color:#52705e;font-size:12px;font-weight:bold;letter-spacing:.8px;text-transform:uppercase;">
                                {{ $eventNotification->getTypeLabel() }}
                            </p>
                            <p style="margin:0 0 24px;font-size:16px;line-height:1.7;overflow-wrap:anywhere;">{{ $eventNotification->message }}</p>
                            <p style="margin:0 0 28px;">
                                <a href="{{ route('home') }}" style="display:inline-block;padding:13px 20px;border-radius:9px;background:#176b45;color:#ffffff;font-size:15px;font-weight:bold;text-decoration:none;">Open FruitExpress</a>
                            </p>
                            <p style="margin:0;color:#6b7280;font-size:12px;line-height:1.6;">
                                This update was sent to the email address linked to your FruitExpress account.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
