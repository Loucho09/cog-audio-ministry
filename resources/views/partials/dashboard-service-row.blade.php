{{-- One service in "Upcoming services" (member home and My schedule): date, then the service with its date, time and branch.
     $item = service, branch, is_own, starts_at, mine (DutyStatus of the member's duty there, or null). --}}
<li class="ov-row mh-service">
    <x-duty-date :at="$item['starts_at']" />
    <div class="ov-row-text">
        <p class="ov-row-title">{{ $item['service']->name }}</p>
        <p class="ov-row-hint"><time datetime="{{ $item['starts_at']->toIso8601String() }}" class="mh-time"><span class="sr-only">{{ $item['starts_at']->format('M j') }} · </span>{{ $item['starts_at']->format('g:i A') }}</time> · {{ $item['branch']->name }}{{ $item['is_own'] ? ' · '.__('Your branch') : '' }}</p>
    </div>
    @if ($item['mine'] ?? null)
        <span @class(['mh-you', 'mh-you-yes' => $item['mine'] === \App\Enums\DutyStatus::Accepted]) data-serving>{{ __('terms.home.serving') }}</span>
    @endif
</li>
