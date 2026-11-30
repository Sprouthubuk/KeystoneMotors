@php
    $label = match ($e->type) {
        'vehicle' => 'New car enquiry',
        'valuation' => $e->subject === 'Part exchange' ? 'New part exchange request' : 'New valuation request',
        default => 'New website enquiry',
    };
@endphp
<x-mail::message>
# {{ $label }}

<p class="muted">Sent from the website {{ $e->created_at?->timezone('Europe/London')->format('l j F, g:ia') }}</p>

<x-mail::table>
| | |
|:--|:--|
| Name | **{{ $e->name }}** |
@if($e->phone)
| Phone | [{{ $e->phone }}]({{ $telHref }}) |
@endif
@if($e->email)
| Email | [{{ $e->email }}](mailto:{{ $e->email }}) |
@endif
@if($e->subject && $e->type === 'contact')
| About | {{ $e->subject }} |
@endif
@foreach(($e->details ?? []) as $k => $v)
| {{ $k === 'registration' ? 'Registration' : ucfirst($k) }} | {{ $v }} |
@endforeach
</x-mail::table>

@if($e->car)
<x-mail::panel>
@if($carImage)
<img src="{{ $carImage }}" class="car-photo" alt="{{ $e->car->full_title }}">
@endif
**{{ $e->car->full_title }}**<br>
£{{ number_format($e->car->price) }} · {{ number_format($e->car->mileage) }} miles · {{ $e->car->transmission }} · {{ $e->car->fuel_type }}<br>
[View the car on the website]({{ $carUrl }})
</x-mail::panel>
@endif

@if($e->message)
## Message

{!! nl2br(e($e->message)) !!}
@endif

@if(!empty($photos))
## Photos ({{ count($photos) }})

@foreach($photos as $i => $p)
[Photo {{ $i + 1 }}]({{ $p }})@if(!$loop->last) &nbsp;·&nbsp; @endif
@endforeach
@endif

<x-mail::button :url="$adminUrl">
Open in admin
</x-mail::button>

<x-slot:subcopy>
@if($e->email)
Hit reply to answer {{ $e->name }} directly. Your reply goes to {{ $e->email }}.
@else
{{ $e->name }} didn't leave an email address, so give them a call.
@endif
</x-slot:subcopy>
</x-mail::message>
