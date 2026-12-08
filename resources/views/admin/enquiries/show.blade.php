@extends('layouts.admin')
@section('title', 'Enquiry #'.$enquiry->id)
@section('content')
<p class="mb-2 text-sm"><a class="text-brand-primary underline" href="{{ route('admin.enquiries.index') }}">&larr; All enquiries</a></p>
<h1 class="mb-6 text-2xl font-semibold">{{ $enquiry->full_name }} <span class="text-base font-normal text-gray-600">· {{ $enquiry->created_at->format('d M Y H:i') }}</span></h1>
<div class="grid gap-6 lg:grid-cols-3">
    <div class="space-y-6 lg:col-span-2">
        <section class="a-card">
            <h2 class="mb-3 font-semibold">Contact</h2>
            <dl class="grid gap-2 text-sm sm:grid-cols-2">
                <div><dt class="text-gray-600">Email</dt><dd>@if ($enquiry->email)<a class="text-brand-primary underline" href="mailto:{{ $enquiry->email }}">{{ $enquiry->email }}</a>@else Not given @endif</dd></div>
                <div><dt class="text-gray-600">Phone</dt><dd>@if ($enquiry->phone)<a class="text-brand-primary underline" href="tel:{{ $enquiry->phone }}">{{ $enquiry->phone }}</a>@else Not given @endif</dd></div>
                <div><dt class="text-gray-600">Form</dt><dd>{{ $enquiry->form_name }}</dd></div>
                <div><dt class="text-gray-600">Package</dt><dd>{{ $enquiry->package_name ?: 'None' }}</dd></div>
                <div><dt class="text-gray-600">Preferred date</dt><dd>{{ $enquiry->preferred_date ?: 'Not given' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-gray-600">Message / special request</dt><dd class="whitespace-pre-line">{{ $enquiry->message ?: 'None' }}</dd></div>
            </dl>
        </section>
        @if ($enquiry->answers)
        <section class="a-card">
            <h2 class="mb-3 font-semibold">Answers</h2>
            <ul class="space-y-1 text-sm">@foreach ($enquiry->answers as $a)<li>{{ $a['label'] }} <strong>{{ $a['value'] }}</strong></li>@endforeach</ul>
        </section>
        @endif
        <section class="a-card">
            <h2 class="mb-3 font-semibold">Consent and origin</h2>
            <dl class="space-y-2 text-sm">
                <div><dt class="text-gray-600">Consent given</dt><dd>{{ $enquiry->consent_given ? 'Yes' : 'No' }}</dd></div>
                @if ($enquiry->consent_text)<div><dt class="text-gray-600">Text the visitor agreed to</dt><dd class="rounded bg-gray-50 p-2">{{ $enquiry->consent_text }}</dd></div>@endif
                <div><dt class="text-gray-600">IP address</dt><dd>{{ $enquiry->ip_address }}</dd></div>
                <div><dt class="text-gray-600">Page</dt><dd class="break-all">{{ $enquiry->page_url }}</dd></div>
                <div><dt class="text-gray-600">User agent</dt><dd class="break-all">{{ $enquiry->user_agent }}</dd></div>
            </dl>
        </section>
        <section class="a-card">
            <h2 class="mb-3 font-semibold">Tracking</h2>
            @if ($enquiry->tracking)<dl class="space-y-0.5 text-sm">@foreach ($enquiry->tracking as $k => $v)<div class="break-all"><span class="text-gray-600">{{ $k }}:</span> {{ $v }}</div>@endforeach</dl>@else<p class="text-sm text-gray-600">None captured</p>@endif
        </section>
    </div>
    <aside class="space-y-6">
        <form method="POST" action="{{ route('admin.enquiries.update', $enquiry) }}" class="a-card space-y-3">
            @csrf @method('PUT')
            <h2 class="font-semibold">Status and notes</h2>
            <div><label class="a-label" for="status">Status</label>
                <select class="a-input" id="status" name="status">@foreach ($statuses as $k => $v)<option value="{{ $k }}" @selected($enquiry->status === $k)>{{ $v }}</option>@endforeach</select></div>
            <div><label class="a-label" for="notes">Internal notes</label><textarea class="a-input" id="notes" name="notes" rows="6">{{ old('notes', $enquiry->notes) }}</textarea></div>
            <button class="a-btn w-full">Save</button>
        </form>
        <section class="a-card text-sm">
            <h2 class="mb-2 font-semibold">GoHighLevel sync</h2>
            <p>Status: <strong>{{ $enquiry->ghl_status }}</strong></p>
            @if ($enquiry->ghl_contact_id)<p class="break-all">Contact ID: {{ $enquiry->ghl_contact_id }}</p>@endif
            @if ($enquiry->ghl_error)<p class="text-red-700">{{ $enquiry->ghl_error }}</p>@endif
            @if ($enquiry->ghl_synced_at)<p class="text-gray-600">Last synced {{ $enquiry->ghl_synced_at->format('d M Y H:i') }}</p>@endif
            <form method="POST" action="{{ route('admin.enquiries.ghl-retry', $enquiry) }}" class="mt-3">@csrf<button class="a-btn-ghost w-full">Retry sync</button></form>
        </section>
        <form method="POST" action="{{ route('admin.enquiries.destroy', $enquiry) }}" onsubmit="return confirm('Delete this enquiry permanently?')">
            @csrf @method('DELETE')<button class="a-btn-danger w-full">Delete enquiry</button>
        </form>
    </aside>
</div>
@endsection
