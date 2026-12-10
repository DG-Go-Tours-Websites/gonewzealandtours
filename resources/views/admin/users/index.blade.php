@extends('layouts.admin')
@section('title', 'Admin users')
@section('content')
<div class="mb-4 flex items-center justify-between gap-2"><h1 class="text-2xl font-semibold">Admin users</h1><a class="a-btn" href="{{ route('admin.users.create') }}">Add admin</a></div>
<div class="a-card overflow-x-auto p-0">
    <table class="a-table">
        <thead><tr><th>Name</th><th>Email</th><th>Actions</th></tr></thead>
        <tbody>
        @foreach ($users as $u)
            <tr><td>{{ $u->name }} @if ($u->is(auth('admin')->user()))<span class="text-xs text-gray-600">(you)</span>@endif</td><td>{{ $u->email }}</td>
                <td class="whitespace-nowrap"><a class="a-btn-ghost !py-1" href="{{ route('admin.users.edit', $u) }}">Edit</a>
                    <form method="POST" action="{{ route('admin.users.destroy', $u) }}" class="inline" onsubmit="return confirm('Move this admin to the Trash?')">@csrf @method('DELETE')<button class="a-btn-danger !py-1">Remove</button></form></td></tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
