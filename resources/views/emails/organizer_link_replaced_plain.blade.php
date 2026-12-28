@extends('emails/layout_plain')

@section('title')

{!! __('emails.organizer_email_changed.heading') !!}
@endsection

@section('content')

{!! __('emails.hello', ['name' => $organizerName]) !!}

{!! __('emails.organizer_link_replaced.body') !!}

{!! __('emails.organizer_email_changed.ignore') !!}

{!! __('emails.organizer_link_replaced.otherwise', ['email' => config('app.email')]) !!}
@endsection
