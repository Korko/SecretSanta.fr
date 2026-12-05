@extends('emails/layout')

@section('title')
    {{ __('emails.target_drawn.heading') }}
@endsection

@section('content')
@if($organizer)
    <p style="padding:10px !important;margin-bottom:15px !important;background:#fdecea;border-left:4px solid #e85853"><strong>{{ __('emails.target_drawn.organizer_notice') }}</strong></p>

@endif
    <blockquote>{!! nl2br(htmlentities($content)) !!}</blockquote>

    <hr/>

    <p style="padding-bottom:10px !important">{!! __('emails.target_drawn.write', ['link' => '<a href="'.e($dearSantaLink).'">'.e($dearSantaLink).'</a>']) !!}</p>

    <p style="padding-bottom:10px !important"><small>{{ __('emails.target_drawn.report') }}</small></p>
@if($organizer)

    <hr/>

    <div style="padding:15px;background:#fdecea;border:2px solid #e85853;border-radius:6px">
    <p style="padding-bottom:10px !important;font-size:18px"><strong>{{ __('emails.target_drawn.as_organizer') }}</strong> {{ __('emails.target_drawn.do_not_forward') }}</p>

    @include('emails/partials/organizer')
    </div>
@endif
@endsection
