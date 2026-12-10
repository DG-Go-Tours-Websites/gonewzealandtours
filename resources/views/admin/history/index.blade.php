@extends('layouts.admin')
@section('title', 'History')
@section('content')
@include('admin.partials.history-css')
@php use App\Support\History; @endphp
<div class="mb-2 flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-2xl font-semibold">History</h1>
    <form method="GET" class="flex items-center gap-2">
        <label for="type" class="h-muted text-sm">Show</label>
        <select id="type" name="type" class="a-input" onchange="this.form.submit()">
            <option value="">Everything</option>
            @foreach ($types as $key => $t)<option value="{{ $key }}" @selected($type === $key)>{{ $t['label'] }}</option>@endforeach
        </select>
        <noscript><button class="a-btn-ghost">Filter</button></noscript>
    </form>
</div>
<p class="h-muted mb-3 text-sm">Every change made here, with who and when. You can go back to an earlier version of anything you edited. Deleted packages and admin users wait in the <a class="underline" href="{{ route('admin.trash.index') }}">Trash</a> for {{ History::TRASH_DAYS }} days. History is kept for a year.</p>
<p class="mb-2 text-sm">{{ number_format($rows->total()) }} {{ $rows->total() === 1 ? 'entry' : 'entries' }}</p>
<div class="a-card overflow-x-auto p-0">
    <table class="a-table">
        <thead><tr><th>When (UTC)</th><th>Who</th><th>Action</th><th>Item</th><th>What changed</th></tr></thead>
        <tbody>
        @forelse ($rows as $r)
            @php
                $changes = History::changes($r);
                $inTrash = in_array($r->subject_id, $trashed[$r->type] ?? [], true);
                $canVersion = in_array($r->action, ['updated', 'restored'], true) && ! isset($r->after['_trash']) && ($r->type === 'content' || in_array($r->subject_id, $alive[$r->type] ?? [], true));
            @endphp
            <tr>
                <td class="whitespace-nowrap">{{ $r->created_at->copy()->utc()->format('j M Y, H:i') }}</td>
                <td>{{ $r->admin_name ?: 'System' }}</td>
                <td><span class="h-badge h-{{ $r->action }}">{{ History::ACTIONS[$r->action] ?? $r->action }}</span></td>
                <td><div class="h-muted text-sm">{{ $types[$r->type]['label'] ?? $r->type }}</div><strong>{{ $r->subject_label ?: '—' }}</strong></td>
                <td>
                    @if ($changes)
                        <details class="h-d">
                            <summary>{{ count($changes) }} {{ count($changes) === 1 ? 'change' : 'changes' }}</summary>
                            <table class="h-diff">
                                <thead><tr><th>Field</th><th>Before</th><th>After</th></tr></thead>
                                <tbody>@foreach ($changes as [$label, $b, $a])<tr><td><strong>{{ $label }}</strong></td><td class="h-old">{{ \Illuminate\Support\Str::limit($b, 300) }}</td><td class="h-new">{{ \Illuminate\Support\Str::limit($a, 300) }}</td></tr>@endforeach</tbody>
                            </table>
                        </details>
                    @else
                        <span class="h-muted">—</span>
                    @endif
                    <div class="mt-2">
                        @if ($canVersion)
                            <a class="a-btn-ghost !py-1" href="{{ route('admin.history.show', $r) }}">Restore this version</a>
                        @elseif ($r->action === 'deleted' && $inTrash)
                            <form method="POST" action="{{ route('admin.trash.restore', [$r->type, $r->subject_id]) }}" class="inline">@csrf<button class="a-btn-ghost !py-1">Restore this version</button></form>
                        @elseif ($r->action === 'deleted')
                            <span class="h-muted text-sm">Already restored or deleted for good</span>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="h-muted p-6">Nothing yet. Changes appear here as soon as someone saves something.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@if ($rows->hasPages())
    <div class="h-pager">
        @if ($rows->previousPageUrl())<a class="a-btn-ghost" href="{{ $rows->previousPageUrl() }}">&larr; Newer</a>@endif
        <span class="h-muted self-center text-sm">Page {{ $rows->currentPage() }} of {{ $rows->lastPage() }}</span>
        @if ($rows->nextPageUrl())<a class="a-btn-ghost" href="{{ $rows->nextPageUrl() }}">Older &rarr;</a>@endif
    </div>
@endif
@endsection
