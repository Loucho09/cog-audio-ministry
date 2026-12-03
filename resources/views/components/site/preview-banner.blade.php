{{--
    Admin "View site as visitor" banner (App\Support\SitePreview). Rendered by the public layout only while the
    preview flag is active: a thin sticky strip above the header (h-8 = 32px on phones). The header below it is
    offset by the same height. Also hosts the "Preview mode: nothing was sent." toast that forms raise
    (the `site-toast` window event, or the `preview_notice` flash after a non-JS submit).
--}}
<div
    data-preview-banner
    role="region"
    aria-label="Visitor preview"
    class="sticky top-0 z-preview-banner h-8 border-b border-amber-500/25 bg-amber-50/95 font-mono text-[0.6875rem] uppercase tracking-[0.12em] text-amber-900 backdrop-blur-md sm:h-9 dark:border-amber-400/20 dark:bg-console/95 dark:text-amber-200"
>
    <div class="mx-auto flex h-full max-w-7xl items-center justify-between gap-2 px-3 sm:px-6 lg:px-8">
        <p class="flex min-w-0 items-center gap-2">
            <svg class="h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 12a2 2 0 1 0 4 0a2 2 0 0 0 -4 0" /><path d="M21 12c-2.4 4 -5.4 6 -9 6c-3.6 0 -6.6 -2 -9 -6c2.4 -4 5.4 -6 9 -6c3.6 0 6.6 2 9 6" /></svg>
            <span class="truncate"><span class="sm:hidden">Preview</span><span class="hidden sm:inline">Viewing as a visitor</span></span>
        </p>

        <div class="flex shrink-0 items-center gap-1">
            <a
                href="{{ \App\Support\HomeRedirect::url(auth()->user()) }}"
                data-preview-back
                class="inline-flex h-6 items-center rounded-full px-2.5 text-text transition-colors duration-200 hover:bg-amber-500/15 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 dark:text-hero-ink"
            >Back to admin</a>
            <form method="POST" action="{{ route('site-preview.exit') }}">
                @csrf
                <button
                    type="submit"
                    data-preview-exit
                    class="inline-flex h-6 items-center rounded-full bg-amber-500/15 px-2.5 font-mono uppercase tracking-[0.12em] text-amber-900 transition-colors duration-200 hover:bg-amber-500/25 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 dark:text-amber-200"
                >Exit preview</button>
            </form>
        </div>
    </div>
</div>

{{-- Toast: "Preview mode: nothing was sent." Outside the banner (its backdrop-filter would trap a fixed child). --}}
<div
    x-data="{ message: @js(session('preview_notice')), timer: null, show(text) { this.message = text; clearTimeout(this.timer); this.timer = setTimeout(() => this.message = null, 6000); } }"
    x-init="if (message) show(message)"
    @site-toast.window="show($event.detail)"
    class="pointer-events-none fixed inset-x-0 bottom-4 z-preview-toast flex justify-center px-4"
>
    <p
        x-show="message"
        x-cloak
        x-transition.opacity.duration.200ms
        x-text="message"
        role="status"
        data-preview-toast
        class="pointer-events-auto rounded-full border border-amber-500/30 bg-surface px-4 py-2 font-mono text-xs normal-case tracking-normal text-text shadow-sm dark:bg-console dark:text-hero-ink"
    ></p>
</div>
