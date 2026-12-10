{{-- One service on the member home. $item = service, branch, is_own, starts_at. --}}
<li class="ov-row">
    <p class="mh-date"><span>{{ $item['starts_at']->format('D') }}</span> <b>{{ $item['starts_at']->format('d') }}</b></p>
    <div class="ov-row-text">
        <p class="ov-row-title">{{ $item['service']->name }}</p>
        <p class="ov-row-hint">{{ $item['branch']->name }}{{ $item['is_own'] ? ' · '.__('Your branch') : '' }}</p>
    </div>
    <time datetime="{{ $item['starts_at']->toIso8601String() }}" class="mh-time"><span class="sr-only">{{ $item['starts_at']->format('D, M j') }}, </span>{{ $item['starts_at']->format('g:i A') }}</time>
</li>
