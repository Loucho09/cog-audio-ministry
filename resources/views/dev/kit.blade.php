<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">

        <x-site.theme-script />

        <title>UI kit (dev only)</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>[x-cloak] { display: none !important; }</style>
    </head>
    <body class="min-h-screen bg-background font-sans text-text antialiased">
        <div class="mx-auto w-full max-w-5xl px-4 py-6 sm:px-6 sm:py-10">
            <header class="flex items-center justify-between gap-4 border-b border-border pb-4">
                <div class="min-w-0">
                    <p class="t-label">DEV / KIT</p>
                    <h1 class="text-2xl font-bold tracking-tight">UI kit (dev only)</h1>
                </div>
                <x-site.theme-toggle />
            </header>

            <main class="mt-8 space-y-12">
                <section aria-labelledby="kit-pills">
                    <h2 id="kit-pills" class="t-label">CH 01 — Status pills</h2>
                    <div class="mt-4 grid gap-6 sm:grid-cols-2">
                        <div>
                            <p class="font-mono text-xs text-muted">size md (default words)</p>
                            <div class="mt-2 flex flex-wrap gap-2">
                                <x-status-pill tone="done" />
                                <x-status-pill tone="needs-you" />
                                <x-status-pill tone="waiting" />
                                <x-status-pill tone="info" />
                            </div>
                        </div>
                        <div>
                            <p class="font-mono text-xs text-muted">size sm (default words)</p>
                            <div class="mt-2 flex flex-wrap gap-2">
                                <x-status-pill tone="done" size="sm" />
                                <x-status-pill tone="needs-you" size="sm" />
                                <x-status-pill tone="waiting" size="sm" />
                                <x-status-pill tone="info" size="sm" />
                            </div>
                        </div>
                        <div class="sm:col-span-2">
                            <p class="font-mono text-xs text-muted">glossary words</p>
                            <div class="mt-2 flex flex-wrap gap-2">
                                <x-status-pill tone="needs-you" :label="__('terms.duty.assigned')" />
                                <x-status-pill tone="waiting" :label="__('terms.swap.open')" />
                                <x-status-pill tone="done" :label="__('terms.duty.accepted')" />
                                <x-status-pill tone="info" :label="__('terms.announcement.draft')" />
                            </div>
                        </div>
                    </div>
                </section>

                <section aria-labelledby="kit-cards">
                    <h2 id="kit-cards" class="t-label">CH 02 — Action cards</h2>
                    <div class="mt-4 grid gap-4 md:grid-cols-2">
                        <x-action-card
                            title="Sunday service"
                            hint="Please tell us if you can serve."
                            tone="needs-you"
                            :status="__('terms.duty.assigned')"
                        >
                            <x-slot:meta>Sun · 9:00 AM · Main hall</x-slot:meta>
                            <x-slot:action>
                                <x-primary-button type="button">I can serve</x-primary-button>
                            </x-slot:action>
                            <x-slot:secondary>
                                <a href="#">I can't make it</a>
                            </x-slot:secondary>
                        </x-action-card>

                        <x-action-card
                            title="Wireless microphone"
                            hint="Please bring it back by Friday."
                            tone="waiting"
                            status="Due back"
                        >
                            <x-slot:meta>Fri · 6:00 PM · Equipment room</x-slot:meta>
                            <x-slot:action>
                                <x-site.button href="#">Bring back</x-site.button>
                            </x-slot:action>
                        </x-action-card>

                        <x-action-card title="Wednesday Salvation Night" :status="__('terms.duty.accepted')" />

                        <x-action-card title="Training notes" hint="Read this before the next practice." tone="info" :status="__('terms.announcement.draft')">
                            Check the cables, test every channel, and ask your team lead if anything looks wrong. This text is the card body, shown under the hint.
                        </x-action-card>
                    </div>
                </section>

                <section aria-labelledby="kit-steps">
                    <h2 id="kit-steps" class="t-label">CH 03 — Step trackers</h2>
                    <div class="mt-4 grid gap-8 md:grid-cols-2">
                        <div>
                            <p class="mb-3 font-mono text-xs text-muted">3 steps, current 1</p>
                            <x-step-tracker :steps="['Ask for cover', 'Someone can cover', 'Admin OK']" :current="1" />
                        </div>
                        <div>
                            <p class="mb-3 font-mono text-xs text-muted">3 steps, current 2</p>
                            <x-step-tracker :steps="['Ask for cover', 'Someone can cover', 'Admin OK']" :current="2" />
                        </div>
                        <div>
                            <p class="mb-3 font-mono text-xs text-muted">3 steps, all done</p>
                            <x-step-tracker :steps="['Ask for cover', 'Someone can cover', 'Admin OK']" :current="4" />
                        </div>
                        <div class="md:col-span-2">
                            <p class="mb-3 font-mono text-xs text-muted">5 steps, current 3</p>
                            <x-step-tracker :steps="['Ask for cover', 'Someone can cover', 'Admin OK', 'Swap done', 'Serve']" :current="3" />
                        </div>
                    </div>
                </section>
            </main>
        </div>
    </body>
</html>
