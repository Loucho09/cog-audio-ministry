<x-public-layout
    title="Home"
    description="Learn about the COG Audio Ministry in Dasmariñas and the sound, stage, and livestream roles we serve in."
>
    {{-- Immersive homepage (spec: brain/Features/homepage-immersive.md, brand: brain/Decisions/homepage-immersive-brand.md).
         One fixed cloud of light (resources/js/home/light-scene.js) morphs into a shape per chapter. Each chapter says its
         rail name, shape (0-12) and where its panel sits (data-side). Without the scene the page is complete as rendered. --}}
    <div data-immersive class="imm">
        <canvas data-imm-canvas data-logo="{{ asset('images/cog-church-logo-256.png') }}" aria-hidden="true" class="imm-canvas"></canvas>
        <div aria-hidden="true" class="imm-vignette"></div>
        <nav data-imm-rail aria-label="Chapters" class="imm-rail"></nav>

        <x-home.hero data-chapter="Mixer" data-shape="0" data-side="hero" :next-service="$nextService" :slots="$nextServiceSlots" />
        <x-home.marquee />

        <div data-chapter="Church of God" data-shape="1" data-side="right" class="imm-ch is-right"><x-home.cog /></div>
        <div data-chapter="About" data-shape="2" data-side="left" class="imm-ch is-mid"><x-home.about :services-per-week="$servicesPerWeek" :churches-count="$churches->count()" /></div>
        <div data-chapter="Hearing" data-shape="3" data-side="right" class="imm-ch is-right"><x-home.hearing /></div>
        <div data-chapter="What we do" data-shape="4" data-side="left" class="imm-ch is-mid"><x-home.what-we-do /></div>
        <div data-chapter="Services" data-shape="5" data-side="right" class="imm-ch is-right is-wide"><x-home.services :branch="$branch" :schedule="$schedule" /></div>
        @if ($announcements->isNotEmpty())
            <div data-chapter="Notices" data-shape="6" data-side="center" class="imm-ch is-center is-wide"><x-home.notices :announcements="$announcements" :churches="$churches" /></div>
        @endif
        <div data-chapter="Churches" data-shape="7" data-side="left" class="imm-ch is-wide"><x-home.churches :churches="$churches" /></div>
        <div data-chapter="Gallery" data-shape="8" data-side="center" class="imm-ch is-center is-wide"><x-home.gallery :images="$galleryImages" /></div>
        @if (config('ministry.show_team'))
            <div data-chapter="Team" data-shape="9" data-side="right" class="imm-ch is-right is-wide"><x-home.team :members="$teamMembers" /></div>
        @endif
        <div data-chapter="His praise" data-shape="10" data-side="left" class="imm-ch"><x-home.praise /></div>
        <div data-chapter="Join" data-shape="11" data-side="center" class="imm-ch is-center is-wide"><x-home.join :churches="$churches" :schedule="$schedule" /></div>
        <div data-chapter="Contact" data-shape="12" data-side="center" class="imm-ch is-center is-wide"><x-home.contact /></div>
    </div>
    {{-- Not used on the homepage any more (files kept on disk): home/impact, home/stay-updated, home/join-cta, hero/console. --}}
</x-public-layout>
