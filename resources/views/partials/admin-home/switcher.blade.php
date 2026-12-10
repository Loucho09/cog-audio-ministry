{{-- Super-admin only: All branches + each branch, real links (?branch=ID), all the same size. The current one is filled. $branches, $branch. --}}
@if ($isSuper && $branches->isNotEmpty())
    <nav aria-label="{{ __('terms.admin_home.switcher') }}" data-branch-switcher data-enter class="ov-switch">
        <span class="ov-switch-label" aria-hidden="true">{{ __('terms.admin_home.switcher') }}</span>
        <div class="ov-switch-list">
            <a href="{{ $homeUrl(null) }}" @if ($branch === null) aria-current="true" @endif class="ov-btn {{ $branch === null ? 'ov-btn-main' : '' }}">{{ __('terms.inbox.all_branches') }}</a>
            @foreach ($branches as $b)
                <a href="{{ $homeUrl($b->id) }}" @if ($branch?->id === $b->id) aria-current="true" @endif class="ov-btn {{ $branch?->id === $b->id ? 'ov-btn-main' : '' }}">{{ $b->name }}</a>
            @endforeach
        </div>
    </nav>
@endif
