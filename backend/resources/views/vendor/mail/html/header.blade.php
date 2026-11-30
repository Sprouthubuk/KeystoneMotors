@props(['url'])
<tr>
<td class="header" align="center">
<table class="header-inner" align="center" width="600" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td align="center">
<a href="{{ $url }}" target="_blank" rel="noopener">
<img src="{{ rtrim(config('app.url'), '/') }}/images/keystone-logo.png" class="logo" width="230" alt="{{ \App\Models\Setting::get('business.name') ?: config('app.name') }}">
</a>
</td>
</tr>
</table>
</td>
</tr>
