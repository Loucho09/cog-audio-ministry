{{-- The public footer: the wordmark beside the links, the contacts from config/ministry.php, then one thin row with the
     copyright and Contact / back to top. Inner pages (home=false) add the homepage section links (no header menu there on phones). --}}
@props(['home' => false])

@php
    $siteName = config('ministry.name');
    $sections = $home ? [] : array_filter([
        'about' => 'About',
        'what-we-do' => 'What we do',
        'services' => 'Services',
        'gallery' => 'Gallery',
        'team' => app(\App\Support\HomepageTeam::class)->isVisible() ? 'Team' : null,
    ]);
    // Signed-in visitors of an inner page already have "Dashboard" in the header.
    $showLogin = $home || \App\Support\SitePreview::viewsAsGuest();
    $email = config('ministry.email');
@endphp

<footer class="imm-footer">
    <div class="imm-footer-top">
        <span class="imm-footer-mark" role="img" aria-label="{{ $siteName }}"></span>
        <span class="imm-footer-links">
            @foreach ($sections as $id => $label)
                <a href="{{ route('home') }}#{{ $id }}">{{ $label }}</a>
            @endforeach
            <a href="{{ route('join.create') }}">Apply to join</a>
            <a href="{{ route('serve') }}">Ways to serve</a>
            <a href="{{ route('churches.index') }}">Our churches</a>
            <a href="{{ route('privacy') }}">Privacy</a>
            <a href="{{ route('terms') }}">Terms</a>
            @if ($showLogin)
                <a href="{{ route('login') }}">Member Login</a>
            @endif
        </span>
    </div>
    <address class="imm-footer-contact">
        @if (config('ministry.facebook_url'))
            <a href="{{ config('ministry.facebook_url') }}" target="_blank" rel="noopener noreferrer">Facebook<span class="sr-only"> (opens in a new tab)</span></a>
        @endif
        @if (config('ministry.messenger_url'))
            <a href="{{ config('ministry.messenger_url') }}" target="_blank" rel="noopener noreferrer">Messenger<span class="sr-only"> (opens in a new tab)</span></a>
        @endif
        @if ($email)
            {{-- <wbr> after "@" (on escaped text) lets a long address wrap cleanly. --}}
            <a href="mailto:{{ $email }}">{!! str_replace('@', '@<wbr>', e($email)) !!}</a>
        @endif
        @if (filled(config('ministry.address')))
            <span>{{ config('ministry.address') }}</span>
        @endif
    </address>
    <div class="imm-footer-bar">
        <span>&copy; {{ $siteName }} &middot; {{ config('ministry.subheader') }}</span>
        <span class="imm-footer-end">
            <a href="{{ $home ? '' : route('home') }}#contact">Contact</a>
            <span aria-hidden="true">/</span>
            <a href="#top">{{ $home ? 'Back to the mixer' : 'Back to top' }} <span aria-hidden="true">&uarr;</span></a>
        </span>
    </div>
</footer>
