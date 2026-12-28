@extends('emails/layout')

@section('title', __('emails.organizer_email_changed.heading'))

@section('content')
    <x-mail.p>{{ __('emails.hello', ['name' => $organizerName]) }}</x-mail.p>
    <x-mail.p :top="8">{{ __('emails.organizer_link_replaced.body') }}</x-mail.p>
    <x-mail.p>{{ __('emails.organizer_link_replaced.ignore') }}</x-mail.p>
    <x-mail.p>{{ __('emails.organizer_link_replaced.otherwise', ['email' => config('app.email')]) }}</x-mail.p>
@endsection
