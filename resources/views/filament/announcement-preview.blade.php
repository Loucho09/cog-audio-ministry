{{-- Live preview of an announcement on the admin form. It draws the post with the same component and styles members see
     (x-announcement-body in .ov.mh, member-home.css), opened in full. "Computer" shows the member card's width; "Phone" a 360px screen. --}}
@php
    $badgeText = match ($when) {
        'later' => $at ? __('terms.admin_form.preview_later', ['when' => $at->format('M j, Y g:i A')]) : __('terms.admin_form.preview_pick_time'),
        'draft' => __('terms.admin_form.preview_draft'),
        default => __('terms.admin_form.preview_now'),
    };
    $plain = \App\Support\AnnouncementHtml::plain($html);
    $post = [
        'title' => filled($title) ? $title : __('terms.admin_form.preview_empty_title'),
        'html' => filled($html) ? $html : '<p>'.e(__('terms.admin_form.preview_empty_body')).'</p>',
        'excerpt' => \Illuminate\Support\Str::limit($plain, 140),
        'body' => $plain,
        'truncated' => false,
    ];
    $label = $private ? __('terms.home.private_label') : ($pinned ? __('terms.home.pinned_short') : null);
    $date = ($when === 'later' && $at ? $at : now())->format('M d');
@endphp
<div data-announcement-preview x-data="{ device: 'desktop' }">
    <x-filament::section :heading="__('terms.admin_form.preview')" compact>
        <x-slot name="afterHeader">
            <div role="group" aria-label="{{ __('terms.admin_form.preview_device') }}" class="flex gap-1">
                <x-filament::button size="xs" x-on:click="device = 'desktop'" x-bind:class="device === 'desktop' ? '' : 'opacity-60'" x-bind:aria-pressed="(device === 'desktop').toString()" color="gray" icon="heroicon-o-computer-desktop" data-preview-desktop>
                    {{ __('terms.admin_form.preview_desktop') }}
                </x-filament::button>
                <x-filament::button size="xs" x-on:click="device = 'mobile'" x-bind:class="device === 'mobile' ? '' : 'opacity-60'" x-bind:aria-pressed="(device === 'mobile').toString()" color="gray" icon="heroicon-o-device-phone-mobile" data-preview-mobile>
                    {{ __('terms.admin_form.preview_mobile') }}
                </x-filament::button>
            </div>
        </x-slot>

        @php
            $card = ['post' => $post, 'label' => $label, 'date' => $date, 'heading' => $pinned || $private ? __('terms.home.from_admin') : __('terms.home.other_announcements')];
        @endphp
        <div x-show="device === 'desktop'" class="ann-preview-desktop" data-preview="desktop">
            @include('filament.announcement-preview-card', $card)
        </div>
        <div x-show="device === 'mobile'" x-cloak class="ann-preview-phone" data-preview="mobile">
            <iframe
                title="{{ __('terms.admin_form.preview_mobile') }}"
                srcdoc="{{ view('filament.announcement-preview-phone', $card)->render() }}"
                x-on:load="$el.contentDocument?.documentElement.classList.toggle('dark', document.documentElement.classList.contains('dark'))"
                width="360"
                height="640"
            ></iframe>
        </div>

        <div class="mt-3 flex flex-wrap items-center gap-2">
            <x-filament::badge :color="$when === 'now' ? 'primary' : 'gray'" size="sm">{{ $badgeText }}</x-filament::badge>
            <span class="text-xs">{{ $branch }}</span>
        </div>
    </x-filament::section>
</div>
