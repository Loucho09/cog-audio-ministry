@props(['url'])
<table class="action" align="left" width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td align="left">
<a href="{{ $url }}" class="button" target="_blank" rel="noopener">{!! $slot !!}</a>
</td>
</tr>
</table>
