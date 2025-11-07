<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $subject ?? 'Notification' }}</title>
</head>

<body style="font-family: Arial, sans-serif; background:#f4f4f4; padding:30px;">

    <table width="100%" cellpadding="0" cellspacing="0"
        style="max-width:600px; margin:0 auto; background:#ffffff; border-radius:8px; overflow:hidden;">
        <!-- Header -->
        <tr>
            <td
                style="background:#0d6efd; padding:20px; text-align:center; color:#ffffff; font-size:22px; font-weight:bold;">
                {{ config('app.name') }}
            </td>
        </tr>

        <!-- Title -->
        <tr>
            <td style="padding:25px 25px 0 25px; font-size:20px; font-weight:bold; color:#333333;">
                {{ $title }}
            </td>
        </tr>

        <!-- Body -->
        <tr>
            <td style="padding:15px 25px 25px 25px; font-size:15px; line-height:1.6; color:#555555;">
                {!! nl2br(e($body)) !!}
            </td>
        </tr>

        <!-- Contact Support Button -->
        <tr>
            <td style="padding:0 25px 30px 25px; text-align:center;">
                <a href="mailto:{{ env('MAIL_FROM_ADDRESS') }}"
                    style="display:inline-block; background:#0d6efd; color:#ffffff; padding:12px 25px; border-radius:5px; text-decoration:none; font-size:16px;">
                    Contact Support
                </a>
            </td>
        </tr>

        <!-- Footer -->
        <tr>
            <td style="background:#f1f1f1; text-align:center; padding:15px; font-size:13px; color:#888888;">
                &copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.
            </td>
        </tr>
    </table>

</body>

</html>
