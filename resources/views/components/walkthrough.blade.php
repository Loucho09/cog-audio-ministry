@props(['tour'])
{{-- Member walkthrough (brain/Features/walkthrough.md). Outputs only the steps and words; resources/js/walkthrough.js builds the glass cards
     and the spotlight, and starts the tour when data-autostart is on. Nothing for admins or guests. --}}
@php
    $user = auth()->user();
    $show = \App\Support\Walkthrough::isFor($user) && \App\Support\Walkthrough::isTour($tour);
    $words = collect(['label', 'next', 'back', 'skip', 'done', 'step'])->mapWithKeys(fn ($key) => [$key => __('walkthrough.'.$key)]);
@endphp
@if ($show)
    <div
        hidden
        data-walkthrough="{{ $tour }}"
        data-autostart="{{ \App\Support\Walkthrough::autostart($user, $tour, request()) ? '1' : '0' }}"
        data-done-url="{{ route('walkthrough.done', $tour) }}"
        data-steps='@json(\App\Support\Walkthrough::steps($tour))'
        data-words='@json($words)'
    ></div>
@endif
