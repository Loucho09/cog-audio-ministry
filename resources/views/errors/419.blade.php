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
            class="inline-flex min-h-12 items-center justify-center rounded-console border border-control px-6 font-mono text-sm font-medium uppercase tracking-[0.12em] text-text hover:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal focus-visible:ring-offset-2 focus-visible:ring-offset-background"
        >Refresh and try again</a>
    @endif
@endsection
