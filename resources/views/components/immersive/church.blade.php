{{-- The light gathers into the Church of God logo (scene shape 1, sampled from the same image). --}}
<x-immersive.chapter id="cog" name="Church of God" shape="1" align="right" labelledby="cog-title">
    <span class="imm-k imm-mono">Church of God &middot; {{ config('ministry.subheader') }}</span>
    <div class="imm-logo-card">
        <img src="{{ asset('images/cog-church-logo-256.png') }}" width="168" height="168" loading="lazy" decoding="async" alt="Church of God logo: We Exalt You Jesus">
        <h2 id="cog-title">We exalt You, <span class="imm-accent">Jesus.</span></h2>
    </div>
    <p>COG Audio is the audio ministry of the Church of God in {{ config('ministry.subheader') }}. Every fader, every cable and every stream is for Him.</p>
</x-immersive.chapter>
