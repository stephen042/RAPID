<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" xmlns="http://www.w3.org/1999/xhtml"
    xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="format-detection" content="telephone=no,address=no,email=no,date=no,url=no">
    <title>@yield('email_title', config('app.name'))</title>

    <!--[if mso]>
        <noscript>
            <xml>
                <o:OfficeDocumentSettings>
                    <o:PixelsPerInch>96</o:PixelsPerInch>
                </o:OfficeDocumentSettings>
            </xml>
        </noscript>
    <![endif]-->

    <style>
        html,
        body {
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            height: 100% !important;
        }

        body {
            -webkit-text-size-adjust: 100%;
            -ms-text-size-adjust: 100%;
            background-color: #eef1f5;
        }

        table,
        td {
            mso-table-lspace: 0pt;
            mso-table-rspace: 0pt;
            border-collapse: collapse;
        }

        img {
            -ms-interpolation-mode: bicubic;
            border: 0;
            height: auto;
            line-height: 100%;
            outline: none;
            text-decoration: none;
        }

        a {
            color: #0700fe;
        }

        @media only screen and (max-width: 620px) {
            .email-container {
                width: 100% !important;
            }

            .email-padding {
                padding-left: 24px !important;
                padding-right: 24px !important;
            }

            .email-header {
                padding-top: 26px !important;
                padding-bottom: 22px !important;
            }

            .email-logo {
                width: 156px !important;
                height: auto !important;
            }

            .email-heading {
                font-size: 23px !important;
                line-height: 1.3 !important;
            }

            .email-footer {
                padding-top: 24px !important;
                padding-bottom: 28px !important;
            }
        }
    </style>
</head>

@php
    $brandName = config('mail.brand.name') ?: config('app.name');
    $websiteUrl = config('mail.brand.website') ?: config('app.url');
    $websiteLabel = parse_url($websiteUrl, PHP_URL_HOST) ?: $websiteUrl;
    $supportEmail = config('mail.brand.support_email') ?: config('mail.from.address');
    $supportPhone = config('mail.brand.support_phone');
    $logoUrl = config('mail.brand.logo_url') ?: secure_asset('images/logo-icon.png');
    $tagline = config('mail.brand.tagline') ?: __('mail.footer.tagline');
@endphp

<body
    style="margin:0; padding:0; width:100%; background-color:#eef1f5; font-family:'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#1f2937;">
    <div
        style="display:none; font-size:1px; color:#ffffff; line-height:1px; max-height:0; max-width:0; opacity:0; overflow:hidden;">
        @yield('preheader')
    </div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
        style="background-color:#eef1f5;">
        <tr>
            <td align="center" style="padding:32px 12px;">
                <!--[if mso]>
                    <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0"><tr><td>
                <![endif]-->
                <table role="presentation" class="email-container" width="600" cellpadding="0" cellspacing="0"
                    border="0"
                    style="width:600px; max-width:600px; background-color:#ffffff; border-radius:12px; overflow:hidden; box-shadow:0 1px 3px rgba(15,23,42,0.08);">
                    <!-- Brand accent -->
                    <tr>
                        <td style="height:4px; background-color:#0700fe; font-size:0; line-height:0;">&nbsp;</td>
                    </tr>

                    <!-- Header -->
                    <tr>
                        <td class="email-padding email-header"
                            style="background-color:#ffffff; padding:30px 40px 24px 40px; text-align:center; border-bottom:1px solid #e9edf2;">
                            <a href="{{ $websiteUrl }}" target="_blank" style="text-decoration:none;">
                                <img src="{{ $logoUrl }}" width="180" height="66" alt="{{ $brandName }}"
                                    class="email-logo"
                                    style="display:block; margin:0 auto; width:180px; max-width:100%; height:auto; border:0;">
                            </a>
                        </td>
                    </tr>

                    <!-- Email body -->
                    <tr>
                        <td class="email-padding" style="padding:38px 40px 34px 40px;">
                            @yield('content')
                        </td>
                    </tr>

                    <!-- Divider -->
                    <tr>
                        <td class="email-padding" style="padding:0 40px;">
                            <div style="height:1px; background-color:#e5e9ef; font-size:0; line-height:0;">&nbsp;</div>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td class="email-padding email-footer"
                            style="padding:28px 40px 32px 40px; background-color:#f8fafc; text-align:center;">
                            <p
                                style="margin:0 0 4px 0; font-size:15px; line-height:1.5; font-weight:600; color:#111827;">
                                {{ $brandName }}
                            </p>
                            <p style="margin:0 0 14px 0; font-size:13px; line-height:1.6; color:#6b7280;">
                                {{ $tagline }}
                            </p>

                            <p style="margin:0 0 12px 0; font-size:12px; line-height:1.6; color:#6b7280;">
                                {{ __('mail.footer.questions') }}
                            </p>

                            <p style="margin:0 0 16px 0; font-size:12px; line-height:1.8; color:#4b5563;">
                                <a href="{{ $websiteUrl }}" target="_blank"
                                    style="color:#0700fe; text-decoration:none;">{{ $websiteLabel }}</a>
                                @if ($supportEmail)
                                    <span style="color:#cbd5e1;">&nbsp;&middot;&nbsp;</span>
                                    <a href="mailto:{{ $supportEmail }}"
                                        style="color:#0700fe; text-decoration:none;">{{ $supportEmail }}</a>
                                @endif
                                @if ($supportPhone)
                                    <span style="color:#cbd5e1;">&nbsp;&middot;&nbsp;</span>
                                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $supportPhone) }}"
                                        style="color:#0700fe; text-decoration:none;">{{ $supportPhone }}</a>
                                @endif
                            </p>

                            <p style="margin:0; font-size:11px; line-height:1.6; color:#9ca3af;">
                                &copy; {{ date('Y') }} {{ $brandName }}. {{ __('mail.footer.rights') }}
                            </p>
                        </td>
                    </tr>
                </table>
                <!--[if mso]>
                    </td></tr></table>
                <![endif]-->
            </td>
        </tr>
    </table>
</body>

</html>
