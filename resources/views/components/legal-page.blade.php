{{-- Reading page for the legal drafts: draft notice, page opening, table of contents, then the text (the slot).
     `sections` is slug => heading and must match the <h2 id> elements in the slot (pinned in PublicPagesTest). Slugs must not reuse a homepage anchor (PublicChromeTest). --}}
@props(['title', 'description', 'sections'])

<x-public-layout :title="$title" :description="$description">
    <article class="imm imm-page imm-legal">
        <p class="rounded-console border border-warn-bar bg-warn-tint px-4 py-3 text-sm font-semibold text-text" data-legal-draft>
            Draft for the Audio Head's review. This text is a placeholder and may change.
        </p>

        <x-immersive.page-head :kicker="config('ministry.name')" :title="$title" />

        <div class="imm-legal-grid">
            {{-- Two lists, one shown per width (CSS): a closed <details> cannot be forced open on wide screens. --}}
            <nav class="imm-toc" aria-label="{{ __('legal.on_this_page') }}">
                <details>
                    <summary class="imm-mono">{{ __('legal.on_this_page') }}</summary>
                    <ul>
                        @foreach ($sections as $id => $heading)
                            <li><a class="imm-mono" href="#{{ $id }}">{{ $heading }}</a></li>
                        @endforeach
                    </ul>
                </details>
                <ul class="imm-toc-wide">
                    @foreach ($sections as $id => $heading)
                        <li><a class="imm-mono" href="#{{ $id }}">{{ $heading }}</a></li>
                    @endforeach
                </ul>
            </nav>

            <div class="imm-legal-text">
                {{ $slot }}
            </div>
        </div>
    </article>
</x-public-layout>
