@extends('mail.layouts.base')

@section('email_title', $title ?? $subject ?? config('app.name'))
@section('preheader', $title ?? $subject ?? '')

@section('content')
    <h1 class="email-heading"
        style="margin:0 0 18px 0; font-size:26px; line-height:1.3; font-weight:700; color:#111827;">
        {{ $title }}
    </h1>

    <div style="font-size:15px; line-height:1.7; color:#4b5563;">
        {!! nl2br(e($body)) !!}
    </div>

    @if (! empty($actionUrl) && ! empty($actionText))
        @include('mail.partials.button', ['url' => $actionUrl, 'label' => $actionText])
    @endif

    <p style="margin:28px 0 0 0; font-size:14px; line-height:1.7; color:#6b7280;">
        {{ __('mail.common.questions') }}
    </p>
@endsection
