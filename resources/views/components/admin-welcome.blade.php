{{-- First visit to the admin home (Filament Overview): a short welcome with "Start guided tour" and "Explore on my own".
     Either button saves that it was seen (AdminLearnController::welcome), so it shows once; the dashboard stays usable behind it.
     The tour itself: App\Support\AdminTutorials and resources/js/admin-learn.js. --}}
@php
    use App\Support\AdminTutorials;

    $user = auth()->user();
    $show = $user && $user->hasAdminAccess() && $user->admin_welcome_at === null && ! request()->has('learn');
    if ($show) {
        $keys = AdminTutorials::availableFor($user);
        $names = array_map(fn (string $key) => AdminTutorials::name($key), $keys);
        $steps = array_sum(array_map(fn (string $key) => AdminTutorials::stepCount($key), $keys));
        $minutes = max(1, (int) round($steps * 15 / 60));
    }
@endphp
@if ($show && $keys !== [])
    <div x-data="{ open: true }" x-show="open" x-on:keydown.escape.window="open = false" role="dialog" aria-modal="true" aria-labelledby="admin-welcome-title" class="al-welcome" data-admin-welcome>
        <div class="al-welcome-scrim" aria-hidden="true"></div>
        <div class="al-welcome-card">
            <p class="al-kicker">{{ __('admin_learn.label') }}</p>
            <h2 id="admin-welcome-title">{{ __('admin_learn.welcome.title') }}</h2>
            <p>{{ __('admin_learn.welcome.body') }}</p>
            <p class="al-welcome-learn">{{ __('admin_learn.welcome.learn') }}</p>
            <ul class="al-chips" data-welcome-topics>
                @foreach (array_slice($names, 0, 6) as $name)<li>{{ $name }}</li>@endforeach
                @if (count($names) > 6)<li>{{ __('admin_learn.welcome.more', ['count' => count($names) - 6]) }}</li>@endif
            </ul>
            <p class="al-muted" data-welcome-duration>{{ __('admin_learn.welcome.duration', ['minutes' => $minutes]) }}</p>
            <div class="al-panel-actions">
                <form method="POST" action="{{ route('admin-learn.welcome') }}">
                    @csrf
                    <input type="hidden" name="start" value="1">
                    <button type="submit" data-welcome-start class="al-btn al-btn-main an-focus">{{ __('admin_learn.welcome.start') }}</button>
                </form>
                <form method="POST" action="{{ route('admin-learn.welcome') }}">
                    @csrf
                    <button type="submit" data-welcome-explore class="al-btn an-focus">{{ __('admin_learn.welcome.explore') }}</button>
                </form>
            </div>
            <p class="al-muted">{{ __('admin_learn.welcome.later') }}</p>
        </div>
    </div>
@endif
