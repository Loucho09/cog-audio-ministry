{{-- Default: bell dropdown row. look="app": V14 notifications page row (rounder, signal unread dot). --}}
@props(['notification', 'look' => null])

@php
    $unread = is_null($notification->read_at);
    $data = $notification->data;
    $sent = \App\Support\NoticeTime::sent($notification);
    // Same words as the live pop-up (App\Support\NoticeText). Duty notifications carry the duty start; it is shown in bold so the member sees when to serve.
    $title = \App\Support\NoticeText::title($notification);
    $role = \App\Support\NoticeText::role($notification);
    $dutyTime = \App\Support\NoticeText::dutyTime($notification);
@endphp

<form method="POST" action="{{ route('notifications.read', $notification->id) }}">
    @csrf
    <button
        type="submit"
        @class([
            'flex min-h-11 w-full items-start gap-3 px-3 py-3 text-left transition-colors duration-200 hover:bg-text/5 focus-visible:outline-none focus-visible:ring-2',
            'rounded-console focus-visible:ring-primary-dark' => $look !== 'app',
            'min-h-14 rounded-card focus-visible:ring-signal sm:px-4' => $look === 'app',
            'bg-signal/5' => $look === 'app' && $unread,
        ])
    >
        <x-notification-icon :type="$data['type'] ?? null" />
        <span class="min-w-0 flex-1">
            @if ($unread)<span class="sr-only">{{ __('Unread') }}: </span>@endif
            <span class="block break-words text-sm text-text {{ $unread ? 'font-semibold' : 'font-normal text-text/80' }}">{{ $title }}</span>
            @if ($role)
                <span class="mt-0.5 block text-xs text-text/70">{{ $role }}</span>
            @endif
            @if ($dutyTime)
                <span class="mt-1 block text-sm font-bold text-text">{{ $dutyTime }}</span>
            @endif
            @if ($sent)
                <span class="mt-0.5 block font-mono text-xs text-text/70">
                    <time datetime="{{ $sent->toIso8601String() }}">{{ __('terms.notice.sent', ['time' => $sent->format('M j, g:i A')]) }}</time>
                    <span aria-hidden="true">&middot;</span> {{ $notification->created_at->diffForHumans() }}
                </span>
            @endif
        </span>
        @if ($unread)
            <span @class(['mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full', 'bg-accent' => $look !== 'app', 'bg-signal' => $look === 'app']) aria-hidden="true"></span>
        @endif
    </button>
</form>
