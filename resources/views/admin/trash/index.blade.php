@extends('layouts.admin')
@section('title', 'Trash')
@section('content')
@include('admin.partials.history-css')
<h1 class="mb-2 text-2xl font-semibold">Trash</h1>
<p class="h-muted mb-4 max-w-2xl text-sm">Deleted packages and admin users are kept here for {{ $days }} days, then removed for good. They are not shown on the website. Enquiries and edits to pages are not kept here (see <a class="underline" href="{{ route('admin.history.index') }}">History</a>).</p>
<div class="a-card overflow-x-auto p-0">
    <table class="a-table">
        <thead><tr><th>Item</th><th>Deleted (UTC)</th><th>Removed for good</th><th></th></tr></thead>
        <tbody>
        @forelse ($items as $i)
            <tr>
                <td><div class="h-muted text-sm">{{ $i['kind'] }}</div><strong>{{ $i['name'] }}</strong></td>
                <td class="whitespace-nowrap">{{ $i['deleted']->copy()->utc()->format('j M Y, H:i') }}</td>
                <td class="whitespace-nowrap">{{ $i['purge']->copy()->utc()->format('j M Y') }}</td>
                <td class="text-right" x-data="{ ask: {{ $errors->has('password') && old('_item') === $i['type'].$i['id'] ? 'true' : 'false' }} }">
                    <div class="flex flex-wrap items-center justify-end gap-2">
                        <form method="POST" action="{{ route('admin.trash.restore', [$i['type'], $i['id']]) }}">@csrf<button class="a-btn-ghost !py-1">Restore</button></form>
                        <button type="button" class="a-btn-danger !py-1" @click="ask = !ask" :aria-expanded="ask">Delete permanently</button>
                    </div>
                    <form method="POST" action="{{ route('admin.trash.destroy', [$i['type'], $i['id']]) }}" x-show="ask" x-cloak style="display:none" class="mt-3 ml-auto max-w-xs text-left">
                        @csrf @method('DELETE')
                        <input type="hidden" name="_item" value="{{ $i['type'].$i['id'] }}">
                        <label class="a-label" for="pw-{{ $i['type'] }}-{{ $i['id'] }}">Your password</label>
                        <input class="a-input w-full" id="pw-{{ $i['type'] }}-{{ $i['id'] }}" type="password" name="password" autocomplete="current-password" required>
                        <button class="a-btn-danger mt-2 !py-1" onclick="return confirm('Delete this for good? It cannot be brought back.')">Delete for good</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="h-muted p-6">The Trash is empty.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
