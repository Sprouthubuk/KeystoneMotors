<x-mail::message>
# New {{ \App\Models\Enquiry::TYPES[$e->type] ?? 'enquiry' }}

**{{ $e->name }}**
@if($e->phone)
Phone: {{ $e->phone }}
@endif
@if($e->email)
Email: {{ $e->email }}
@endif

@if($e->car)
**Car:** {{ $e->car->full_title }} — £{{ number_format($e->car->price) }}
@endif

@if(!empty($e->details))
<x-mail::table>
| | |
|:--|:--|
@foreach($e->details as $k => $v)
| {{ ucfirst($k) }} | {{ $v }} |
@endforeach
</x-mail::table>
@endif

@if($e->message)
{{ $e->message }}
@endif

@if(!empty($e->photos))
{{ count($e->photos) }} photo(s) attached in the admin.
@endif

<x-mail::button :url="$url">
Open in admin
</x-mail::button>
</x-mail::message>
