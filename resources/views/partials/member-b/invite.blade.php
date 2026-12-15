{{-- "Invite a friend" (brain/Features/invite-a-friend.md): the member's own join link. Applications that come through it
     show "Invited by" for the admins. Share uses the phone's share sheet when there is one, otherwise copy or Messenger. --}}
@php
    $inviteLink = \App\Support\Referral::linkFor(auth()->user());
    $inviteText = __('Join us in the audio ministry! No experience needed. Apply here:');
    // Same look as the gear QR stickers (App\Support\QrLabel), so a friend can scan it face to face.
    $inviteQr = app(\App\Support\QrLabel::class)->svgForUrl($inviteLink);
@endphp
<section data-reveal data-reveal-delay="120" aria-labelledby="invite-heading" class="ov-card ov-half" data-invite-card
    x-data="{ copied: false, showQr: false, link: @js($inviteLink), text: @js($inviteText),
        async share() {
            if (navigator.share) { try { await navigator.share({ title: 'COG Audio Ministry', text: this.text, url: this.link }); return; } catch (e) { if (e && e.name === 'AbortError') return; } }
            this.copy();
        },
        async copy() { try { await navigator.clipboard.writeText(this.link); this.copied = true; setTimeout(() => this.copied = false, 2500); } catch (e) { this.$refs.link.select(); } } }">
    <div class="ov-card-head">
        <h2 id="invite-heading" class="ov-title">{{ __('Invite a friend') }}</h2>
    </div>
    <p class="ov-note">{{ __('Know someone who would love to serve? Send them your link. When they apply with it, your admin sees that you invited them.') }}</p>

    <label for="invite-link" class="sr-only">{{ __('Your invite link') }}</label>
    <input id="invite-link" x-ref="link" type="text" readonly value="{{ $inviteLink }}" class="mh-field mt-3 w-full font-mono text-sm" @focus="$event.target.select()">

    <div class="mh-actions mt-3 flex flex-wrap gap-2">
        <button type="button" class="ov-btn ov-btn-main" @click="share()">{{ __('Share link') }}</button>
        <button type="button" class="ov-btn" @click="copy()"><span x-show="!copied">{{ __('Copy') }}</span><span x-show="copied" x-cloak>{{ __('Copied') }}</span></button>
        <a class="ov-btn" href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($inviteLink) }}" target="_blank" rel="noopener noreferrer">{{ __('Post on Facebook') }}</a>
    </div>
    <button type="button" class="ov-link mt-3" @click="showQr = ! showQr" :aria-expanded="showQr" aria-controls="invite-qr" data-invite-qr-toggle>
        <span x-show="!showQr">{{ __('roster.invite_qr.show') }}</span><span x-show="showQr" x-cloak>{{ __('roster.invite_qr.hide') }}</span>
    </button>
    <div id="invite-qr" x-show="showQr" x-cloak class="mt-3" data-invite-qr>
        {{-- A white tile in dark mode too: scanners need dark dots on a light background. --}}
        <div class="mx-auto aspect-square w-full max-w-[16rem] rounded-xl bg-white p-3 [&>svg]:block [&>svg]:h-full [&>svg]:w-full" role="img" aria-label="{{ __('roster.invite_qr.label') }}">{!! $inviteQr !!}</div>
        <p class="ov-note mt-2 text-center">{{ __('roster.invite_qr.hint') }}</p>
    </div>
    <p class="sr-only" role="status" aria-live="polite" x-text="copied ? @js(__('Link copied')) : ''"></p>
</section>
