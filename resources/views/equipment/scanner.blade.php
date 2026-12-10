{{-- Scan gear (accounts Platinum S7): the camera card, then the card to type the code with short help. Phone: one column, camera first.
     Tablet and PC: side by side. The camera works through resources/js/equipment-scanner.js; its card hides without JavaScript, and the code
     form always works. --}}
<x-account-page :title="__('terms.gear.scan_title')" :sub="__('terms.gear.scan_lead')">
    <section data-enter x-data="equipmentScanner({ origin: @js(config('app.url')) })" x-cloak aria-label="Camera scanner" class="ov-card ov-half">
        <div class="ac-cam">
            <video x-ref="video" muted playsinline aria-hidden="true"></video>

            <div x-show="state !== 'scanning' && state !== 'found'" class="ac-cam-off" aria-hidden="true">{{ __('terms.gear.no_signal') }}</div>

            {{-- Viewfinder: a centred square (the library scans the centre two-thirds). The corners turn blue while the camera is scanning. --}}
            <div data-viewfinder class="ac-cam-frame" :class="state === 'scanning' && 'is-live'" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
        </div>

        {{-- The same words go to screen readers from the script (live-region.js). Trouble gets an icon and a red line. --}}
        <p class="ac-cam-status" :class="(hint || ['denied', 'nocamera', 'insecure', 'error'].includes(state)) && 'is-bad'">
            {{ svg('heroicon-o-exclamation-circle', '', ['aria-hidden' => 'true', 'data-bad' => true]) }}{{ svg('heroicon-o-camera', '', ['aria-hidden' => 'true', 'data-ok' => true]) }}
            <span x-text="hint || status"></span>
        </p>

        <div class="mh-actions">
            <button type="button" x-ref="startBtn" x-show="canStart" @click="start(); $nextTick(() => $refs.stopBtn.offsetParent && $refs.stopBtn.focus())" class="ov-btn ov-btn-main">{{ __('terms.gear.start_camera') }}</button>
            <button type="button" x-ref="stopBtn" x-show="state === 'scanning' || state === 'starting'" @click="stop(); $nextTick(() => $refs.startBtn.focus())" class="ov-btn">{{ __('terms.gear.stop_camera') }}</button>
            <button type="button" x-show="state === 'scanning' && torchAvailable" @click="toggleTorch()" :aria-pressed="torchOn.toString()" class="ov-btn">{{ __('terms.gear.torch') }}</button>
            <button type="button" x-show="state === 'scanning' && canFlip" @click="flipCamera()" class="ov-btn">{{ __('terms.gear.flip_camera') }}</button>
        </div>
        <a href="#code" @click="stop()" class="ov-link ac-under">{{ __('terms.gear.type_code_instead') }}</a>
    </section>

    <section data-enter aria-labelledby="code-heading" class="ov-card ov-half">
        <h2 id="code-heading" class="ov-title">{{ __('terms.gear.type_code') }}</h2>
        <form method="POST" action="{{ route('equipment.scanner.code') }}" x-data="{ busy: false }" @submit="busy = true" @pageshow.window="busy = false" class="ac-form ac-code" novalidate>
            @csrf
            <x-account-field id="code" name="code" :label="__('terms.gear.code_label')" :value="old('code')" :messages="$errors->get('code')"
                placeholder="EQ-0012" maxlength="20" autocomplete="off" enterkeyhint="go" autocapitalize="characters" spellcheck="false" required />
            <div class="mh-actions"><button type="submit" x-bind:disabled="busy" class="ov-btn ov-btn-main ov-btn-arrow">{{ __('terms.gear.find_item') }}</button></div>
        </form>

        <details class="mh-more ac-help" open>
            <summary class="ov-link">{{ __('terms.gear.help_title') }}</summary>
            <ol>
                <li>{{ __('terms.gear.help_1') }}</li>
                <li>{{ __('terms.gear.help_2') }}</li>
                <li>{{ __('terms.gear.help_3') }}</li>
                <li>{{ __('terms.gear.help_4') }}</li>
            </ol>
        </details>
    </section>
</x-account-page>
