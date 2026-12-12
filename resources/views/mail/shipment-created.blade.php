@extends('mail.layouts.base')

@section('email_title', __('mail.shipment_created.title'))
@section('preheader', __('mail.shipment_created.preheader', ['tracking_id' => $shipment->tracking_id]))

@php
    $dateFormat = __('mail.date_format.datetime');
@endphp

@section('content')
    <h1 class="email-heading"
        style="margin:0 0 20px 0; font-size:26px; line-height:1.3; font-weight:700; color:#111827;">
        {{ __('mail.shipment_created.title') }}
    </h1>

    <p style="margin:0 0 16px 0; font-size:15px; line-height:1.7; color:#374151;">
        {{ __('mail.shipment_created.greeting', ['name' => $shipment->recipient_name]) }}
    </p>

    <p style="margin:0 0 22px 0; font-size:15px; line-height:1.7; color:#4b5563;">
        {{ __('mail.shipment_created.intro') }}
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
        style="margin:0 0 24px 0; background-color:#f8fafc; border:1px solid #e9edf2; border-radius:10px;">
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
                {{ __('mail.shipment_created.reference') }}
            </td>
            <td align="right"
                style="padding:13px 18px; border-bottom:1px solid #e9edf2; font-size:14px; line-height:1.5; font-weight:600; color:#111827;">
                {{ $shipment->reference_number }}
            </td>
        </tr>
        <tr>
            <td style="padding:13px 18px; border-bottom:1px solid #e9edf2; font-size:13px; line-height:1.5; color:#6b7280;">
                {{ __('mail.shipment_created.destination') }}
            </td>
            <td align="right"
                style="padding:13px 18px; border-bottom:1px solid #e9edf2; font-size:14px; line-height:1.5; font-weight:600; color:#111827;">
                {{ $shipment->destination }}
            </td>
        </tr>
        <tr>
            <td style="padding:13px 18px; border-bottom:1px solid #e9edf2; font-size:13px; line-height:1.5; color:#6b7280;">
                {{ __('mail.shipment_created.shipment_date') }}
            </td>
            <td align="right"
                style="padding:13px 18px; border-bottom:1px solid #e9edf2; font-size:14px; line-height:1.5; font-weight:600; color:#111827;">
                {{ $shipment->shipment_date->copy()->locale(app()->getLocale())->translatedFormat($dateFormat) }}
            </td>
        </tr>
        <tr>
            <td style="padding:13px 18px; border-bottom:1px solid #e9edf2; font-size:13px; line-height:1.5; color:#6b7280;">
                {{ __('mail.shipment_created.due_date') }}
            </td>
            <td align="right"
                style="padding:13px 18px; border-bottom:1px solid #e9edf2; font-size:14px; line-height:1.5; font-weight:600; color:#111827;">
                {{ $shipment->due_date->copy()->locale(app()->getLocale())->translatedFormat($dateFormat) }}
            </td>
        </tr>
        <tr>
            <td style="padding:13px 18px; border-bottom:1px solid #e9edf2; font-size:13px; line-height:1.5; color:#6b7280;">
                {{ __('mail.shipment_created.package_weight') }}
            </td>
            <td align="right"
                style="padding:13px 18px; border-bottom:1px solid #e9edf2; font-size:14px; line-height:1.5; font-weight:600; color:#111827;">
                {{ number_format((float) $shipment->package_weight, 2) }} kg
            </td>
        </tr>
        <tr>
            <td style="padding:13px 18px; font-size:13px; line-height:1.5; color:#6b7280;">
                {{ __('mail.shipment_created.package_quantity') }}
            </td>
            <td align="right"
                style="padding:13px 18px; font-size:14px; line-height:1.5; font-weight:600; color:#111827;">
                {{ $shipment->package_qty }}
            </td>
        </tr>
    </table>

    @include('mail.partials.button', [
        'url' => route('track', ['tracking_code' => $shipment->tracking_id]),
        'label' => __('mail.common.track_shipment'),
    ])

    <p style="margin:22px 0 12px 0; font-size:15px; line-height:1.7; color:#4b5563;">
        {{ __('mail.shipment_created.outro') }}
    </p>

    <p style="margin:0; font-size:15px; line-height:1.7; color:#4b5563;">
        {{ __('mail.shipment_created.closing') }}
    </p>
@endsection
