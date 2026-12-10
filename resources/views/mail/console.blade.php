{{-- The one template behind App\Notifications\Messages\ConsoleMail. Keep the lines unindented: the body is Markdown. --}}
<x-mail::message :channel="$channel">
@if ($greeting !== '')
<p class="greeting">{{ $greeting }}</p>

@endif
<h1>{{ $title }}</h1>

@foreach ($introLines as $line)
{{ $line }}

@endforeach
@if ($facts !== [])
<x-mail::facts :facts="$facts" />

@endif
@isset($actionText)
<x-mail::button :url="$actionUrl">
{{ $actionText }}
</x-mail::button>

@endisset
@foreach ($outroLines as $line)
{{ $line }}

@endforeach
@isset($actionText)
<x-slot:subcopy>
{{ __('mail_text.button_fallback') }}<br><span class="break-all">[{{ $displayableActionUrl }}]({{ $actionUrl }})</span>
</x-slot:subcopy>
@endisset
</x-mail::message>
