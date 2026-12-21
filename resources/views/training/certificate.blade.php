{{-- Training certificate (TrainingController@certificate). The signed-in member's own only.
     $certificate = TrainingCertificate|null (issued or revoked); $eligibility = TrainingCertificates::eligibility() when there is none.
     No certificate: the checklist of the four steps. Issued: the sheet + one main action (Print / save as PDF).
     Phone: one column, sheet stacks. Tablet/PC: sheet laid out like a landscape page. Print: only the sheet, black on white,
     landscape (A4 or Letter, whatever the printer uses). --}}
@push('head')
    @vite('resources/css/member-home.css')
    <style>
        @media print {
            /* Print only the sheet. Black on white on purpose (not the app theme), like the gear stickers and join poster. */
            @page { size: landscape; margin: 12mm; }
            html, body { background: #fff !important; }
            body { height: 100vh; overflow: hidden; }
            body * { visibility: hidden !important; }
            /* Entrance motion and wrappers must not offset or fade the sheet on paper. */
            [data-enter] { opacity: 1 !important; transform: none !important; }
            body :has(> .cert-sheet), body :has(.cert-sheet) { position: static !important; transform: none !important; }
            body .cert-sheet, body .cert-sheet * { visibility: visible !important; color: #000 !important; border-color: #000 !important; }
            body .cert-sheet { position: absolute; left: 0; top: 0; width: 100%; margin: 0; background: #fff !important; break-inside: avoid; }
        }
    </style>
@endpush

<x-app-layout :title="__('training.certificate.title')">
    <div class="ov mh" data-training-certificate-page>
        <header data-enter class="cog-head">
            <div class="cog-head-main">
                <p class="cog-page-kicker mh-caps">{{ __('training.kicker') }}</p>
                <h1 class="cog-head-title">{{ __('training.certificate.title') }}</h1>
                <p class="cog-head-sub">{{ __('training.certificate.lead') }}</p>
                <p class="mt-2">
                    <a href="{{ route('training.index') }}" class="ov-link inline-flex min-h-11 items-center gap-1"><x-tabler-icon name="chevron-left" class="h-4 w-4" />{{ __('training.certificate.back') }}</a>
                </p>
            </div>
        </header>

        @if ($certificate === null)
            {{-- What is still needed. --}}
            @php
                $steps = [
                    ['key' => 'orientation', 'done' => $eligibility['orientation_passed'], 'label' => __('training.certificate.step_orientation')],
                    ['key' => 'lessons', 'done' => $eligibility['lessons_total'] > 0 && $eligibility['lessons_done'] >= $eligibility['lessons_total'], 'label' => __('training.certificate.step_lessons', ['done' => $eligibility['lessons_done'], 'total' => $eligibility['lessons_total']])],
                    ['key' => 'quizzes', 'done' => $eligibility['lessons_total'] > 0 && $eligibility['quizzes_passed'] >= $eligibility['lessons_total'], 'label' => __('training.certificate.step_quizzes', ['done' => $eligibility['quizzes_passed'], 'total' => $eligibility['lessons_total']])],
                    ['key' => 'practical', 'done' => $eligibility['practical_confirmed'], 'label' => __('training.certificate.step_practical'), 'note' => __('training.certificate.step_practical_note')],
                ];
            @endphp
            <section data-enter aria-labelledby="needed-heading" data-certificate-checklist class="ov-card">
                <div class="ov-card-head">
                    <h2 id="needed-heading" class="ov-title">{{ __('training.certificate.needed_title') }}</h2>
                </div>
                <p class="ov-note">{{ $eligibility['lessons_total'] === 0 ? __('training.certificate.no_lessons') : __('training.certificate.needed_note') }}</p>
                <ol class="mt-3 grid gap-2">
                    @foreach ($steps as $step)
                        <li data-certificate-step="{{ $step['key'] }}" data-done="{{ $step['done'] ? 'yes' : 'no' }}" class="flex items-start gap-3 rounded-console border border-border p-3">
                            <x-tabler-icon :name="$step['done'] ? 'circle-check' : 'clock'" @class(['mt-0.5 h-5 w-5 shrink-0', 'text-primary-dark dark:text-primary' => $step['done'], 'text-muted' => ! $step['done']]) />
                            <span class="flex min-w-0 flex-col">
                                <span class="font-medium text-text">{{ $step['label'] }}</span>
                                @if (! $step['done'] && isset($step['note']))
                                    <span class="text-sm text-muted">{{ $step['note'] }}</span>
                                @endif
                                <span class="t-label mt-1 text-muted">{{ $step['done'] ? __('training.certificate.done') : __('training.certificate.not_done') }}</span>
                            </span>
                        </li>
                    @endforeach
                </ol>
                @unless ($eligibility['quizzes_passed'] >= $eligibility['lessons_total'] && $eligibility['orientation_passed'])
                    <a href="{{ $continueUrl }}" class="ov-btn mt-4">{{ __('training.certificate.continue') }}</a>
                @endunless
            </section>
        @elseif ($certificate->isRevoked())
            <section data-enter aria-labelledby="revoked-heading" data-certificate-revoked class="ov-card">
                <h2 id="revoked-heading" class="ov-title">{{ __('training.certificate.revoked_title') }}</h2>
                <p class="ov-note">{{ __('training.certificate.revoked_note') }}</p>
            </section>
        @else
            @php $verifyUrl = route('certificates.verify', $certificate->code); @endphp
            <section data-enter class="ov-card" aria-label="{{ __('training.certificate.print') }}">
                <p class="ov-note">{{ __('training.certificate.print_note') }}</p>
                <button type="button" onclick="window.print()" class="ov-btn mt-3" data-certificate-print>{{ __('training.certificate.print') }}</button>
            </section>

            {{-- The sheet. Snapshot fields only (name, branch, lesson count were saved when it was issued). --}}
            <article data-certificate-sheet aria-labelledby="sheet-heading" class="cert-sheet ov-card !p-6 sm:!p-10">
                <div class="flex items-center gap-3 border-b border-border pb-4">
                    <x-site.logo />
                    <div class="min-w-0 leading-tight">
                        <p class="font-bold text-text">{{ config('ministry.name') }}</p>
                        <p class="text-sm text-muted">{{ config('ministry.subheader') }}</p>
                    </div>
                    <p class="t-label ml-auto hidden text-muted sm:block">{{ __('training.certificate.kicker') }}</p>
                </div>

                <h2 id="sheet-heading" class="mt-6 text-2xl font-semibold tracking-tight text-text sm:text-3xl">{{ __('training.certificate.heading') }}</h2>
                <p class="mt-4 text-muted">{{ __('training.certificate.certifies') }}</p>
                <p class="mt-1 text-3xl font-bold tracking-tight text-text sm:text-4xl" data-certificate-name>{{ $certificate->member_name }}</p>

                <p class="mt-5 max-w-3xl text-text" data-certificate-statement>{{ __('training.certificate.statement', ['name' => $certificate->member_name, 'count' => $certificate->lessons_count]) }}</p>

                <dl class="mt-6 grid gap-4 border-t border-border pt-4 sm:grid-cols-3">
                    <div>
                        <dt class="t-label text-muted">{{ __('training.certificate.branch') }}</dt>
                        <dd class="text-text">{{ $certificate->branch_name ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="t-label text-muted">{{ __('training.certificate.issued') }}</dt>
                        <dd class="font-mono text-text">{{ $certificate->issued_at->translatedFormat('F j, Y') }}</dd>
                    </div>
                    <div>
                        <dt class="t-label text-muted">{{ __('training.certificate.code') }}</dt>
                        <dd class="font-mono text-text" data-certificate-code>{{ $certificate->displayCode() }}</dd>
                    </div>
                </dl>
                <p class="mt-4 text-sm text-muted">
                    {{ __('training.certificate.verify_at') }}
                    <span class="font-mono break-all text-text" data-certificate-verify-url>{{ $verifyUrl }}</span>
                </p>
            </article>
        @endif
    </div>
</x-app-layout>
