@props(['facts'])
<table class="facts" width="100%" cellpadding="0" cellspacing="0" role="presentation">
@foreach ($facts as $fact)
<tr>
<td class="fact-label" width="104" valign="top">{{ $fact['label'] }}</td>
<td class="fact-value" valign="top">{{ $fact['value'] }}</td>
</tr>
@endforeach
</table>
