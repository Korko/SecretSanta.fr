{{-- 404 « le polaroïd » : la photo de l'ancienne page (le sapin renversé, le chat noir) collée sur le papier kraft --}}
@extends('templates/kraft')

{{-- replacedLink dit autre chose, sur la même page --}}
@php
    $texts ??= [
        'title' => __('404.title'),
        'eyebrow' => __('404.eyebrow'),
        'body' => __('404.body'),
        'help_title' => __('404.help_title'),
        'help' => __('404.help'),
    ];
@endphp
@section('page_title', $texts['title'])

@section('skip')
    <a class="lien-evitement" href="#contenu">@lang('home.skip_content')</a>
@stop

@section('nav')
    <a class="kt-navtext" href="{{ route('faq') }}">@lang('home.nav.faq')</a>
    <span class="tag-wrap tag-wrap--kraft"><a class="tag-kraft" href="{{ url('/') }}#form" style="--hole: var(--color-creme-clair)">@lang('home.nav.go')</a></span>
@stop

@section('menu')
    <a href="{{ route('faq') }}">@lang('home.nav.faq')</a>
    <a href="{{ url('/') }}#form">@lang('home.nav.go')</a>
@stop

@section('body')
    <section id="contenu" class="e404 kraft kraft--sapins" aria-labelledby="t404" tabindex="-1">
        <div class="e404__in">
            <figure class="polaroid">
                <span class="polaroid__scotch polaroid__scotch--g" aria-hidden="true"></span>
                <span class="polaroid__scotch polaroid__scotch--d" aria-hidden="true"></span>
                <img src="{{ Vite::asset('resources/images/404-1.webp') }}" alt="@lang('404.alt')" width="1024" height="683">
                <figcaption>@lang('404.caption')</figcaption>
            </figure>
            <div class="e404__carte">
                <p class="e404__pastille">{!! $texts['eyebrow'] !!}</p>
                <h1 id="t404" class="e404__titre">{!! $texts['title'] !!}</h1>
                <p class="e404__texte">{!! $texts['body'] !!}</p>
                <p class="e404__aide">
                    <svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
                    <span><strong>{!! $texts['help_title'] !!}</strong> {!! $texts['help'] !!}</span>
                </p>
                <div class="e404__actions">
                    <span class="tag-wrap"><a class="tag-action tag-action--moyen" href="{{ url('/') }}#form" style="--hole: var(--color-papier)">@lang('404.go')</a></span>
                    <a class="pg-link pg-link--ink" href="{{ route('faq') }}">@lang('home.nav.faq')</a>
                </div>
            </div>
        </div>
    </section>
    <div class="ruban e404__ruban" aria-hidden="true"></div>
@stop

@section('script')
    @parent
    @vite('resources/js/kraftMenu.js')
@stop
