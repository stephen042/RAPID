@extends('mail.layouts.base')

@section('email_title', $campaign->personalize($campaign->subjectFor($locale), $recipientName ?? null, $recipientEmail ?? null))
@section('preheader', $campaign->personalize($campaign->subjectFor($locale), $recipientName ?? null, $recipientEmail ?? null))

@php
    $heading = $campaign->personalize($campaign->headingFor($locale), $recipientName ?? null, $recipientEmail ?? null);
    $body = $campaign->personalize($campaign->bodyFor($locale), $recipientName ?? null, $recipientEmail ?? null);
    $actionText = $campaign->personalize($campaign->actionTextFor($locale), $recipientName ?? null, $recipientEmail ?? null);
@endphp

@section('content')
    <h1 class="email-heading"
        style="margin:0 0 20px 0; font-size:26px; line-height:1.3; font-weight:700; color:#111827;">
        {{ $heading }}
    </h1>

    @if ($body !== '')
        <div style="font-size:15px; line-height:1.7; color:#4b5563;">
            {!! nl2br(e($body)) !!}
        </div>
    @endif

    @if ($campaign->action_url && $actionText)
        @include('mail.partials.button', [
            'url' => $campaign->action_url,
            'label' => $actionText,
        ])
    @endif
@endsection
