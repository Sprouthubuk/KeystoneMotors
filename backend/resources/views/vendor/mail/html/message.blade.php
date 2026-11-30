@php
    $biz = \App\Models\Setting::allValues()['business'] ?? [];
    $site = rtrim(config('app.frontend_url') ?: config('app.url'), '/');
    $siteLabel = preg_replace('#^https?://(www\.)?#', '', $site);
    $address = collect([$biz['address_line_1'] ?? null, $biz['town'] ?? null, $biz['postcode'] ?? null])->filter()->implode(', ');
@endphp
<x-mail::layout>
{{-- Header --}}
<x-slot:header>
<x-mail::header :url="$site">
{{ $biz['name'] ?? config('app.name') }}
</x-mail::header>
</x-slot:header>

{{-- Body --}}
{!! $slot !!}

{{-- Subcopy --}}
@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{!! $subcopy !!}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

{{-- Footer --}}
<x-slot:footer>
<x-mail::footer>
<p class="footer-name">{{ $biz['name'] ?? config('app.name') }}</p>
@if($address)
<p>{{ $address }}</p>
@endif
<p>
@if(!empty($biz['phone']))<a href="tel:{{ preg_replace('/[^\d+]/', '', $biz['phone']) }}">{{ $biz['phone'] }}</a> &nbsp;·&nbsp; @endif
@if(!empty($biz['email']))<a href="mailto:{{ $biz['email'] }}">{{ $biz['email'] }}</a> &nbsp;·&nbsp; @endif
<a href="{{ $site }}">{{ $siteLabel }}</a>
</p>
@if(!empty($biz['company_number']))
<p>Registered in England &amp; Wales, company no. {{ $biz['company_number'] }}</p>
@endif
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
