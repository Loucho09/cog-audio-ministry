{{-- Mixer simulator (TrainingController@simulator): free practice on an X32-style digital mixer. Simulated sound only.
     The mixer markup is shared with the guided lessons (training/simulator/mixer.blade.php).
     Phone: toolbar, screen, selected channel, then the channel bank (scrolls sideways) beside the main strip.
     PC: selected channel beside the screen, channel bank below. The console is always dark (hardware look, mixer.css). --}}
@push('head')
    @vite(['resources/css/member-home.css', 'resources/css/mixer.css'])
@endpush

@php
    $s = 'training.simulator.';
@endphp

<x-app-layout :title="__($s.'title').' · '.__('training.title')">
    <div class="ov mh" data-training-simulator>
        <header data-enter class="cog-head">
            <div class="cog-head-main">
                <p class="cog-page-kicker mh-caps">{{ __($s.'kicker') }}</p>
                <h1 class="cog-head-title">{{ __($s.'title') }}</h1>
                <p class="cog-head-sub">{{ __($s.'lead') }}</p>
                <p class="mt-2">
                    <a href="{{ route('training.index') }}" class="ov-link inline-flex min-h-11 items-center gap-1"><x-tabler-icon name="chevron-left" class="h-4 w-4" />{{ __('training.back') }}</a>
                </p>
            </div>
        </header>

        @include('training.simulator.mixer', ['song' => true, 'shareAgain' => $shareAgain])
    </div>
</x-app-layout>
