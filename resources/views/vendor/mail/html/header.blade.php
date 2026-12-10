@props(['url', 'channel' => null])
{{-- The dark console band: logo, channel label, meter ticks. --}}
<tr>
<td class="header">
<table width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td align="left" valign="middle">
<a href="{{ $url }}"><img src="{{ asset('images/email/logo.png') }}" class="logo" width="88" height="39" alt="COG Audio"></a>
</td>
@if ($channel)
<td class="channel" align="right" valign="middle">{{ $channel }}</td>
@endif
</tr>
</table>
<table class="ticks" width="100%" cellpadding="0" cellspacing="0" role="presentation" aria-hidden="true">
<tr>
@for ($i = 0; $i < 31; $i++)
<td class="tick-cell" valign="bottom"><div class="tick {{ $i % 5 === 0 ? 'tick-long' : '' }} {{ $i < 20 ? 'tick-on' : 'tick-off' }}"></div></td>
@endfor
</tr>
</table>
</td>
</tr>
