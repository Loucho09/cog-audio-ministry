{{-- "Your branch": name and the contact details the admin filled in. $branch (null = not in a branch yet). --}}
@php
    $facebook = $branch?->safeFacebookUrl();
    $details = $branch ? array_filter([__('Address') => $branch->address, __('Contact') => $branch->contact_number, __('Email') => $branch->email]) : [];
@endphp
<section data-reveal data-reveal-delay="80" aria-labelledby="branch-heading" class="ov-card ov-half">
    <div class="ov-card-head">
        <h2 id="branch-heading" class="ov-title">{{ __('Your branch') }}</h2>
    </div>

    @if ($branch === null)
        <p class="ov-empty">{{ __('You are not assigned to a branch yet. Please ask your branch admin.') }}</p>
    @else
        <p class="ov-pin-title">{{ $branch->name }}</p>
        @if ($details === [] && ! $facebook)
            <p class="ov-empty">{{ __('Your branch has not added its details yet. Please check back soon.') }}</p>
        @else
            <dl class="mh-details">
                @foreach ($details as $label => $value)
                    <div>
                        <dt class="ov-note">{{ $label }}</dt>
                        <dd>{{ $value }}</dd>
                    </div>
                @endforeach
                @if ($facebook)
                    <div>
                        <dt class="ov-note">{{ __('Facebook') }}</dt>
                        <dd><a href="{{ $facebook }}" target="_blank" rel="noopener noreferrer" class="ov-link">{{ __('Visit our Facebook page') }}</a></dd>
                    </div>
                @endif
            </dl>
        @endif
    @endif
</section>
