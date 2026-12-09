@props(['url'])
{{-- Branded email header (brain/Features/recovery-email.md). Only this mail view is overridden; the rest stay Laravel's defaults. --}}
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
{{ config('ministry.name') }} – {{ config('ministry.subheader') }}
</a>
</td>
</tr>
