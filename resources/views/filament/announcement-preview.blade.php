{{-- Live preview of an announcement as members see it (admin form only). Uses Filament's own components so it matches the panel in both themes. --}}
@php
    $badgeColor = $when === 'now' ? 'primary' : 'gray';
    $badgeText = match ($when) {
        'later' => $at ? __('terms.admin_form.preview_later', ['when' => $at->format('M j, Y g:i A')]) : __('terms.admin_form.preview_pick_time'),
        'draft' => __('terms.admin_form.preview_draft'),
        default => __('terms.admin_form.preview_now'),
    };
@endphp
<div data-announcement-preview>
    <x-filament::section :heading="__('terms.admin_form.preview')" compact>
        <div class="flex flex-wrap items-center gap-2">
            <h3 class="text-base font-medium break-words">{{ filled($title) ? $title : __('terms.admin_form.preview_empty_title') }}</h3>
            @if ($pinned)
                <x-filament::badge color="primary" size="sm">{{ __('terms.admin_form.preview_pinned') }}</x-filament::badge>
            @endif
        </div>
        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $branch }}</p>
        <p class="mt-2 text-sm break-words">{!! nl2br(e(filled($body) ? $body : __('terms.admin_form.preview_empty_body'))) !!}</p>
        <div class="mt-3">
            <x-filament::badge :color="$badgeColor" size="sm">{{ $badgeText }}</x-filament::badge>
        </div>
    </x-filament::section>
</div>
