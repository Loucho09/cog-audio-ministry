{{-- Public certificate check (VerifyCertificateController). $result = TrainingCertificates::verify(): status + only the
     printed fields (name, branch, issued date, lesson count). Unknown and malformed codes show the same "not found". --}}
<x-guest-layout :title="__('training.verify.title')">
    <div aria-live="polite" data-verify-status="{{ $result['status'] }}">
        @if ($result['status'] === 'not_found')
            <p class="t-label text-muted">{{ __('training.verify.title') }}</p>
            <h2 class="mt-1 text-xl font-semibold text-text">{{ __('training.verify.not_found') }}</h2>
            <p class="mt-2 text-text/80">{{ __('training.verify.not_found_note') }}</p>
        @else
            <p @class([
                't-label inline-flex items-center gap-2 rounded-console border px-2 py-1',
                'border-primary text-primary-dark dark:text-primary' => $result['status'] === 'valid',
                'border-accent text-accent-text' => $result['status'] === 'revoked',
            ])>
                <x-tabler-icon :name="$result['status'] === 'valid' ? 'circle-check' : 'alert-circle'" class="h-4 w-4" />
                {{ __('training.verify.'.$result['status']) }}
            </p>
            @if ($result['status'] === 'revoked')
                <p class="mt-3 text-text">{{ __('training.verify.revoked_note') }}</p>
            @endif
            <dl class="mt-4 grid gap-3">
                <div>
                    <dt class="t-label text-muted">{{ __('training.verify.name') }}</dt>
                    <dd class="text-lg font-semibold text-text">{{ $result['name'] }}</dd>
                </div>
                @if (filled($result['branch']))
                    <div>
                        <dt class="t-label text-muted">{{ __('training.verify.branch') }}</dt>
                        <dd class="text-text">{{ $result['branch'] }}</dd>
                    </div>
                @endif
                <div>
                    <dt class="t-label text-muted">{{ __('training.verify.issued') }}</dt>
                    <dd class="font-mono text-text">{{ $result['issued_at']->translatedFormat('F j, Y') }}</dd>
                </div>
                <div>
                    <dt class="t-label text-muted">{{ __('training.verify.lessons') }}</dt>
                    <dd class="font-mono text-text">{{ $result['lessons_count'] }}</dd>
                </div>
            </dl>
            @if ($result['status'] === 'valid')
                <p class="mt-4 text-sm text-text/80">{{ __('training.verify.meaning') }}</p>
            @endif
        @endif
    </div>
</x-guest-layout>
