@extends('templates/kraftPage')

@section('title', __('organizer.fix_title'))

@section('script')
    @parent

    @vite('resources/js/common.js')
    @vite('resources/js/fixOrganizer.js')
@stop

@section('content')
    <section class="pg-card">
        <div id="fix-organizer" data-action="{{ route('fixOrganizer.handle') }}"></div>
    </section>
@stop
