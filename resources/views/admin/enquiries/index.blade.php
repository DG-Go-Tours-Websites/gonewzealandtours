@extends('layouts.admin')
@section('title', 'Enquiries')
@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-2">
    <h1 class="text-2xl font-semibold">Enquiries</h1>
    <a class="a-btn-ghost" href="{{ route('admin.enquiries.export', request()->query()) }}">Export CSV (current filter)</a>
</div>
<form method="get" class="a-card mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-6" aria-label="Filter enquiries">
    <div class="lg:col-span-2"><label class="a-label" for="q">Search</label><input class="a-input" id="q" name="q" value="{{ request('q') }}" placeholder="Name, email, phone, package"></div>
    <div><label class="a-label" for="status">Status</label>
        <select class="a-input" id="status" name="status"><option value="">All</option>@foreach ($statuses as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select></div>
    <div><label class="a-label" for="form">Form</label>
        <select class="a-input" id="form" name="form"><option value="">All</option>@foreach ($forms as $f)<option @selected(request('form') === $f)>{{ $f }}</option>@endforeach</select></div>
    <div><label class="a-label" for="from">From</label><input class="a-input" type="date" id="from" name="from" value="{{ request('from') }}"></div>
    <div><label class="a-label" for="to">To</label><input class="a-input" type="date" id="to" name="to" value="{{ request('to') }}"></div>
    <div class="flex items-end gap-2 lg:col-span-6"><button class="a-btn">Filter</button><a class="a-btn-ghost" href="{{ route('admin.enquiries.index') }}">Reset</a></div>
</form>
<div class="a-card overflow-x-auto p-0">
    <table class="a-table">
        <thead><tr><th>Date</th><th>Name</th><th>Contact</th><th>Form / package</th><th>Source</th><th>Status</th><th>GHL</th></tr></thead>
        <tbody>
        @forelse ($enquiries as $e)
            <tr>
                <td class="whitespace-nowrap">{{ $e->created_at->format('d M Y H:i') }}</td>
                <td><a class="font-medium text-brand-primary underline" href="{{ route('admin.enquiries.show', $e) }}">{{ $e->full_name }}</a></td>
                <td>{{ $e->email }}<br><span class="text-gray-600">{{ $e->phone }}</span></td>
                <td>{{ $e->form_name }}@if ($e->package_name)<br><span class="text-gray-600">{{ $e->package_name }}</span>@endif</td>
                <td>{{ $e->tracking['utm_source'] ?? '' }}</td>
                <td>{{ ucfirst($e->status) }}</td>
                <td>{{ $e->ghl_status }}</td>
            </tr>
        @empty<tr><td colspan="7">No enquiries match.</td></tr>@endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $enquiries->links() }}</div>
@endsection
