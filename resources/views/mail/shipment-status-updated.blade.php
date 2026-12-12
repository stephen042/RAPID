@extends('mail.layouts.base')

@section('email_title', __('mail.shipment_status.title'))
@section('preheader', __('mail.shipment_status.preheader', ['tracking_id' => $shipment->tracking_id]))

@php
    $dateFormat = __('mail.date_format.datetime');
@endphp

@section('content')
    <h1 class="email-heading"
        style="margin:0 0 20px 0; font-size:26px; line-height:1.3; font-weight:700; color:#111827;">
        {{ __('mail.shipment_status.title') }}
    </h1>

    <p style="margin:0 0 16px 0; font-size:15px; line-height:1.7; color:#374151;">
        {{ __('mail.shipment_status.greeting', ['name' => $shipment->recipient_name]) }}
    </p>

    <p style="margin:0 0 20px 0; font-size:15px; line-height:1.7; color:#4b5563;">
        {{ __('mail.shipment_status.intro') }}
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
        style="margin:0 0 24px 0; background-color:#f8fafc; border-left:4px solid #0700fe; border-radius:6px;">
        <tr>
            <td style="padding:16px 18px;">
                <p style="margin:0 0 4px 0; font-size:11px; line-height:1.4; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; color:#6b7280;">
                    {{ __('mail.shipment_status.status') }}
                </p>
                <p style="margin:0; font-size:19px; line-height:1.4; font-weight:700; color:#111827;">
                    {{ $travelHistory->statusLabel() }}
                </p>
            </td>
        </tr>
    </table>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
        style="margin:0 0 24px 0; background-color:#ffffff; border:1px solid #e9edf2; border-radius:10px;">
        <tr>
            <td style="padding:13px 18px; border-bottom:1px solid #e9edf2; font-size:13px; line-height:1.5; color:#6b7280;">
                {{ __('mail.shipment_created.tracking_id') }}
            </td>
            <td align="right"
                style="padding:13px 18px; border-bottom:1px solid #e9edf2; font-family:Consolas, 'Courier New', monospace; font-size:14px; line-height:1.5; font-weight:700; color:#111827;">
                {{ $shipment->tracking_id }}
            </td>
        </tr>
        <tr>
            <td style="padding:13px 18px; border-bottom:1px solid #e9edf2; font-size:13px; line-height:1.5; color:#6b7280;">
                {{ __('mail.shipment_status.feedback') }}
            </td>
            <td align="right"
                style="padding:13px 18px; border-bottom:1px solid #e9edf2; font-size:14px; line-height:1.6; font-weight:500; color:#111827;">
                {{ $travelHistory->feedback }}
            </td>
        </tr>
        <tr>
            <td style="padding:13px 18px; border-bottom:1px solid #e9edf2; font-size:13px; line-height:1.5; color:#6b7280;">
                {{ __('mail.shipment_status.location') }}
            </td>
            <td align="right"
                style="padding:13px 18px; border-bottom:1px solid #e9edf2; font-size:14px; line-height:1.5; font-weight:600; color:#111827;">
                {{ $travelHistory->location }}
            </td>
        </tr>
        <tr>
            <td style="padding:13px 18px; font-size:13px; line-height:1.5; color:#6b7280;">
                {{ __('mail.shipment_status.updated_at') }}
            </td>
            <td align="right"
                style="padding:13px 18px; font-size:14px; line-height:1.5; font-weight:600; color:#111827;">
                {{ $travelHistory->timestamp->copy()->locale(app()->getLocale())->translatedFormat($dateFormat) }}
            </td>
        </tr>
    </table>

    @include('mail.partials.button', [
        'url' => route('track', ['tracking_code' => $shipment->tracking_id]),
        'label' => __('mail.common.track_shipment'),
    ])

    <p style="margin:22px 0 12px 0; font-size:15px; line-height:1.7; color:#4b5563;">
        {{ __('mail.shipment_status.outro') }}
    </p>

    <p style="margin:0; font-size:15px; line-height:1.7; color:#4b5563;">
        {{ __('mail.shipment_status.closing') }}
    </p>
@endsection
