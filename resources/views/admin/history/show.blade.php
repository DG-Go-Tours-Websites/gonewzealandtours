@extends('layouts.admin')
@section('title', 'Restore a version')
@section('content')
@include('admin.partials.history-css')
<div class="mb-4 flex flex-wrap items-start justify-between gap-3">
    <h1 class="text-2xl font-semibold">Restore a version</h1>
    <a class="a-btn-ghost" href="{{ route('admin.history.index') }}">Back to History</a>
</div>
<p class="mb-4"><strong>{{ $types[$rev->type]['label'] ?? $rev->type }}: {{ $rev->subject_label }}.</strong>
    Change made by {{ $rev->admin_name ?: 'System' }} on {{ $rev->created_at->copy()->utc()->format('j M Y, H:i') }} (UTC).</p>
<div class="mb-4 flex flex-wrap gap-2">
    <a class="{{ $side === 'before' ? 'a-btn' : 'a-btn-ghost' }}" href="{{ route('admin.history.show', [$rev, 'side' => 'before']) }}">As it was before this change</a>
    @if ($rev->action !== 'created')<a class="{{ $side === 'after' ? 'a-btn' : 'a-btn-ghost' }}" href="{{ route('admin.history.show', [$rev, 'side' => 'after']) }}">As it was after this change</a>@endif
</div>
<form method="POST" action="{{ route('admin.history.restore', $rev) }}">
    @csrf
    <input type="hidden" name="side" value="{{ $side }}">
    <div class="a-card overflow-x-auto p-0">
        <table class="a-table h-compare">
            <thead><tr><th>Restore</th><th>Field</th><th>Now</th><th>Version to restore</th></tr></thead>
            <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td>@if ($row['same'])<span class="h-muted text-sm">Same</span>@else<input type="checkbox" name="fields[]" value="{{ $row['key'] }}" checked aria-label="Restore {{ $row['label'] }}">@endif</td>
                    <td><strong>{{ $row['label'] }}</strong></td>
                    <td class="{{ $row['same'] ? 'h-same' : 'h-now' }}">{{ $row['show_now'] }}</td>
                    <td class="{{ $row['same'] ? 'h-same' : 'h-ver' }}">{{ $row['show_value'] }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="h-muted p-6">Nothing in this change can be restored.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if (collect($rows)->contains(fn ($r) => ! $r['same']))
        <div class="mt-4 flex items-center gap-3">
            <button class="a-btn">Restore the ticked fields</button>
            <span class="h-muted text-sm">It goes live on the website at once, and the restore is added to History.</span>
        </div>
    @else
        <p class="h-muted mt-4">The website already has this version.</p>
    @endif
</form>
@endsection
