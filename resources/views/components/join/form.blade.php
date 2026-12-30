@props([
    // true: the homepage modal, teleported to <body> (never inside an animated or contained section).
    // false: the /join page, an inline card with no overlay, history or scroll lock.
    'sheet' => true,
])

@aware(['branches' => null])

@php
    // Must be rendered inside <x-join.scope> (Alpine component joinForm, resources/js/join-form.js).
    $roleMeta = require resource_path('views/components/join/role-meta.php');
    $stepTitles = [1 => 'Where would you like to serve?', 2 => 'How can we reach you?', 3 => 'When are you free?'];
    $stepHelp = [1 => 'Pick one or more. You can change later.', 2 => 'So the team lead can message you.', 3 => 'Almost done. This helps us plan training.'];
    $experience = \App\Enums\JoinExperience::options();
    $branchList = $branches ?? \App\Support\JoinFormOptions::branches();
@endphp

@if ($sheet)
<template x-teleport="body">
@endif
<div x-ref="root" x-show="open" x-cloak class="join-sheet {{ $sheet ? 'join-root z-join-overlay' : '' }}">
    @if ($sheet)
        {{-- Overlay: tap closes (asks first when answers are filled in). --}}
        <div data-join-backdrop aria-hidden="true" class="join-backdrop" @click="requestClose()"></div>
    @endif

    <div
        id="join-form"
        x-ref="panel"
        @if ($sheet)
            role="dialog"
            aria-modal="true"
            tabindex="-1"
            class="join-panel z-join-sheet"
            :data-open="open ? 'true' : 'false'"
            data-lenis-prevent
            @keydown.tab="trapFocus($event)"
            @touchstart="dragStart($event)"
            @touchmove="dragMove($event)"
            @touchend="dragEnd()"
            @touchcancel="dragEnd()"
        @else
            class="join-card"
        @endif
        aria-labelledby="join-form-title"
    >
        @if ($sheet)
            {{-- Drag handle (phone sheet): swipe down more than 80px to close. Hidden from 640px. --}}
            <div data-drag-handle aria-hidden="true" class="js-handle"><span></span></div>
        @endif

        {{-- Header: step, title, helper line, close (sheet only), 3-part progress. --}}
        <div class="join-head" @if ($sheet) :inert="confirming" @endif>
            <div class="flex items-start justify-between gap-4">
                <p class="js-eyebrow" aria-live="polite">
                    <span x-show="!done">Step <span x-text="step"></span> of 3</span>
                    <span x-show="done" x-cloak>Application sent</span>
                </p>
                @if ($sheet)
                    <button type="button" data-close @click="requestClose()" class="js-x" aria-label="Close the application form">
                        <x-tabler-icon name="x" class="h-5 w-5" />
                    </button>
                @endif
            </div>
            <h2 id="join-form-title" class="js-title" x-text="done ? {{ \Illuminate\Support\Js::from(__('join.thanks_name')) }}.replace(':name', () => firstName) :({{ \Illuminate\Support\Js::from($stepTitles) }})[step]">{{ $stepTitles[1] }}</h2>
            <p class="js-helper" x-show="!done" x-text="({{ \Illuminate\Support\Js::from($stepHelp) }})[step]">{{ $stepHelp[1] }}</p>
            <div class="js-progress" x-show="!done" aria-hidden="true">
                @foreach ([1, 2, 3] as $n)
                    <span :data-on="step >= {{ $n }} ? 'true' : 'false'"></span>
                @endforeach
            </div>
        </div>

        <form x-ref="form" x-show="!done" @if ($sheet) :inert="confirming" @endif method="POST" action="{{ route('join.store') }}" @submit.prevent="submit()" novalidate class="join-form">
            @csrf
            <noscript><style>[x-cloak] { display: block !important; }</style></noscript>

            <div x-ref="body" data-lenis-prevent class="join-body">
                {{-- Honeypot: hidden from people and screen readers; bots tend to fill it. Never saved to the draft. --}}
                <div class="hidden" aria-hidden="true">
                    <label for="join-website">Leave this field empty</label>
                    <input type="hidden" name="ref" value="{{ \Illuminate\Support\Str::limit((string) old('ref', is_string(request('ref')) ? request('ref') : ''), 32, '') }}">
                    <input type="text" id="join-website" name="website" x-model="data.website" tabindex="-1" autocomplete="off">
                </div>

                {{-- Welcome back: a restored draft (or answers kept after Leave). Start over clears it. --}}
                <div x-show="resumed && !done && hasAnswers()" x-cloak data-join-resumed class="js-resume">
                    <span class="js-dot" aria-hidden="true"></span>
                    <p class="js-resume-text">{{ __('join.draft.welcome_back') }}</p>
                    <button type="button" data-join-start-over @click="startOver()" class="js-text-btn">{{ __('join.draft.start_over') }}</button>
                </div>

                {{-- STEP 1: roles (multi-select cards) --}}
                <div data-step="1" x-show="step === 1" x-cloak>
                    <div role="group" aria-labelledby="join-form-title" aria-describedby="join-err-roles" class="js-roles">
                        @foreach ($roleMeta as $value => $meta)
                            <label class="js-opt">
                                <input type="checkbox" name="roles[]" value="{{ $value }}" x-model="data.roles" @change="live('roles')" @checked(in_array($value, array_map('strval', (array) old('roles', array_filter([request('role')]))), true)) class="js-sr">
                                <span class="js-role">
                                    <span class="js-role-icon" aria-hidden="true"><x-tabler-icon name="{{ $meta['icon'] }}" class="h-5 w-5" /></span>
                                    <span class="min-w-0">
                                        <span class="js-role-title">{{ $meta['title'] }}</span>
                                        <span class="js-role-line">{{ $meta['line'] }}</span>
                                    </span>
                                    <span class="js-check" aria-hidden="true"><x-tabler-icon name="check" class="h-3.5 w-3.5" /></span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <p id="join-err-roles" x-show="error('roles')" x-text="error('roles')" class="js-error"></p>
                </div>

                {{-- STEP 2: name, mobile, email, church --}}
                <div data-step="2" x-show="step === 2" x-cloak class="space-y-5">
                    <div>
                        <label for="join-full_name" class="js-label">Full name</label>
                        <input type="text" id="join-full_name" name="full_name" x-model="data.full_name" value="{{ old('full_name') }}" maxlength="80" autocomplete="name" required aria-required="true" @blur="touch('full_name')" @input="live('full_name')" :aria-invalid="error('full_name') ? 'true' : 'false'" aria-describedby="join-err-full_name" placeholder="e.g. Juan Dela Cruz" class="js-input">
                        <p id="join-err-full_name" x-show="error('full_name')" x-text="error('full_name')" class="js-error"></p>
                    </div>

                    <div>
                        <label for="join-contact_number" class="js-label">Mobile number</label>
                        <div class="js-phone">
                            <span class="js-prefix">+63</span>
                            <input type="tel" inputmode="tel" id="join-contact_number" name="contact_number" value="{{ old('contact_number') }}" maxlength="16" autocomplete="tel-national" required aria-required="true" placeholder="e.g. 917 123 4567" :value="data.contact_number" @input="onPhone($event)" @blur="touch('contact_number')" :aria-invalid="error('contact_number') ? 'true' : 'false'" aria-describedby="join-hint-contact_number join-err-contact_number" class="js-phone-input">
                        </div>
                        <p id="join-hint-contact_number" x-show="!error('contact_number')" class="js-hint">We will text or Viber you here.</p>
                        <p id="join-err-contact_number" x-show="error('contact_number')" x-text="error('contact_number')" class="js-error"></p>
                    </div>

                    <div>
                        <label for="join-email" class="js-label">Email</label>
                        <input type="email" id="join-email" name="email" x-model="data.email" value="{{ old('email') }}" maxlength="255" autocomplete="email" inputmode="email" autocapitalize="off" spellcheck="false" required aria-required="true" @blur="touch('email')" @input="live('email')" :aria-invalid="error('email') ? 'true' : 'false'" aria-describedby="join-err-email" placeholder="e.g. name@email.com" class="js-input">
                        <p id="join-err-email" x-show="error('email')" x-text="error('email')" class="js-error"></p>
                    </div>

                    <div>
                        <label for="join-facebook_url" class="js-label">Facebook profile link</label>
                        <input type="url" id="join-facebook_url" name="facebook_url" x-model="data.facebook_url" value="{{ old('facebook_url') }}" maxlength="255" inputmode="url" autocapitalize="off" spellcheck="false" required aria-required="true" @blur="touch('facebook_url')" @input="live('facebook_url')" :aria-invalid="error('facebook_url') ? 'true' : 'false'" aria-describedby="join-hint-facebook_url join-err-facebook_url" placeholder="e.g. facebook.com/juan.delacruz" class="js-input">
                        <p id="join-hint-facebook_url" x-show="!error('facebook_url')" class="js-hint">So the team knows who you are. Open your profile in Facebook and copy its link.</p>
                        <p id="join-err-facebook_url" x-show="error('facebook_url')" x-text="error('facebook_url')" class="js-error"></p>
                    </div>

                    <div>
                        <label for="join-branch_id" class="js-label">Your church</label>
                        @if (empty($branchList))
                            {{-- No branches in the database (e.g. production not seeded): say so instead of an empty list. --}}
                            <p id="join-branch_id" role="status" class="js-hint">No churches available right now. Please check back soon.</p>
                        @else
                        <select id="join-branch_id" name="branch_id" x-model="data.branch_id" required aria-required="true" @change="touch('branch_id')" :aria-invalid="error('branch_id') ? 'true' : 'false'" aria-describedby="join-err-branch_id" class="js-input">
                            <option value="">Choose your church</option>
                            @foreach ($branchList as $branch)
                                <option value="{{ $branch['id'] }}" @selected((string) old('branch_id') === (string) $branch['id'])>{{ $branch['label'] }}</option>
                            @endforeach
                        </select>
                        @endif
                        <p id="join-err-branch_id" x-show="error('branch_id')" x-text="error('branch_id')" class="js-error"></p>
                    </div>
                </div>

                {{-- STEP 3: availability (services of the chosen church + special events), experience, note, consent --}}
                <div data-step="3" x-show="step === 3" x-cloak class="space-y-6">
                    <fieldset aria-describedby="join-err-availability">
                        <legend class="js-label">Pick all that work</legend>
                        <div class="js-chips">
                            <template x-for="service in visibleServices" :key="service.id">
                                <label class="js-opt">
                                    <input type="checkbox" name="available_services[]" :value="service.id" x-model="data.available_services" @change="live('availability')" class="js-sr">
                                    <span class="js-chip" x-text="service.label"></span>
                                </label>
                            </template>
                            <label class="js-opt">
                                <input type="checkbox" name="special_events" x-model="data.special_events" @change="live('availability')" class="js-sr">
                                <span class="js-chip">Special events</span>
                            </label>
                        </div>
                        <p id="join-err-availability" x-show="error('availability')" x-text="error('availability')" class="js-error"></p>
                    </fieldset>

                    {{-- Try-a-Sunday: optional visit to watch the team at one service before joining. --}}
                    <div data-join-visit x-show="visibleServices.length > 0">
                        <label for="join-visit_service_id" class="js-label">Want to visit first? <span class="js-muted-note">optional</span></label>
                        <select id="join-visit_service_id" name="visit_service_id" x-model="data.visit_service_id" @change="touch('visit_service_id')" :aria-invalid="error('visit_service_id') ? 'true' : 'false'" aria-describedby="join-hint-visit_service_id join-err-visit_service_id" class="js-input">
                            <option value="">No, I'm ready to join</option>
                            <template x-for="service in visibleServices" :key="service.id">
                                <option :value="String(service.id)" x-text="service.label" :selected="String(service.id) === data.visit_service_id"></option>
                            </template>
                        </select>
                        <p id="join-hint-visit_service_id" x-show="!error('visit_service_id')" class="js-hint">Pick a service to sit with the audio team and watch how it works. No experience needed.</p>
                        <p id="join-err-visit_service_id" x-show="error('visit_service_id')" x-text="error('visit_service_id')" class="js-error"></p>
                    </div>

                    <fieldset aria-describedby="join-err-experience">
                        <legend class="js-label">Your experience</legend>
                        <div class="js-chips">
                            @foreach ($experience as $value => $label)
                                <label class="js-opt">
                                    <input type="radio" name="experience" value="{{ $value }}" x-model="data.experience" @change="live('experience')" @checked(old('experience') === $value) class="js-sr">
                                    <span class="js-chip">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                        <p id="join-err-experience" x-show="error('experience')" x-text="error('experience')" class="js-error"></p>
                    </fieldset>

                    <div>
                        <label for="join-heard_from" class="js-label">How did you hear about us? <span class="js-muted-note">optional</span></label>
                        <select id="join-heard_from" name="heard_from" x-model="data.heard_from" class="js-input">
                            <option value="">Choose one</option>
                            @foreach (\App\Enums\HeardFrom::options() as $value => $label)
                                <option value="{{ $value }}" @selected(old('heard_from') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- "Who invited you?": optional. Hidden when an invite link already names the member (that link wins). --}}
                    <div data-join-inviter x-show="!hasInviteLink" class="relative">
                        <label for="join-inviter" class="js-label">Who invited you? <span class="js-muted-note">optional</span></label>
                        <input type="hidden" name="inviter_id" :value="data.inviter_id">
                        <input id="join-inviter" type="search" x-model="inviterQuery" @input="findInviters()" @keydown.escape="inviterResults = []" maxlength="60" autocomplete="off" placeholder="Type a member's name" role="combobox" aria-autocomplete="list" aria-controls="join-inviter-list" :aria-expanded="inviterResults.length > 0 ? 'true' : 'false'" class="js-input">
                        <ul id="join-inviter-list" role="listbox" x-show="inviterResults.length > 0" x-cloak class="js-input mt-1 space-y-1">
                            <template x-for="person in inviterResults" :key="person.id">
                                <li><button type="button" role="option" @click="pickInviter(person)" x-text="person.label" class="w-full text-left underline-offset-2 hover:underline"></button></li>
                            </template>
                        </ul>
                        <p x-show="inviterLabel" x-cloak class="js-muted-note mt-1">
                            <span x-text="'Invited by ' + inviterLabel"></span>
                            <button type="button" @click="clearInviter()" class="underline">Clear</button>
                        </p>
                    </div>
                    <p x-show="hasInviteLink" x-cloak data-join-invite-link class="js-muted-note">You came through a member's invite link. Thank you!</p>

                    <div>
                        <label for="join-message" class="js-label">Anything we should know? <span class="js-muted-note">optional</span></label>
                        <textarea id="join-message" name="message" x-model="data.message" rows="3" maxlength="500" placeholder="e.g. I play guitar, free after 3 PM" aria-describedby="join-err-message" :aria-invalid="error('message') ? 'true' : 'false'" class="js-input"></textarea>
                        <p id="join-err-message" x-show="error('message')" x-text="error('message')" class="js-error"></p>
                    </div>

                    <div>
                        <label class="js-consent">
                            <input type="checkbox" id="join-consent" name="consent" x-model="data.consent" @change="live('consent')" @checked(old('consent')) :aria-invalid="error('consent') ? 'true' : 'false'" aria-describedby="join-err-consent">
                            <span>I agree that the ministry may contact me about my application using these details.</span>
                        </label>
                        <p class="js-hint" data-join-legal>
                            Read our <a href="{{ route('privacy') }}" target="_blank" rel="noopener" class="underline">privacy notice</a>
                            and <a href="{{ route('terms') }}" target="_blank" rel="noopener" class="underline">terms of use</a>.
                        </p>
                        <p id="join-err-consent" x-show="error('consent')" x-text="error('consent')" class="js-error"></p>
                    </div>
                </div>

                <p x-show="formError" x-cloak x-text="formError" role="alert" class="js-form-error"></p>
            </div>

            {{-- Footer: sticky on the sheet. BACK 88px, CONTINUE flex 1 (48px). Disabled until the step is valid. --}}
            <div class="join-foot">
                <button type="button" data-join-back x-show="step > 1" x-cloak @click="back()" class="js-btn js-btn-ghost">&larr; BACK</button>
                <button type="submit" data-join-next :disabled="submitting || !stepValid(step)" :aria-busy="submitting ? 'true' : 'false'" class="js-btn js-btn-primary">
                    <span x-show="step < 3">CONTINUE &rarr;</span>
                    <span x-show="step === 3 && !submitting" x-cloak>SEND APPLICATION</span>
                    <span x-show="submitting" x-cloak>Sending&hellip;</span>
                </button>
            </div>
        </form>

        {{-- Success --}}
        <div x-show="done" x-cloak x-ref="success" @if ($sheet) :inert="confirming" @endif tabindex="-1" role="status" data-join-success class="js-done focus:outline-none">
            <div class="js-tick" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5" /></svg>
            </div>
            <p class="js-done-text">Your application is in. A team lead will message you on <strong x-text="phone"></strong> within 3 days.</p>
            <p class="js-label js-next-label">What happens next</p>
            <ol class="js-next">
                <li><b>01</b><span>Meet the head of the audio team after a service</span></li>
                <li><b>02</b><span>Shadow a volunteer for one Sunday</span></li>
                <li><b>03</b><span>Start serving with a buddy beside you</span></li>
            </ol>
            @if ($sheet)
                <button type="button" @click="close()" class="js-btn js-btn-primary mt-6 w-full">BACK TO SITE</button>
            @else
                <a href="{{ route('home') }}" class="js-btn js-btn-primary mt-6 w-full">BACK TO SITE</a>
            @endif
        </div>

        @if ($sheet)
            {{-- "Leave for now?": closing with answers filled in. Sits over the sheet only; a tap on the dim layer or Esc keeps going. --}}
            <div x-show="confirming" x-cloak data-join-confirm class="js-confirm-layer" @click.self="keepGoing()">
                <div
                    x-ref="confirm"
                    role="alertdialog"
                    aria-modal="true"
                    aria-labelledby="join-leave-title"
                    aria-describedby="join-leave-body"
                    class="js-confirm"
                >
                    <h3 id="join-leave-title" class="js-confirm-title">{{ __('join.leave.title') }}</h3>
                    <p id="join-leave-body" class="js-confirm-body">{{ __('join.leave.body') }}</p>
                    <div class="js-confirm-actions">
                        <button type="button" data-join-leave @click="leave()" class="js-btn js-btn-ghost">{{ __('join.leave.leave') }}</button>
                        <button type="button" x-ref="keepGoing" data-join-keep @click="keepGoing()" class="js-btn js-btn-primary">{{ __('join.leave.keep_going') }}</button>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
@if ($sheet)
</template>
@endif
