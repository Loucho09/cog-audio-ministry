{{-- A problem report ticket's status as a small pill (look: account-pages.css .ac-status). --}}
@props(['status'])
<span {{ $attributes->class('ac-status') }} data-status="{{ $status }}">{{ \App\Models\ProblemReport::label($status) }}</span>
