{{-- "More": every other place a member may go, as equal buttons. --}}
@php
    $links = [
        route('equipment.scanner') => __('terms.todo.shortcut_gear'),
        '#duties-heading' => __('terms.todo.shortcut_schedule'),
        '#availability' => auth()->user()->can('create', \App\Models\MemberUnavailability::class) ? __('terms.home.days_off') : null,
        '#training' => __('terms.home.my_training'),
        route('profile.edit') => __('Edit profile'),
        route('password.change') => __('Change password'),
    ];
@endphp
<nav data-reveal aria-labelledby="more-heading" class="ov-card">
    <div class="ov-card-head">
        <h2 id="more-heading" class="ov-title">{{ __('terms.home.more') }}</h2>
    </div>
    <ul class="mh-links">
        @foreach (array_filter($links) as $url => $label)
            <li><a href="{{ $url }}" class="ov-btn">{{ $label }}</a></li>
        @endforeach
    </ul>
</nav>
