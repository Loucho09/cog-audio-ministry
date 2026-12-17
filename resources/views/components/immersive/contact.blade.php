{{-- Contact: a calm horizon (scene shape 12). Every value comes from config/ministry.php; anything not set shows a
     plain "coming soon" note. The map renders only when an address is set. --}}
@props(['n' => '11'])

@php
    $email = config('ministry.email');
    $facebook = config('ministry.facebook_url');
    $messenger = config('ministry.messenger_url');
    $address = config('ministry.address');
    $facebookLabel = $facebook ? (trim((string) parse_url($facebook, PHP_URL_PATH), '/') ?: 'Facebook page') : null;
@endphp

<x-immersive.chapter id="contact" name="Contact" shape="12" align="center" :wide="true" labelledby="contact-title">
    <span class="imm-k imm-mono">{{ $n }} &middot; Contact</span>
    <h2 id="contact-title">Say hello.</h2>
    <p>Follow us for service updates and ministry news, or write to us any time.</p>
    <div class="imm-contact">
        <div>
            <span class="imm-mono">Email</span>
            @if ($email)
                <a href="mailto:{{ $email }}">{!! str_replace('@', '@<wbr>', e($email)) !!}</a>
            @else
                {{-- TODO: set MINISTRY_EMAIL in config/ministry.php. --}}
                <span class="imm-todo">Email to be added.</span>
            @endif
        </div>
        <div>
            <span class="imm-mono">Facebook</span>
            @if ($facebook)
                <a href="{{ $facebook }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $facebookLabel }} on Facebook (opens in a new tab)">{{ $facebookLabel }}</a>
            @else
                {{-- TODO: set the Facebook page URL in config/ministry.php. --}}
                <span class="imm-todo">Facebook page to be added</span>
            @endif
            <br>
            @if ($messenger)
                <a href="{{ $messenger }}" target="_blank" rel="noopener noreferrer" aria-label="Message us on Messenger (opens in a new tab)">Messenger</a>
            @else
                {{-- TODO: owner to add the Messenger link (config/ministry.php). --}}
                <span class="imm-todo">Messenger: coming soon</span>
            @endif
        </div>
        <address>
            <span class="imm-mono">Visit</span>
            @if ($address)
                <span>{{ $address }}</span>
            @else
                {{-- TODO: owner to add the church address (config/ministry.php). --}}
                <span class="imm-todo">Address: coming soon</span>
            @endif
        </address>
    </div>

    @if ($address)
        <iframe
            class="imm-map"
            src="https://maps.google.com/maps?q={{ urlencode($address) }}&amp;output=embed"
            title="Map showing {{ $address }}"
            loading="lazy"
            referrerpolicy="no-referrer-when-downgrade"
        ></iframe>
    @endif
</x-immersive.chapter>
