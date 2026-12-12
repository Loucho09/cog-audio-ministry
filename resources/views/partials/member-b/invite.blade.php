{{-- "Invite a friend" (brain/Features/invite-a-friend.md): the member's own join link. Applications that come through it
     show "Invited by" for the admins. Share uses the phone's share sheet when there is one, otherwise copy or Messenger. --}}
@php
    $inviteLink = \App\Support\Referral::linkFor(auth()->user());
    $inviteText = __('Join us in the audio ministry! No experience needed. Apply here:');
@endphp
<section data-reveal data-reveal-delay="120" aria-labelledby="invite-heading" class="ov-card ov-half" data-invite-card
    x-data="{ copied: false, link: @js($inviteLink), text: @js($inviteText),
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
    <input id="invite-link" x-ref="link" type="text" readonly value="{{ $inviteLink }}" class="mt-3 w-full rounded-console border border-slate-300 bg-transparent px-3 py-2 font-mono text-sm dark:border-slate-600" @focus="$event.target.select()">

    <div class="mh-actions mt-3 flex flex-wrap gap-2">
        <button type="button" class="ov-btn ov-btn-main" @click="share()">{{ __('Share link') }}</button>
        <button type="button" class="ov-btn" @click="copy()"><span x-show="!copied">{{ __('Copy') }}</span><span x-show="copied" x-cloak>{{ __('Copied') }}</span></button>
        <a class="ov-btn" href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($inviteLink) }}" target="_blank" rel="noopener noreferrer">{{ __('Post on Facebook') }}</a>
    </div>
    <p class="sr-only" role="status" aria-live="polite" x-text="copied ? @js(__('Link copied')) : ''"></p>
</section>
