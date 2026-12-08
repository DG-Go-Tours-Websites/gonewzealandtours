<x-mail::message>
# New enquiry

**{{ $enquiry->full_name }}**
Email: {{ $enquiry->email }}
Phone: {{ $enquiry->phone }}
Form: {{ $enquiry->form_name }}
@if ($enquiry->package_name)
Package: {{ $enquiry->package_name }}
@endif
@if ($enquiry->preferred_date)
Preferred date: {{ $enquiry->preferred_date }}
@endif
@if ($enquiry->message)

Message: {{ $enquiry->message }}
@endif
@if ($enquiry->answers)

## Answers
@foreach ($enquiry->answers as $a)
- {{ $a['label'] }}: {{ $a['value'] }}
@endforeach
@endif

<x-mail::button :url="url('/admin/enquiries/'.$enquiry->id)">View in admin</x-mail::button>
</x-mail::message>
