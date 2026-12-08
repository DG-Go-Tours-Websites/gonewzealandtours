@extends('layouts.admin')
@section('title', 'Dashboard')
@section('content')
<h1 class="mb-6 text-2xl font-semibold">Dashboard</h1>
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <div class="a-card"><p class="text-sm text-gray-600">Enquiries this week</p><p class="text-3xl font-semibold">{{ $thisWeek }}</p></div>
    <div class="a-card"><p class="text-sm text-gray-600">New (not yet contacted)</p><p class="text-3xl font-semibold">{{ $new }}</p></div>
    <div class="a-card"><p class="text-sm text-gray-600">Unactioned for over 24 hours</p><p class="text-3xl font-semibold {{ $unactioned ? 'text-brand-secondary' : '' }}">{{ $unactioned }}</p></div>
    <div class="a-card"><p class="text-sm text-gray-600">Packages / pages on the website</p><p class="text-3xl font-semibold">{{ $packages }} / {{ $pages }}</p>@if ($hidden)<p class="text-xs text-gray-600">{{ $hidden }} switched off</p>@endif</div>
</div>
<div class="mt-6 flex flex-wrap gap-2">
    <a class="a-btn" href="{{ route('admin.enquiries.index', ['status' => 'new']) }}">New enquiries</a>
    <a class="a-btn-ghost" href="{{ route('admin.packages.create') }}">Add a package</a>
    <a class="a-btn-ghost" href="{{ route('admin.pages.index') }}">Edit pages</a>
    <a class="a-btn-ghost" href="{{ route('admin.settings.edit') }}">Site settings</a>
</div>
<h2 class="mb-3 mt-8 text-lg font-semibold">Recent enquiries</h2>
<div class="a-card overflow-x-auto p-0">
    <table class="a-table">
        <thead><tr><th>Date</th><th>Name</th><th>Form</th><th>Package</th><th>Status</th></tr></thead>
        <tbody>
        @forelse ($recent as $e)
            <tr><td>{{ $e->created_at->format('d M H:i') }}</td><td><a class="text-brand-primary underline" href="{{ route('admin.enquiries.show', $e) }}">{{ $e->full_name }}</a></td><td>{{ $e->form_name }}</td><td>{{ $e->package_name }}</td><td>{{ ucfirst($e->status) }}</td></tr>
        @empty<tr><td colspan="5">No enquiries yet. Forms on the website save here.</td></tr>@endforelse
        </tbody>
    </table>
</div>
@endsection
