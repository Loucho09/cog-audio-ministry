<x-app-layout :title="__('Dashboard')" :bell="false" :wide="true">
    <x-auth-session-status class="mb-4" :status="session('status')" />

    @php
        $card = 'rounded-console border border-text/15 bg-surface p-5 sm:p-8';
    @endphp

    {{-- Design B member home, one set of partials for every size. Phone: single column + fixed bottom menu (bottom padding keeps it off the content).
         Tablet (md): icon rail on the left, 2 columns (This week | Gear + announcements). PC (lg+): sidebar with words, 2 columns (wider left). --}}
    <div class="pb-[calc(6rem+env(safe-area-inset-bottom))] md:grid md:grid-cols-[6rem_minmax(0,1fr)] md:items-start md:gap-6 md:pb-0 lg:grid-cols-[15rem_minmax(0,1fr)] lg:gap-8">
        @include('partials.member-b.sidebar')

        <div class="min-w-0 space-y-6 sm:space-y-8">
            <div class="flex flex-col gap-[1.125rem] md:gap-6">
                @include('partials.member-b.header')
                @if (session('error'))
                    <p role="alert" class="rounded-console border border-accent-text/40 bg-accent/10 px-3 py-2 text-sm text-accent-text">{{ session('error') }}</p>
                @endif
                @include('partials.member-b.pinned')

                <div class="flex flex-col gap-[1.125rem] md:grid md:grid-cols-2 md:items-start md:gap-6 lg:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)]">
                    <div class="md:col-span-2 lg:col-span-1 lg:col-start-1 lg:row-start-1">
                        @include('partials.member-b.todo')
                    </div>
                    <div class="md:col-start-1 md:row-start-2 lg:col-start-1 lg:row-start-2">
                        @include('partials.member-b.week')
                    </div>
                    <div class="flex flex-col gap-[1.125rem] md:col-start-2 md:row-start-2 md:gap-6 lg:col-start-2 lg:row-span-2 lg:row-start-1">
                        @include('partials.member-b.gear')
                        @include('partials.member-b.updates')
                        @include('partials.member-b.announcements')
                    </div>
                </div>
            </div>

            @if ($needsReply->isNotEmpty())
                <section data-reveal aria-labelledby="reply-heading">
                    <h2 id="reply-heading" class="text-lg font-semibold text-text">{{ __('Needs your reply') }}</h2>
                    <p class="mt-1 text-sm text-text/70">{{ __('Please let your admin know if you can serve.') }}</p>
                    <ul class="mt-4 space-y-4">
                        @foreach ($needsReply as $duty)
                            <li><x-duty-card :duty="$duty" :first="$loop->first" :cover-people="$coverPeople[$duty->id] ?? collect()" /></li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <section data-reveal aria-labelledby="duties-heading" class="{{ $card }}">
                <h2 id="duties-heading" class="text-lg font-semibold text-text">{{ __('My upcoming duties') }}</h2>

                @if ($duties->isEmpty())
                    <p class="mt-3 text-sm text-text/70">{{ __('No duties yet. Your branch admin will assign you.') }}</p>
                @else
                    @if ($upcomingDuties->isEmpty())
                        <p class="mt-3 text-sm text-text/70">{{ $needsReply->isNotEmpty() ? __('Once you accept a duty above, it will show here.') : __('Duties you accept will show up here.') }}</p>
                    @else
                        <ul class="mt-4 divide-y divide-text/10">
                            @foreach ($upcomingDuties->take(5) as $duty)
                                <li class="py-4 first:pt-0 last:pb-0"><x-duty-row :duty="$duty" :cover-people="$coverPeople[$duty->id] ?? null" /></li>
                            @endforeach
                        </ul>
                        @if ($upcomingDuties->count() > 5)
                            <details class="group mt-4 border-t border-text/10">
                                <summary class="flex min-h-11 cursor-pointer items-center text-sm font-medium text-primary-dark dark:text-primary underline-offset-2 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark">
                                    <span class="group-open:hidden">{{ __('Show all (:count)', ['count' => $upcomingDuties->count()]) }}</span>
                                    <span class="hidden group-open:inline">{{ __('Show fewer') }}</span>
                                </summary>
                                <ul class="divide-y divide-text/10">
                                    @foreach ($upcomingDuties->slice(5) as $duty)
                                        <li class="py-4 last:pb-0"><x-duty-row :duty="$duty" :cover-people="$coverPeople[$duty->id] ?? null" /></li>
                                    @endforeach
                                </ul>
                            </details>
                        @endif
                    @endif

                    @if ($declinedDuties->isNotEmpty())
                        <details class="mt-4 border-t border-text/10">
                            <summary class="flex min-h-11 cursor-pointer items-center text-sm font-medium text-text/70 hover:text-text focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark">
                                {{ __('Declined (:count)', ['count' => $declinedDuties->count()]) }}
                            </summary>
                            <ul class="divide-y divide-text/10">
                                @foreach ($declinedDuties as $duty)
                                    <li class="py-4 last:pb-0"><x-duty-row :duty="$duty" :cover-people="$coverPeople[$duty->id] ?? null" /></li>
                                @endforeach
                            </ul>
                        </details>
                    @endif
                @endif
            </section>

            @include('partials.dashboard-training', ['card' => $card, 'trainingSkills' => $trainingSkills])

            <div class="grid items-start gap-6 sm:gap-8 xl:grid-cols-2">
                <section data-reveal id="covers" aria-labelledby="swaps-heading" class="{{ $card }} scroll-mt-20">
                    <h2 id="swaps-heading" class="text-lg font-semibold text-text">{{ __('Can you cover?') }}</h2>
                    <p class="mt-1 text-sm text-text/70">{{ __('A teammate cannot serve and needs someone to cover their duty.') }}</p>

                    @if ($claimedSwaps->isNotEmpty())
                        <ul class="mt-4 space-y-2">
                            @foreach ($claimedSwaps as $claimedSwap)
                                <li class="rounded-console border border-primary/30 bg-primary/5 px-3 py-2 text-sm text-text">
                                    {{ __('You offered to cover :role at :event, :when. Waiting for your admin.', [
                                        'role' => $claimedSwap->assignment->dutyRole->name,
                                        'event' => $claimedSwap->assignment->event->name,
                                        'when' => $claimedSwap->assignment->event->starts_at->timezone(config('app.timezone'))->format('D, M j · g:i A'),
                                    ]) }}
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @if ($openSwaps->isEmpty())
                        <p class="mt-3 text-sm text-text/70">{{ __('No one needs a cover right now.') }}</p>
                    @else
                        <ul class="mt-4 divide-y divide-text/10">
                            @foreach ($openSwaps as $openSwap)
                                @php $swapEvent = $openSwap->assignment->event; @endphp
                                <li class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3 py-4 first:pt-0 last:pb-0">
                                    <div class="min-w-0">
                                        <p class="break-words font-medium text-text">
                                            {{ $swapEvent->name }}
                                            <span class="ms-2 rounded-console bg-text/10 px-2 py-0.5 text-xs font-medium text-text">{{ __($swapEvent->block()->label()) }}</span>
                                        </p>
                                        <p class="mt-1 text-sm text-text/70">
                                            <time datetime="{{ $swapEvent->starts_at->toIso8601String() }}">{{ $swapEvent->starts_at->timezone(config('app.timezone'))->format('D, M j · g:i A') }}</time>
                                        </p>
                                        <p class="mt-0.5 break-words text-sm text-text/70">{{ $openSwap->assignment->dutyRole->name }} &middot; {{ __('asked by :name', ['name' => $openSwap->offeredBy->name]) }}</p>
                                    </div>
                                    <form method="POST" action="{{ route('swaps.claim', $openSwap) }}" data-submit-guard>
                                        @csrf
                                        <x-primary-button :loading-text="__('Saving…')" aria-label="{{ __('I can cover: :event', ['event' => $swapEvent->name]) }}">{{ __('I can cover') }}</x-primary-button>
                                    </form>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                @can('create', \App\Models\MemberUnavailability::class)
                    <section data-reveal data-reveal-delay="80" id="availability" aria-labelledby="availability-heading" class="{{ $card }} scroll-mt-20">
                        <h2 id="availability-heading" class="text-lg font-semibold text-text">{{ __('terms.things.cant_serve') }}</h2>
                        <p class="mt-1 text-sm text-text/70">
                            {{ __("Let your admin know when you can't serve. AM = before :time, PM = :time and later.", ['time' => \Illuminate\Support\Carbon::createFromFormat('H:i', config('ministry.duty_pm_starts_at'))->format('g:i A')]) }}
                        </p>

                        @if (session('availability_error'))
                            <p role="alert" class="mt-3 rounded-console border border-accent-text/40 bg-accent/10 px-3 py-2 text-sm text-accent-text">{{ session('availability_error') }}</p>
                        @endif
                        {{-- Date, part and note errors show under their own field; anything else (e.g. a tampered cover form) still shows here. --}}
                        @php $otherErrors = collect($errors->getMessages())->except(['date', 'part', 'note'])->flatten(); @endphp
                        @if ($otherErrors->isNotEmpty())
                            <ul role="alert" class="mt-3 list-inside list-disc rounded-console border border-accent-text/40 bg-accent/10 px-3 py-2 text-sm text-accent-text">
                                @foreach ($otherErrors as $message)
                                    <li>{{ $message }}</li>
                                @endforeach
                            </ul>
                        @endif

                        <form method="POST" action="{{ route('availability.store') }}" data-submit-guard class="mt-4 grid gap-4 sm:grid-cols-2">
                            @csrf
                            <div>
                                <label for="availability-date" class="block text-sm font-medium text-text">{{ __('Date') }}</label>
                                <input id="availability-date" name="date" type="date" required min="{{ now()->format('Y-m-d') }}" value="{{ old('date') }}" @error('date') aria-invalid="true" aria-describedby="availability-date-error" @enderror class="mt-1 block min-h-11 w-full appearance-none rounded-console border border-text/20 bg-background px-3 py-2 text-sm text-text focus:border-primary focus:ring-primary">
                                <x-input-error id="availability-date-error" role="alert" :messages="$errors->get('date')" class="mt-2" />
                            </div>
                            <div>
                                <label for="availability-part" class="block text-sm font-medium text-text">{{ __('Part of the day') }}</label>
                                <select id="availability-part" name="part" required @error('part') aria-invalid="true" aria-describedby="availability-part-error" @enderror class="mt-1 block min-h-11 w-full rounded-console border border-text/20 bg-background px-3 py-2 text-sm text-text focus:border-primary focus:ring-primary">
                                    @foreach (\App\Enums\AvailabilityPart::cases() as $part)
                                        <option value="{{ $part->value }}" @selected(old('part', 'whole_day') === $part->value)>{{ __($part->label()) }}</option>
                                    @endforeach
                                </select>
                                <x-input-error id="availability-part-error" role="alert" :messages="$errors->get('part')" class="mt-2" />
                            </div>
                            <div class="sm:col-span-2">
                                <label for="availability-note" class="block text-sm font-medium text-text">{{ __('Note (optional)') }}</label>
                                <input id="availability-note" name="note" type="text" maxlength="100" value="{{ old('note') }}" @error('note') aria-invalid="true" aria-describedby="availability-note-error" @enderror class="mt-1 block min-h-11 w-full rounded-console border border-text/20 bg-background px-3 py-2 text-sm text-text focus:border-primary focus:ring-primary">
                                <x-input-error id="availability-note-error" role="alert" :messages="$errors->get('note')" class="mt-2" />
                            </div>
                            <div class="sm:col-span-2">
                                <x-primary-button>{{ __('terms.things.add_cant_serve') }}</x-primary-button>
                            </div>
                        </form>

                        @if ($availability->isEmpty())
                            <p class="mt-6 text-sm text-text/70">{{ __('You have not marked any dates. You are open to be assigned.') }}</p>
                        @else
                            <ul class="mt-6 divide-y divide-text/10">
                                @foreach ($availability as $entry)
                                    <li class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 py-3 first:pt-0 last:pb-0">
                                        <div class="min-w-0">
                                            <p class="text-sm font-medium text-text">
                                                <time datetime="{{ $entry->date->toDateString() }}">{{ $entry->date->format('D, M j') }}</time>
                                                <span class="ms-2 rounded-console bg-text/10 px-2 py-0.5 text-xs font-medium text-text">{{ __($entry->part->label()) }}</span>
                                            </p>
                                            @if ($entry->note)
                                                <p class="mt-0.5 break-words text-sm text-text/70">{{ $entry->note }}</p>
                                            @endif
                                        </div>
                                        <form method="POST" action="{{ route('availability.destroy', $entry) }}" data-submit-guard onsubmit="return confirm(@js(__('Remove this date?')))">
                                            @csrf
                                            @method('DELETE')
                                            <x-secondary-button type="submit" aria-label="{{ __('Remove :date', ['date' => $entry->date->format('D, M j')]) }}">{{ __('Remove') }}</x-secondary-button>
                                        </form>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </section>
                @endcan
            </div>

            @php
                $serviceRows = collect($serviceGroups)->flatMap(fn ($group) => collect($group['occurrences'])->map(fn ($item) => $item + ['branch' => $group['branch'], 'is_own' => $group['is_own']]));
            @endphp

            <div class="grid items-start gap-6 sm:gap-8 xl:grid-cols-2">
                <section data-reveal aria-labelledby="services-heading" class="{{ $card }}">
                    <h2 id="services-heading" class="text-lg font-semibold text-text">{{ __('Upcoming services') }}</h2>

                    @if ($serviceRows->isEmpty())
                        <p class="mt-3 text-sm text-text/70">{{ __('No upcoming services are scheduled yet.') }}</p>
                    @else
                        <ul class="mt-3 divide-y divide-text/10 text-sm">
                            @foreach ($serviceRows->take(3) as $item)
                                @include('partials.dashboard-service-row', ['item' => $item])
                            @endforeach
                        </ul>
                        @if ($serviceRows->count() > 3)
                            <details class="group border-t border-text/10">
                                <summary class="flex min-h-11 cursor-pointer items-center text-sm font-medium text-primary-dark dark:text-primary underline-offset-2 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark">
                                    <span class="group-open:hidden">{{ __('Show all (:count)', ['count' => $serviceRows->count()]) }}</span>
                                    <span class="hidden group-open:inline">{{ __('Show fewer') }}</span>
                                </summary>
                                <ul class="divide-y divide-text/10 text-sm">
                                    @foreach ($serviceRows->slice(3) as $item)
                                        @include('partials.dashboard-service-row', ['item' => $item])
                                    @endforeach
                                </ul>
                            </details>
                        @endif
                    @endif
                </section>

                <section data-reveal data-reveal-delay="80" aria-labelledby="branch-heading" class="{{ $card }}">
                    <h2 id="branch-heading" class="text-lg font-semibold text-text">{{ __('Your branch') }}</h2>

                    @if ($branch)
                        @php $facebook = $branch->safeFacebookUrl(); @endphp
                        <p class="mt-3 text-base font-medium text-text">{{ $branch->name }}</p>

                        @if ($branch->address || $branch->contact_number || $branch->email || $facebook)
                            <dl class="mt-4 space-y-3 text-sm">
                                @if ($branch->address)
                                    <div>
                                        <dt class="font-medium text-text/70">{{ __('Address') }}</dt>
                                        <dd class="mt-0.5 text-text">{{ $branch->address }}</dd>
                                    </div>
                                @endif
                                @if ($branch->contact_number)
                                    <div>
                                        <dt class="font-medium text-text/70">{{ __('Contact') }}</dt>
                                        <dd class="mt-0.5 text-text">{{ $branch->contact_number }}</dd>
                                    </div>
                                @endif
                                @if ($branch->email)
                                    <div>
                                        <dt class="font-medium text-text/70">{{ __('Email') }}</dt>
                                        <dd class="mt-0.5 break-words text-text">{{ $branch->email }}</dd>
                                    </div>
                                @endif
                                @if ($facebook)
                                    <div>
                                        <dt class="font-medium text-text/70">{{ __('Facebook') }}</dt>
                                        <dd class="mt-0.5 break-words">
                                            <a href="{{ $facebook }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center text-primary-dark dark:text-primary underline underline-offset-2 hover:no-underline">{{ __('Visit our Facebook page') }}</a>
                                        </dd>
                                    </div>
                                @endif
                            </dl>
                        @else
                            <p class="mt-3 text-sm text-text/70">{{ __('Your branch has not added its details yet. Please check back soon.') }}</p>
                        @endif
                    @else
                        <p class="mt-3 text-sm text-text/70">{{ __('You are not assigned to a branch yet. Please ask your branch admin.') }}</p>
                    @endif
                </section>
            </div>

            <nav aria-labelledby="more-heading" class="{{ $card }}">
                <h2 id="more-heading" class="text-lg font-semibold text-text">{{ __('terms.home.more') }}</h2>
                <ul class="mt-3 flex flex-wrap gap-3">
                    <li><x-site.button :href="route('equipment.scanner')">{{ __('terms.todo.shortcut_gear') }}</x-site.button></li>
                    <li><x-site.button variant="secondary" href="#duties-heading">{{ __('terms.todo.shortcut_schedule') }}</x-site.button></li>
                    <li><x-site.button variant="secondary" :href="route('profile.edit')">{{ __('Edit profile') }}</x-site.button></li>
                    <li><x-site.button variant="secondary" :href="route('password.change')">{{ __('Change password') }}</x-site.button></li>
                    @if ($isAdmin)
                        <li><x-site.button variant="secondary" :href="filament()->getPanel('admin')->getUrl()">{{ __('Admin panel') }}</x-site.button></li>
                    @endif
                </ul>
            </nav>
        </div>
    </div>

    {{-- Phone bottom menu now comes from the app shell (x-bottom-tabs); partials/member-b/menu.blade.php is unused. --}}
</x-app-layout>
