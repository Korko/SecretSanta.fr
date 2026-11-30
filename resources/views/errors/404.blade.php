@extends('templates/kraftPage')

@section('title', __('404.title'))

@section('content')
    <section class="pg-card">
        <p class="pg-p">@lang('404.subtitle')</p>
        <span class="tag-wrap"><a class="tag-action tag-action--petit" href="{{ url('/') }}">@lang('404.back')</a></span>
    </section>
@stop
