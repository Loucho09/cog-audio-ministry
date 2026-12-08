{{-- About: the Word (scene shape 2). Readouts are live counts only; vision and mission come from config/ministry.php. --}}
@props(['n' => '01', 'servicesPerWeek' => 0, 'churchesCount' => 0, 'rolesCount' => 5])

@php
    $stats = array_values(array_filter([
        ['value' => (int) $churchesCount, 'label' => 'Churches served'],
        ['value' => (int) $servicesPerWeek, 'label' => 'Services every week'],
        ['value' => (int) $rolesCount, 'label' => 'Roles at the desk'],
        ['value' => (int) config('ministry.years_serving'), 'label' => 'Years serving'],
    ], fn (array $stat) => $stat['value'] > 0));
    $stats = array_slice($stats, 0, 3);
    $word = config('ministry.scripture.word');
@endphp

<x-immersive.chapter id="about" name="About" shape="2" labelledby="about-title">
    <span class="imm-k imm-mono">{{ $n }} &middot; About</span>
    <div class="imm-cols"><div>
    <h2 id="about-title">Every service has a crew you never see.</h2>
    @if (filled($word['text'] ?? null))
        <p class="imm-verse">&ldquo;{{ $word['text'] }}&rdquo;</p>
        <span class="imm-ref imm-mono">{{ $word['reference'] }}</span>
    @endif
    <p>Before a single cable is plugged in, God has already spoken. We serve so His Word is heard clearly, in every seat and every home.</p>
    </div><div>

    @if (count($stats) > 0)
        <dl class="imm-stats">
            @foreach ($stats as $stat)
                <div>
                    <dt class="imm-mono">{{ $stat['label'] }}</dt>
                    <dd>
                        <span aria-hidden="true" data-count="{{ $stat['value'] }}">{{ str_pad((string) $stat['value'], 2, '0', STR_PAD_LEFT) }}</span>
                        <span class="sr-only">{{ $stat['value'] }}</span>
                    </dd>
                </div>
            @endforeach
        </dl>
    @endif

    <div class="imm-vm">
        <article aria-labelledby="vision-title">
            <span class="imm-mono" aria-hidden="true">V &mdash; 01</span>
            <h3 id="vision-title">Our Vision</h3>
            @if (filled(config('ministry.vision')))
                <p>{{ config('ministry.vision') }}</p>
            @else
                {{-- TODO: vision from the Audio Head (config/ministry.php). --}}
                <p class="imm-todo">Coming soon</p>
            @endif
        </article>
        <article aria-labelledby="mission-title">
            <span class="imm-mono" aria-hidden="true">M &mdash; 02</span>
            <h3 id="mission-title">Our Mission</h3>
            @if (filled(config('ministry.mission')))
                <p>{{ config('ministry.mission') }}</p>
            @else
                {{-- TODO: mission from the Audio Head (config/ministry.php). --}}
                <p class="imm-todo">Coming soon</p>
            @endif
        </article>
    </div>
    </div></div>
</x-immersive.chapter>
