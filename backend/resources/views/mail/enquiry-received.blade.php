<x-mail::message>
# Thanks, {{ $firstName }}

@if($e->type === 'vehicle' && $e->car)
Thanks for your interest in the **{{ $e->car->full_title }}**. We've got your enquiry and we'll be in touch shortly to answer any questions or arrange a viewing.

<x-mail::panel>
@if($carImage)
<img src="{{ $carImage }}" class="car-photo" alt="{{ $e->car->full_title }}">
@endif
**{{ $e->car->full_title }}**<br>
£{{ number_format($e->car->price) }} · {{ number_format($e->car->mileage) }} miles · {{ $e->car->transmission }}<br>
Includes {{ $warrantyMonths }} months' warranty
</x-mail::panel>

<x-mail::button :url="$carUrl">
View the car again
</x-mail::button>
@elseif($e->type === 'valuation')
We've got the details of your car{{ !empty($e->details['registration']) ? ' ('.$e->details['registration'].')' : '' }}. We'll take a look and come back to you with a fair price{{ $e->subject === 'Part exchange' ? ' for your part exchange' : '' }}, with no obligation.

@if(!empty($e->details['Interested in']))
We've also noted you're interested in: {{ $e->details['Interested in'] }}.
@endif

<x-mail::button :url="$site.'/showroom'">
Browse our cars
</x-mail::button>
@else
We've got your message and we'll get back to you as soon as we can.
@endif

@if($note)
{{ $note }}
@endif

## Need us sooner?

@if(!empty($biz['phone']))
Call us on [{{ $biz['phone'] }}](tel:{{ preg_replace('/[^\d+]/', '', $biz['phone']) }}), or just reply to this email.
@else
Just reply to this email and it'll come straight to us.
@endif

@if(!empty($biz['opening_hours']))
<x-mail::table>
| | |
|:--|:--|
@foreach($biz['opening_hours'] as $row)
| {{ $row['days'] }} | {{ $row['hours'] }} |
@endforeach
</x-mail::table>
@endif

<p class="signoff">Thanks,<br>The team at {{ preg_replace('/\s+Ltd\.?$/i', '', $biz['name'] ?? 'Keystone Motor Sales') }}</p>

<x-slot:subcopy>
You're getting this email because you sent us an enquiry on {{ preg_replace('#^https?://(www\.)?#', '', $site) }}. Your details are only used to reply to you – see our [privacy policy]({{ $site }}/privacy).
</x-slot:subcopy>
</x-mail::message>
