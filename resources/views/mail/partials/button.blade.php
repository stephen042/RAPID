@php
    $buttonUrl = $url ?? '#';
    $buttonLabel = $label ?? '';
@endphp

<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:28px 0 6px 0;">
    <tr>
        <td align="left" bgcolor="#0700fe" style="border-radius:8px; mso-padding-alt:14px 24px;">
            <a href="{{ $buttonUrl }}" target="_blank"
                style="display:inline-block; padding:14px 24px; font-family:'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size:15px; font-weight:600; line-height:1.2; color:#ffffff; text-decoration:none; border-radius:8px;">
                {{ $buttonLabel }}
            </a>
        </td>
    </tr>
</table>
