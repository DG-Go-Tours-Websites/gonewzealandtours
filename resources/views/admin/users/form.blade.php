@extends('layouts.admin')
@php $isNew = ! $user->exists; @endphp
@section('title', $isNew ? 'Add admin' : 'Edit admin')
@section('content')
<p class="mb-2 text-sm"><a class="text-brand-primary underline" href="{{ route('admin.users.index') }}">&larr; Admin users</a></p>
<h1 class="mb-6 text-2xl font-semibold">{{ $isNew ? 'Add admin' : 'Edit admin' }}</h1>
<form method="POST" action="{{ $isNew ? route('admin.users.store') : route('admin.users.update', $user) }}" class="a-card max-w-xl space-y-4">
    @csrf @if (! $isNew) @method('PUT') @endif
    <div><label class="a-label" for="name">Name</label><input class="a-input" id="name" name="name" value="{{ old('name', $user->name) }}" required></div>
    <div><label class="a-label" for="email">Email</label><input class="a-input" type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required></div>
    <div><label class="a-label" for="password">{{ $isNew ? 'Password' : 'New password (leave empty to keep the current one)' }}</label><input class="a-input" type="password" id="password" name="password" autocomplete="new-password" @required($isNew)>
        <p class="mt-1 text-xs text-gray-600">At least 10 characters, with letters and numbers.</p></div>
    <button class="a-btn">Save</button>
</form>
@endsection
