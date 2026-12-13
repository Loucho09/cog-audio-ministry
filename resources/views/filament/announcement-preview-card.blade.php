{{-- One announcement drawn as on the member home (partials/member-b/pinned and announcements), for the admin preview. $post, $label, $date, $heading. --}}
<div class="ov mh">
    <section class="ov-card">
        <div class="ov-card-head">
            <p class="ov-title">{{ $heading }}</p>
        </div>
        <ul class="ov-rows ov-rows-lined ov-rows-plain mh-rows">
            <li x-data="{ open: true }" class="mh-post">
                <p class="mh-mono">@if ($label){{ $label }} · @endif<span class="mh-caps">{{ $date }}</span></p>
                <x-announcement-body :post="$post" />
            </li>
        </ul>
    </section>
</div>
