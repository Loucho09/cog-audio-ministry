{{-- One alert: ring icon, the words, unread or not. The whole row is one button: it marks the alert read and opens its page.
     Default: a row of the bell (.an-note, resources/css/admin-menu.css). look="page": a row of the alerts page (.ov-row). --}}
@props(['notification', 'look' => null])

@php
    $unread = is_null($notification->read_at);
    $page = $look === 'page';
    $sent = \App\Support\NoticeTime::sent($notification);
    // Same words as the live pop-up (App\Support\NoticeText). Duty notifications carry the duty start, so the member sees when to serve.
    $title = \App\Support\NoticeText::title($notification);
    $role = \App\Support\NoticeText::role($notification);
    $dutyTime = \App\Support\NoticeText::dutyTime($notification);
    // Several duties in one alert: all of them on the alerts page, the first three in the bell.
    $duties = \App\Support\NoticeText::duties($notification);
    $shown = $page ? $duties : array_slice($duties, 0, 3);
@endphp

<form method="POST" action="{{ route('notifications.read', $notification->id) }}">
    @csrf
    <button type="submit" @class(['ov-row ac-note' => $page, 'an-note an-focus' => ! $page])>
        <x-notification-icon :type="$notification->data['type'] ?? null" :class="$page ? 'ov-ring' : 'an-ring'" />
        <span class="note-text" @if ($unread) data-unread @endif>
            @if ($unread)<span class="sr-only">{{ __('Unread') }}: </span>@endif
            <span class="note-title">{{ $title }}</span>
            @if ($role)<span>{{ $role }}</span>@endif
            @if ($dutyTime)<span class="note-duty">{{ $dutyTime }}</span>@endif
            @foreach ($shown as $duty)<span class="note-duty">{{ $duty }}</span>@endforeach
            @if (count($duties) > count($shown))<span>{{ __('terms.notice.more_duties', ['count' => count($duties) - count($shown)]) }}</span>@endif
            @if ($sent)
                <span>
                    <time datetime="{{ $sent->toIso8601String() }}">{{ __('terms.notice.sent', ['time' => $sent->format('M j, g:i A')]) }}</time>
                    <span aria-hidden="true">&middot;</span> {{ $notification->created_at->diffForHumans() }}
                </span>
            @endif
        </span>
        @if ($unread && $page)
            <span class="ov-status ov-status-yes" aria-hidden="true">{{ svg('heroicon-o-bell') }}{{ __('Unread') }}</span>
        @elseif ($unread)
            <span class="an-note-dot" aria-hidden="true"></span>
        @endif
    </button>
</form>
