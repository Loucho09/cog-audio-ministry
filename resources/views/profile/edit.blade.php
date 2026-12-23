{{-- Profile (brain/Features/members-premium-look.md): who you are in the navy panel, then your details, skills and duties (members) or branch
     (admins), emails and devices. Values show first; each form opens with its Edit button (x-edit-row). Phone and tablet: one column. --}}
@php
    $roles = $user->getRoleNames()->map(fn ($role) => \Illuminate\Support\Str::headline($role));
    $isAdmin = $user->isAdminRole();
    // The training module's own read method (latest record per skill), the same one the dashboard uses. Admins see their branch instead.
    $skills = $isAdmin ? collect() : app(\App\Services\TrainingRecordService::class)->currentSkills($user);
    $photoUrl = \App\Support\ProfilePhoto::url($user);
    $tz = config('app.timezone');
    // Members only: their next accepted duty and the duties they served this year.
    $nextDuty = null;
    $servedThisYear = 0;
    if (! $isAdmin) {
        $nextDuty = \App\Models\DutyAssignment::query()
            ->where('user_id', $user->id)
            ->where('status', \App\Enums\DutyStatus::Accepted)
            ->whereHas('event', fn ($q) => $q->where('ends_at', '>=', now()))
            ->with(['event.branch', 'dutyRole'])
            ->get()
            ->sortBy(fn ($duty) => $duty->event->starts_at)
            ->first();
        $servedThisYear = \App\Models\DutyAssignment::query()
            ->where('user_id', $user->id)
            ->where('status', \App\Enums\DutyStatus::Accepted)
            ->whereHas('event', fn ($q) => $q->where('ends_at', '<', now())->where('starts_at', '>=', now()->timezone($tz)->startOfYear()))
            ->count();
    }
    $saved = match (session('status')) {
        'profile-updated' => __('terms.profile_page.saved_details'),
        'email-change-sent' => __('security.email_change.sent', ['email' => \App\Support\MaskedEmail::mask((string) $user->pending_email)]),
        'email-change-cancelled' => __('security.email_change.cancelled'),
        'password-updated' => __('terms.profile_page.saved_password'),
        'password-updated-kept' => __('terms.profile_page.saved_password_kept'),
        'notifications-updated' => __('terms.profile_page.saved_emails'),
        'verification-link-sent' => __('A new verification link has been sent to your email address.'),
        'photo-updated' => __('terms.profile_page.saved_photo'),
        'photo-removed' => __('terms.profile_page.removed_photo'),
        'device-signed-out' => __('terms.devices.signed_out_one'),
        'devices-signed-out' => __('terms.devices.signed_out_others'),
        default => null,
    };
    $hasErrors = $errors->any() || $errors->updatePassword->any() || $errors->photo->any();
@endphp

<x-account-page :title="__('Profile')" :sub="__('terms.profile_page.lead')">
    @if ($saved)
        <x-account-flash>{{ $saved }}</x-account-flash>
    @elseif ($hasErrors)
        <x-account-flash error>{{ __('terms.account.check_boxes') }}</x-account-flash>
    @endif

    <div class="mh-cols mh-cols-start">
        {{-- Who you are: photo, name, role and branch, then the dates. The photo form opens under it. --}}
        <section data-enter data-profile-header aria-labelledby="account-summary-heading" class="ov-card mh-navy ac-me">
            <h2 id="account-summary-heading" class="sr-only">{{ __('Account summary') }}</h2>
            @if ($photoUrl)
                <img data-profile-photo-img src="{{ $photoUrl }}" alt="" width="112" height="112" class="ac-initials ac-photo">
            @else
                <span aria-hidden="true" class="ac-initials">{{ \App\Support\Initials::of($user->name) }}</span>
            @endif
            <p class="ac-me-name">{{ $user->name }}</p>
            <p class="ac-me-role"><span class="sr-only">{{ __('terms.profile_page.roles') }}: </span>@forelse ($roles as $role)<span data-role-chip>{{ $role }}</span>@if (! $loop->last), @endif @empty — @endforelse · <span class="sr-only">{{ __('terms.profile_page.branch') }}: </span><span data-profile-branch>{{ $user->branch?->name ?? __('terms.profile_page.no_branch') }}</span></p>

            @unless ($isAdmin)
                <dl class="ac-me-numbers">
                    <div data-profile-served>
                        <dt>{{ __('terms.profile_page.served_this_year') }}</dt>
                        <dd aria-label="{{ trans_choice('terms.profile_page.served_count', $servedThisYear, ['count' => $servedThisYear]) }}">{{ $servedThisYear }}</dd>
                    </div>
                    <div>
                        <dt>{{ __('terms.profile_page.skills_heading') }}</dt>
                        <dd>{{ $skills->count() }}</dd>
                    </div>
                </dl>
            @endunless

            <dl class="ac-facts">
                <div>
                    <dt>{{ __('terms.profile_page.member_since') }}</dt>
                    <dd data-profile-since>{{ $user->created_at?->timezone($tz)->format('M j, Y') ?? '—' }}</dd>
                </div>
                <div>
                    <dt>{{ __('terms.profile_page.last_sign_in') }}</dt>
                    <dd data-profile-last-sign-in>{{ $user->last_seen_at?->timezone($tz)->format('M j, Y · g:i A') ?? __('terms.profile_page.not_yet') }}</dd>
                </div>
            </dl>

            {{-- Own photo: jpg, png or webp. It is cut to a small square. --}}
            <x-edit-row id="photo" hash="photo" :saved="in_array(session('status'), ['photo-updated', 'photo-removed'], true)" class="ac-edit-plain" :label="__('terms.profile_page.photo')" :action="$photoUrl ? __('terms.profile_page.photo_change') : __('terms.profile_page.photo_add')" :open="$errors->photo->any()">
                <form method="POST" action="{{ route('profile.photo.update') }}" enctype="multipart/form-data" class="ac-form" data-submit-guard data-profile-photo-form>
                    @csrf
                    <x-account-field id="photo-file" name="photo" type="file" :label="$photoUrl ? __('terms.profile_page.photo_change') : __('terms.profile_page.photo_add')"
                        :hint="__('terms.profile_page.photo_hint')" :messages="$errors->getBag('photo')->get('photo')" accept="image/jpeg,image/png,image/webp" required />
                    <div class="mh-actions"><x-account-save :saving="__('terms.profile_page.photo_saving')">{{ __('terms.profile_page.photo_save') }}</x-account-save></div>
                </form>
                @if ($photoUrl)
                    <form method="POST" action="{{ route('profile.photo.destroy') }}" class="ac-form" data-submit-guard data-profile-photo-remove>
                        @csrf
                        @method('DELETE')
                        <div class="mh-actions"><x-account-save :main="false" :saving="__('terms.profile_page.photo_removing')">{{ __('terms.profile_page.photo_remove') }}</x-account-save></div>
                    </form>
                @endif
            </x-edit-row>
        </section>

        <div class="mh-main">
            {{-- One line per detail; Edit opens its form. Wrong entries open their form again. --}}
            <section data-enter aria-labelledby="details-heading" class="ov-card">
                @include('profile.partials.update-profile-information-form')
                @include('profile.partials.update-password-form')
                @include('settings.partials.contact')
                @include('settings.partials.facebook')
            </section>

            @if ($isAdmin)
            {{-- Admins: the branch they run, in place of skills. --}}
            <section data-enter data-profile-branch-card aria-labelledby="profile-branch-heading" class="ov-card">
                <div class="ov-card-head">
                    <h2 id="profile-branch-heading" class="ov-title">{{ __('terms.profile_page.branch_heading') }}</h2>
                </div>
                <p class="ov-row-title" data-profile-runs>
                    {{ $user->hasRole('super-admin') ? __('terms.profile_page.all_branches') : ($user->branch?->name ?? __('terms.profile_page.no_branch')) }}
                </p>
                <p class="ov-note">{{ $user->hasRole('super-admin') ? __('terms.profile_page.super_admin_note') : __('terms.profile_page.branch_admin_note') }}</p>
            </section>
            @else
            {{-- Skills: existing training records only (read-only here). --}}
            <section data-enter aria-labelledby="profile-skills-heading" class="ov-card">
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
                                <div class="ov-row-text"><p class="ov-row-title">{{ $row['skill']->name }}</p></div>
                                <span class="ov-status {{ $look }}">{{ svg($icon, '', ['aria-hidden' => 'true']) }}<span class="sr-only">{{ __('Level') }}: </span>{{ $row['level']->label() }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            {{-- Members: their next accepted duty. My schedule has the full list. --}}
            <section data-enter data-profile-duties aria-labelledby="profile-duties-heading" class="ov-card">
                <div class="ov-card-head">
                    <h2 id="profile-duties-heading" class="ov-title">{{ __('terms.profile_page.duties_heading') }}</h2>
                    <a href="{{ route('member.page', 'duties') }}#duties-heading" class="ov-link">{{ __('terms.profile_page.see_duties') }}</a>
                </div>
                <div data-profile-next-duty>
                    @if ($nextDuty)
                        @php($start = $nextDuty->event->starts_at->copy()->timezone($tz))
                        <div class="mh-service">
                            <x-duty-date :at="$start" />
                            <div class="ov-row-text">
                                <p class="ov-row-title">{{ $nextDuty->event->name }} · {{ $nextDuty->dutyRole->name }}</p>
                                <p class="ov-row-hint">{{ $start->format('D, M j · g:i A') }}@if ($nextDuty->event->branch) · {{ $nextDuty->event->branch->name }}@endif</p>
                            </div>
                        </div>
                    @else
                        <p class="ov-empty">{{ __('terms.profile_page.no_next_duty') }}</p>
                    @endif
                </div>
            </section>
            @endif

            <section data-enter aria-labelledby="emails-heading" class="ov-card">
                @include('profile.partials.update-notifications-form')
            </section>

            @if (\App\Services\SignedInDevices::enabled() && ! \App\Support\SignInAs::active())
                <section data-enter id="devices" data-profile-devices aria-labelledby="devices-heading" class="ov-card">
                    @include('profile.partials.signed-in-devices')
                </section>
            @endif

            @if ($user->canSelfDelete())
                <section data-enter aria-labelledby="delete-heading" class="ov-card">
                    @include('profile.partials.delete-user-form')
                </section>
            @endif
        </div>
    </div>
</x-account-page>
