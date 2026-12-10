{{-- Plain text version: the Markdown escapes (App\Support\MailText) are taken out again, so "\-" reads "-". --}}
@php
$plain = fn ($part) => preg_replace('/\\\\([\\\\`*_{}\[\]()#+\-.!|~:])/', '$1', strip_tags((string) $part));
@endphp
{!! $plain($header ?? '') !!}

{!! $plain($slot) !!}

{!! $plain($footer ?? '') !!}
