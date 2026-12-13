{{-- An announcement's title and message, as members read it (member home, Alerts page) and as the admin form previews it.
     $post: a card from App\Support\MemberHome::card(), or the same keys from the preview. A formatted post (html) shows its
     cleaned HTML in .mh-rich; a long one shows the plain excerpt until "Read more". Needs an Alpine parent with `open`. --}}
@props(['post', 'heading' => 'h3'])
<{{ $heading }} class="ov-pin-title">{{ $post['title'] }}</{{ $heading }}>
@if (filled($post['html'] ?? null))
    @if ($post['truncated'])
        <p x-show="!open" class="ov-pin-text">{{ $post['excerpt'] }}</p>
        <div x-show="open" x-cloak class="mh-rich">{!! $post['html'] !!}</div>
    @else
        <div class="mh-rich">{!! $post['html'] !!}</div>
    @endif
@else
    <p x-show="!open" class="ov-pin-text">{{ $post['excerpt'] }}</p>
    @if ($post['truncated'])
        <p x-show="open" x-cloak class="ov-pin-text">{!! nl2br(e($post['body'])) !!}</p>
    @endif
@endif
