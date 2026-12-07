{{-- Light/dark theme toggle. The saved choice is applied early by components/site/theme-script.
     Icon-button classes: the group-data variants only apply inside a navbar marked data-solid="false" (the hero). --}}
<button
    type="button"
    data-theme-toggle
    data-theme-wipe
    @auth
        data-theme-save-url="{{ route('settings.update') }}"
    @endauth
    x-data="{
        dark: document.documentElement.classList.contains('dark'),
        init() {
            // Follow the device setting live until the visitor picks a theme.
            window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
                let saved = null;
                try { saved = localStorage.getItem('theme'); } catch (err) {}
                if (!saved) { this.apply(e.matches); }
            });
        },
        apply(dark, tween = true) {
            const root = document.documentElement;
            this.dark = dark;
            // Short colour tween (~400ms) when there is no circle wipe. Class is removed after 450ms; never set on first load.
            if (tween) {
                root.classList.add('theme-transition');
                clearTimeout(window.__themeTransitionTimer);
                window.__themeTransitionTimer = setTimeout(() => root.classList.remove('theme-transition'), 450);
            }
            root.classList.toggle('dark', dark);
            root.style.colorScheme = dark ? 'dark' : 'light';
            // Lets slice 5 tween the 3D lights with the page.
            window.dispatchEvent(new CustomEvent('theme-change', { detail: { dark } }));
        },
        toggle() {
            const dark = !this.dark;
            const theme = dark ? 'dark' : 'light';
            // The shared circle wipe (window.cogThemeWipe, components/site/theme-script) grows the new theme from this button.
            // Everything that changes the page (incl. Filament's theme via theme-saved) runs inside the switch callback,
            // so the old snapshot is still the old theme. Instant switch when the wipe is unavailable.
            const run = (wiping) => {
                this.apply(dark, !wiping);
                try { localStorage.setItem('theme', theme); } catch (e) {}
                window.dispatchEvent(new CustomEvent('theme-saved', { detail: { theme } }));
            };
            if (typeof window.cogThemeWipe === 'function') { window.cogThemeWipe(this.$el, run); } else { run(false); }
            // Signed in: save to the account in the background (Settings > Appearance). On success, mark it synced
            // (see theme-script); a failure keeps the local choice and changes nothing else.
            const url = this.$el.dataset.themeSaveUrl;
            const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content');
            if (url && token) {
                fetch(url, {
                    method: 'PATCH',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                    body: JSON.stringify({ theme }),
                }).then((res) => {
                    if (res.ok) { try { localStorage.setItem('theme-account', theme); } catch (e) {} }
                }).catch(() => {});
            }
        },
    }"
    @click="toggle()"
    aria-label="Dark mode"
    aria-pressed="false"
    :aria-pressed="dark.toString()"
    {{ $attributes->class('inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-text transition-colors duration-200 hover:bg-text/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary group-data-[solid=false]:text-hero-ink group-data-[solid=false]:hover:bg-hero-line/60 group-data-[solid=false]:focus-visible:ring-hero-ink') }}
>
    {{-- Sun (shown in dark mode) --}}
    <svg x-show="dark" x-cloak class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
    </svg>
    {{-- Moon (shown in light mode) --}}
    <svg x-show="!dark" x-cloak class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" />
    </svg>
</button>
