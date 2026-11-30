@extends('templates/kraftPage')

@section('title', __('503.title'))

@section('content')
    <style>
        .maintenance-santa { display: block; max-width: 200px; margin: 0 auto 1rem; animation: santa-nap 3s ease-in-out infinite; transform-origin: bottom center; }
        @keyframes santa-nap { 50% { transform: rotate(-4deg) translateY(4px); } }
        @media (prefers-reduced-motion: reduce) { .maintenance-santa { animation: none; } }
    </style>
    <section class="pg-card">
        <img class="maintenance-santa" src="/images/santaclaus.png" alt="" width="200">
        <p class="pg-p">@lang('503.subtitle')</p>
    </section>
@stop
