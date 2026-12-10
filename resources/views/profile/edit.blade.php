{{-- Profile (accounts Platinum S7): who you are and your skills, then each form in its own card. Phone: one column. Tablet and PC: two cards in
     a row, as tall as each other. Every form keeps its fields, routes and messages. --}}
@php
    $roles = $user->getRoleNames()->map(fn ($role) => \Illuminate\Support\Str::headline($role));
    // The training module's own read method (latest record per skill), the same one the dashboard uses.
    $skills = app(\App\Services\TrainingRecordService::class)->currentSkills($user);
    $saved = match (session('status')) {
        'profile-updated' => __('terms.profile_page.saved_details'),
        'password-updated' => __('terms.profile_page.saved_password'),
        'notifications-updated' => __('terms.profile_page.saved_emails'),
        'verification-link-sent' => __('A new verification link has been sent to your email address.'),
        default => null,
    };
    $hasErrors = $errors->any() || $errors->updatePassword->any();
@endphp

<x-account-page :title="__('Profile')" :sub="__('terms.profile_page.lead')">
    @if ($saved)
        <x-account-flash>{{ $saved }}</x-account-flash>
    @elseif ($hasErrors)
        <x-account-flash error>{{ __('terms.account.check_boxes') }}</x-account-flash>
    @endif

    <section data-enter data-profile-header aria-labelledby="account-summary-heading" class="ov-card ov-half">
        <h2 id="account-summary-heading" class="sr-only">{{ __('Account summary') }}</h2>
        <div class="ac-who">
            <span aria-hidden="true" class="ac-initials">{{ \App\Support\Initials::of($user->name) }}</span>
            <div class="ov-row-text">
                <p class="ov-title">{{ $user->name }}</p>
                <p class="ov-note">{{ $user->email }}</p>
            </div>
        </div>
        <dl class="ac-facts">
            <div>
                <dt>{{ __('terms.profile_page.branch') }}</dt>
                <dd data-profile-branch>{{ $user->branch?->name ?? __('terms.profile_page.no_branch') }}</dd>
            </div>
            <div>
                <dt>{{ __('terms.profile_page.roles') }}</dt>
                <dd>
                    @forelse ($roles as $role)
                        <span data-role-chip>{{ $role }}</span>@if (! $loop->last), @endif
                    @empty
                        —
                    @endforelse
                </dd>
            </div>
        </dl>
    </section>

    {{-- Skills: existing training records only (read-only here). --}}
    <section data-enter aria-labelledby="profile-skills-heading" class="ov-card ov-half">
        <div class="ov-card-head">
            <h2 id="profile-skills-heading" class="ov-title">{{ __('terms.profile_page.skills_heading') }}</h2>
        </div>
        @if ($skills->isEmpty())
            <p class="ov-empty">{{ __('terms.profile_page.skills_empty') }}</p>
        @else
            <ul class="ov-rows ov-rows-lined mh-rows" data-skill-chips>
                @foreach ($skills as $row)
                    @php
                        [$look, $icon] = match ($row['level']->value) {
                            'solo' => ['ov-status-yes', 'heroicon-o-check'],
                            'assisted' => ['ov-status-need', 'heroicon-o-user'],
                            default => ['', 'heroicon-o-clock'],
                        };
                    @endphp
                    <li class="ov-row">
                        @include('partials.admin-home.ring', ['name' => 'heroicon-o-academic-cap'])
                        <div class="ov-row-text"><p class="ov-row-title">{{ $row['skill']->name }}</p></div>
                        <span class="ov-status {{ $look }}">{{ svg($icon, '', ['aria-hidden' => 'true']) }}<span class="sr-only">{{ __('Level') }}: </span>{{ $row['level']->label() }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section data-enter aria-labelledby="details-heading" class="ov-card ov-half">
        @include('profile.partials.update-profile-information-form')
    </section>

    <section data-enter aria-labelledby="password-heading" class="ov-card ov-half">
        @include('profile.partials.update-password-form')
    </section>

    <section data-enter aria-labelledby="emails-heading" @class(['ov-card', 'ov-half' => $user->canSelfDelete()])>
        @include('profile.partials.update-notifications-form')
    </section>

    @if ($user->canSelfDelete())
        <section data-enter aria-labelledby="delete-heading" class="ov-card ov-half">
            @include('profile.partials.delete-user-form')
        </section>
    @endif
</x-account-page>
