{{-- Setup checklist for a service the member serves today (App\Support\SetupChecklist). Each item is its own small form,
     so it works without JavaScript. $setupDuty (DutyAssignment|null), $setupChecks (ticked items keyed by item). --}}
@if ($setupDuty ?? null)
    <section aria-labelledby="setup-heading" data-setup-checklist data-enter class="ov-card">
        <div class="ov-card-head">
            <div>
                <h2 id="setup-heading" class="ov-title">{{ __('roster.setup.title') }}</h2>
                <p class="ov-note">{{ $setupDuty->event->name }} · {{ __('roster.setup.note') }}</p>
            </div>
        </div>
        <ul class="ov-rows ov-rows-lined">
            @foreach (\App\Support\SetupChecklist::labels() as $item => $label)
                @php $check = $setupChecks->get($item); @endphp
                <li>
                    <form method="POST" action="{{ route('setup-checks.toggle', $setupDuty->event) }}" class="ov-row">
                        @csrf
                        <input type="hidden" name="item" value="{{ $item }}">
                        <button type="submit" role="checkbox" aria-checked="{{ $check ? 'true' : 'false' }}" data-setup-item="{{ $item }}" class="ov-btn ov-row-btn">
                            <span aria-hidden="true">{{ $check ? '✓' : '○' }}</span>
                            <span>{{ $label }}</span>
                        </button>
                        @if ($check)
                            <span class="ov-note">{{ __('roster.setup.done_by', ['name' => $check->user?->name ?? '']) }}</span>
                        @endif
                    </form>
                </li>
            @endforeach
        </ul>
    </section>
@endif
