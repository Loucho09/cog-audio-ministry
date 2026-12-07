{{-- Church of God chapter (spec: brain/Features/homepage-immersive.md): the light gathers into the church logo (shape 1). --}}
<x-section id="cog">
    <p class="t-label text-gold">Church of God · {{ config('ministry.subheader') }}</p>
    <div class="imm-logo-row">
        <img src="{{ asset('images/cog-church-logo-256.png') }}" width="168" height="168" loading="lazy" alt="Church of God logo: We Exalt You Jesus" class="imm-logo">
        <h2 id="cog-title" class="t-h2 font-extrabold">We exalt You, <span class="text-gold">Jesus.</span></h2>
    </div>
    <p class="t-lead mt-5 max-w-xl text-body">COG Audio is the audio ministry of the Church of God in {{ config('ministry.subheader') }}. Every fader, every cable and every stream is for him.</p>
</x-section>
