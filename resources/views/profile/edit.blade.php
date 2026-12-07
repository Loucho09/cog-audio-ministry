{{-- Profile, V14 look (brain/Decisions/app-redesign-v14-mix.md).
     Phone: one column (header, skills, then each form as its own card). Tablet (md): forms two per row.
     PC (lg): header + skills on the left, forms on the right. Every form keeps its fields, routes and messages. --}}
@php
    $words = preg_split('/\s+/', trim($user->name)) ?: [];
    $initials = mb_strtoupper(mb_substr($words[0] ?? '', 0, 1).(count($words) > 1 ? mb_substr(end($words), 0, 1) : ''));
    $roles = $user->getRoleNames()->map(fn ($role) => \Illuminate\Support\Str::headline($role));
    // The training module's own read method (latest record per skill), the same one the dashboard uses.
    $skills = app(\App\Services\TrainingRecordService::class)->currentSkills($user);
    $chip = 'inline-flex min-h-7 items-center rounded-full border px-3 py-1 font-mono text-xs font-medium uppercase tracking-[0.08em]';
@endphp

<x-app-layout :title="__('Profile')">
    <div class="mx-auto min-w-0 max-w-6xl">
        <header data-enter class="mb-5 sm:mb-6">
            <h1 class="text-[1.75rem] font-bold leading-tight tracking-[-0.01em] text-text sm:text-4xl">{{ __('Profile') }}</h1>
            <p class="mt-1.5 max-w-2xl text-[0.9375rem] text-body sm:text-base">{{ __('terms.profile_page.lead') }}</p>
        </header>

        <div class="grid gap-4 sm:gap-5 lg:grid-cols-[20rem_minmax(0,1fr)] lg:items-start lg:gap-6">
            <div class="grid min-w-0 gap-4 sm:gap-5 md:grid-cols-2 lg:grid-cols-1">
                {{-- Header card: who you are --}}
                <x-card look="app" data-enter data-profile-header>
                    <section aria-labelledby="account-summary-heading" class="min-w-0">
                        <h2 id="account-summary-heading" class="sr-only">{{ __('Account summary') }}</h2>
                        <div class="flex items-center gap-4">
                            <span aria-hidden="true" class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-text font-mono text-xl font-semibold text-background">{{ $initials }}</span>
                            <div class="min-w-0">
                                <p class="break-words text-xl font-bold leading-tight text-text">{{ $user->name }}</p>
                                <p class="mt-1 truncate font-mono text-sm text-body">{{ $user->email }}</p>
                            </div>
                        </div>
                        <dl class="mt-5 space-y-3 border-t border-border pt-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <dt class="t-label text-muted">{{ __('terms.profile_page.branch') }}</dt>
                                <dd class="text-base font-semibold text-text" data-profile-branch>{{ $user->branch?->name ?? __('terms.profile_page.no_branch') }}</dd>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <dt class="t-label text-muted">{{ __('terms.profile_page.roles') }}</dt>
                                <dd>
                                    @if ($roles->isEmpty())
                                        <span class="text-base text-body">—</span>
                                    @else
                                        <ul class="flex flex-wrap justify-end gap-2" role="list">
                                            @foreach ($roles as $role)
                                                <li data-role-chip class="{{ $chip }} border-border bg-text/5 text-text">{{ $role }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </dd>
                            </div>
                        </dl>
                    </section>
                </x-card>

                {{-- Skills: existing training records only (read-only here) --}}
                <x-card look="app" data-enter>
                    <section aria-labelledby="profile-skills-heading" class="min-w-0">
                        <p class="t-label text-muted">{{ __('terms.profile_page.skills_label') }}</p>
                        <h2 id="profile-skills-heading" class="mt-2 text-lg font-semibold text-text">{{ __('terms.profile_page.skills_heading') }}</h2>
                        @if ($skills->isEmpty())
                            <p class="mt-2 text-sm text-body">{{ __('terms.profile_page.skills_empty') }}</p>
                        @else
                            <ul class="mt-3 flex flex-wrap gap-2" role="list" data-skill-chips>
                                @foreach ($skills as $row)
                                    <li @class([
                                        'inline-flex min-h-9 max-w-full items-center gap-2 rounded-full border px-3 py-1.5 text-sm',
                                        'border-signal bg-signal/10 text-text' => $row['level']->value === 'solo',
                                        'border-border bg-surface text-text' => $row['level']->value !== 'solo',
                                    ])>
                                        <span class="min-w-0 truncate font-semibold">{{ $row['skill']->name }}</span>
                                        <span class="shrink-0 font-mono text-[0.6875rem] uppercase tracking-[0.06em] text-body"><span class="sr-only">{{ __('Level') }}: </span>{{ $row['level']->label() }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </section>
                </x-card>
            </div>

            {{-- Forms: each its own card --}}
            <div class="grid min-w-0 gap-4 sm:gap-5 md:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                <x-card look="app" data-enter>
                    @include('profile.partials.update-profile-information-form')
                </x-card>

                <x-card look="app" data-enter>
                    @include('profile.partials.update-password-form')
                </x-card>

                <x-card look="app" data-enter>
                    @include('profile.partials.update-notifications-form')
                </x-card>

                @if ($user->canSelfDelete())
                    <x-card look="app" data-enter>
                        @include('profile.partials.delete-user-form')
                    </x-card>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
