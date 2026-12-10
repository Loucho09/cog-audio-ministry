@props(['title' => config('ministry.name')])
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<title>{{ $title }}</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<meta name="color-scheme" content="light dark">
<meta name="supported-color-schemes" content="light dark">
{{-- These two blocks cannot be written into the tags. Everything else is in themes/default.css. --}}
<style>
@media only screen and (max-width: 480px) {
.outer { padding: 16px 10px 28px !important; }
.header { padding: 22px 20px 16px !important; }
.content-cell { padding: 28px 20px 30px !important; }
.footer { padding: 18px 20px 0 !important; }
h1 { font-size: 24px !important; }
}
@media (prefers-color-scheme: dark) {
body, .wrapper, .outer { background-color: #0B1120 !important; }
.header { background-color: #050A16 !important; }
.content-cell { background-color: #131C2E !important; border-color: #2A3650 !important; }
h1, .fact-value { color: #E2E8F0 !important; }
p, li { color: #C9D2DF !important; }
.fact-label, .footer p { color: #94A3B8 !important; }
.facts, .facts td { border-color: #2A3650 !important; }
a { color: #38BDF8 !important; }
a.button { background-color: #E2E8F0 !important; border-color: #E2E8F0 !important; color: #0B1120 !important; }
}
</style>
{!! $head ?? '' !!}
</head>
<body>
<table class="wrapper" width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="outer" align="center">
<!--[if mso]><table width="600" align="center" cellpadding="0" cellspacing="0" role="presentation"><tr><td><![endif]-->
<table class="card" width="100%" cellpadding="0" cellspacing="0" role="presentation">
{!! $header ?? '' !!}
<tr>
<td class="content-cell">
{!! Illuminate\Mail\Markdown::parse($slot) !!}
</td>
</tr>
{!! $footer ?? '' !!}
</table>
<!--[if mso]></td></tr></table><![endif]-->
</td>
</tr>
</table>
</body>
</html>
