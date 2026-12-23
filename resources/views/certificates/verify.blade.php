{{-- Public certificate check (VerifyCertificateController). $result = TrainingCertificates::verify(): status + only the
     printed fields (name, branch, issued date, lesson count). Unknown and malformed codes show the same "not found". --}}
<x-guest-layout :title="__('training.verify.title')" :immersive="true">
    <h1 id="page-title" class="imm-login-h1">{{ __('training.verify.title') }}</h1>
    <div aria-live="polite" class="mt-5" data-verify-status="{{ $result['status'] }}">
        @if ($result['status'] === 'not_found')
            <h2 class="imm-login-h2">{{ __('training.verify.not_found') }}</h2>
            <p class="imm-login-lead">{{ __('training.verify.not_found_note') }}</p>
        @else
            <p @class(['imm-badge imm-mono', 'imm-badge-bad' => $result['status'] === 'revoked'])>
                <x-tabler-icon :name="$result['status'] === 'valid' ? 'circle-check' : 'alert-circle'" class="h-4 w-4" />
                {{ __('training.verify.'.$result['status']) }}
            </p>
            @if ($result['status'] === 'revoked')
                <p class="mt-3">{{ __('training.verify.revoked_note') }}</p>
            @endif
            <dl class="imm-facts">
                <div>
                    <dt class="imm-mono">{{ __('training.verify.name') }}</dt>
                    <dd class="text-lg font-semibold">{{ $result['name'] }}</dd>
                </div>
                @if (filled($result['branch']))
                    <div>
                        <dt class="imm-mono">{{ __('training.verify.branch') }}</dt>
                        <dd>{{ $result['branch'] }}</dd>
                    </div>
                @endif
                <div>
                    <dt class="imm-mono">{{ __('training.verify.issued') }}</dt>
                    <dd class="font-mono">{{ $result['issued_at']->translatedFormat('F j, Y') }}</dd>
                </div>
                <div>
                    <dt class="imm-mono">{{ __('training.verify.lessons') }}</dt>
                    <dd class="font-mono">{{ $result['lessons_count'] }}</dd>
                </div>
            </dl>
            @if ($result['status'] === 'valid')
                <p class="imm-login-lead">{{ __('training.verify.meaning') }}</p>
            @endif
        @endif
    </div>
</x-guest-layout>
