@extends('errors.layout')

@section('status', '419')
@section('label', 'Page expired')
@section('heading', 'Session timed out')
@section('message', 'This page expired. Please refresh and try again.')

@section('secondary')
    {{-- Refresh only makes sense for a GET page; a form page that posted falls back to the homepage link alone. --}}
    @if (request()->isMethod('GET'))
        <a
            href="{{ request()->fullUrl() }}"
            class="err-btn"
        >Refresh and try again</a>
    @endif
@endsection
