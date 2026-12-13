{{-- A problem report's activity on its admin page (ProblemReportResource infolist): sent, replies, status changes, reopened. Oldest first. --}}
@php
    $record = $getRecord();
    $tz = config('app.timezone');
    $when = fn ($time) => $time?->copy()->timezone($tz)->format('M j, Y g:i A');
    $events = $record->events()->with('user:id,name')->get();
@endphp
<ol class="tk-timeline" data-timeline>
    <li>
        <p class="tk-what">{{ $record->user?->name ?? 'A member' }} sent the report</p>
        <p class="tk-when">{{ $when($record->created_at) }}</p>
    </li>
    @foreach ($events as $event)
        <li data-event="{{ $event->type }}" @class(['tk-reply' => $event->type === 'reply'])>
            <p class="tk-what">
                {{ $event->user?->name ?? 'Removed account' }}
                @switch($event->type)
                    @case('reply') replied @break
                    @case('reopened') reopened it @break
                    @default moved it from {{ \App\Models\ProblemReport::label($event->from_status) }} to {{ \App\Models\ProblemReport::label($event->to_status) }}
                @endswitch
            </p>
            @if (filled($event->body))
                <p class="tk-body">{{ $event->body }}</p>
            @endif
            <p class="tk-when">{{ $when($event->created_at) }}</p>
        </li>
    @endforeach
</ol>
