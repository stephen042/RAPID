@extends('mail.layouts.base')

@section('email_title', $campaign->subjectFor($locale))
@section('preheader', $campaign->subjectFor($locale))

@php
    $heading = $campaign->headingFor($locale);
    $body = $campaign->bodyFor($locale);
    $actionText = $campaign->actionTextFor($locale);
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
