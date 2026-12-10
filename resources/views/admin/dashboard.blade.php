@extends('layouts.admin')
@section('title', 'Dashboard')
@section('content')
@php $max = max(1, max($perDay)); $dayKeys = array_keys($perDay); @endphp
<div class="nzd-head">
    <h1 class="nzd-h1">Dashboard</h1>
    <div class="nzd-range" role="group" aria-label="Period">
        @foreach ([7, 30, 90] as $d)<a href="{{ route('admin.dashboard', ['days' => $d]) }}" class="{{ $days === $d ? 'on' : '' }}">{{ $d }} days</a>@endforeach
    </div>
</div>

@if ($unactioned)
<div class="nzd-alert"><strong>Needs your attention</strong><p>{{ $unactioned }} new {{ \Illuminate\Support\Str::plural('enquiry', $unactioned) }} {{ $unactioned === 1 ? 'has' : 'have' }} waited more than 24 hours. <a href="{{ route('admin.enquiries.index', ['status' => 'new']) }}">Open {{ $unactioned === 1 ? 'it' : 'them' }}</a></p></div>
@endif

<div class="nzd-grid nzd-4">
    <div class="nzd-card nzd-stat"><p class="nzd-label">Enquiries, last {{ $days }} days</p><p class="nzd-num">{{ $total }}</p><p class="nzd-sub nzd-good">+{{ $newInPeriod }} new</p></div>
    <div class="nzd-card nzd-stat"><p class="nzd-label">New, not yet actioned</p><p class="nzd-num">{{ $newAll }}</p><p class="nzd-sub"><a href="{{ route('admin.enquiries.index', ['status' => 'new']) }}">Open the inbox &rarr;</a></p></div>
    <div class="nzd-card nzd-stat"><p class="nzd-label">From Google Ads</p><p class="nzd-num">{{ $ads }}</p><p class="nzd-sub">{{ $total ? round($ads / $total * 100) : 0 }}% of enquiries</p></div>
    <div class="nzd-card nzd-stat"><p class="nzd-label">Won</p><p class="nzd-num">{{ $won }}</p><p class="nzd-sub">{{ $total ? round($won / $total * 100) : 0 }}% of enquiries in this period</p></div>
</div>

<div class="nzd-grid nzd-chart-row">
    <div class="nzd-card">
        <h2 class="nzd-h2">Enquiries per day</h2>
        <p class="nzd-max">max {{ max($perDay) }} / day</p>
        <div class="nzd-bars" role="img" aria-label="Enquiries per day">
            @foreach ($perDay as $date => $n)<span class="nzd-bar" style="height: {{ $n ? max(4, round($n / $max * 100)) : 0 }}%" title="{{ \Carbon\Carbon::parse($date)->format('D j M') }}: {{ $n }}"></span>@endforeach
        </div>
        <div class="nzd-axis"><span>{{ \Carbon\Carbon::parse($dayKeys[0])->format('D j M') }}</span><span>{{ \Carbon\Carbon::parse(end($dayKeys))->format('D j M') }}</span></div>
    </div>
    <div class="nzd-card">
        <h2 class="nzd-h2">Pipeline</h2>
        @php $pm = max(1, max($statuses)); @endphp
        @foreach ($statuses as $s => $n)
            <div class="nzd-row"><a href="{{ route('admin.enquiries.index', ['status' => $s]) }}">{{ ucfirst($s) }}</a><span>{{ $n }}</span></div>
            <div class="nzd-track"><i class="nzd-navy" style="width: {{ $n ? max(3, round($n / $pm * 100)) : 0 }}%"></i></div>
        @endforeach
    </div>
</div>

<div class="nzd-grid nzd-4">
    @foreach ([['Where they came from', 'Source / medium (latest touch)', $sources], ['Campaigns', 'utm_campaign', $campaigns], ['Forms', 'Which form was used', $forms], ['Popular journeys', 'Enquiries naming a package', $journeys]] as [$title, $hint, $list])
    <div class="nzd-card">
        <h2 class="nzd-h2 nzd-h2-sm">{{ $title }}</h2><p class="nzd-hint">{{ $hint }}</p>
        @php $lm = max(1, $list->max() ?: 1); @endphp
        @forelse ($list as $name => $n)
            <div class="nzd-row"><span class="nzd-trunc" title="{{ $name }}">{{ $name }}</span><span>{{ $n }}</span></div>
            <div class="nzd-track"><i class="nzd-orange" style="width: {{ max(5, round($n / $lm * 100)) }}%"></i></div>
        @empty<p class="nzd-none">Nothing yet.</p>@endforelse
    </div>
    @endforeach
</div>

<div class="nzd-grid nzd-bottom">
    <div>
        <div class="nzd-titlebar"><h2 class="nzd-h2">Recent enquiries</h2><a href="{{ route('admin.enquiries.index') }}">View all</a></div>
        <div class="nzd-card nzd-table-wrap">
            <table class="nzd-table">
                <thead><tr><th>When</th><th>Name</th><th>Form</th><th>Source</th><th>Status</th></tr></thead>
                <tbody>
                @forelse ($recent as $e)
                    <tr>
                        <td class="nzd-when">{{ $e->created_at->diffForHumans(null, true, true) }} ago</td>
                        <td><a href="{{ route('admin.enquiries.show', $e) }}">{{ $e->full_name }}</a>@if ($e->email)<small>{{ $e->email }}</small>@endif</td>
                        <td>{{ $e->form_name }}</td>
                        <td>{{ $sourceOf($e) }}</td>
                        <td><span class="nzd-pill nzd-pill-{{ $e->status }}">{{ ucfirst($e->status) }}</span></td>
                    </tr>
                @empty<tr><td colspan="5">No enquiries yet. Forms on the website save here.</td></tr>@endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div>
        <h2 class="nzd-h2 nzd-titlebar">Site health</h2>
        <div class="nzd-card nzd-health">
            @foreach ($health as $h)
            <div class="nzd-hrow">
                <span class="nzd-dot {{ $h['ok'] ? 'ok' : 'warn' }}">{{ $h['ok'] ? '✓' : '!' }}</span>
                <div><strong class="{{ $h['ok'] ? '' : 'nzd-b' }}">{{ $h['title'] }}</strong>@unless ($h['ok'])<small>{{ $h['hint'] }} <a href="{{ $h['fix'] }}">Fix</a></small>@endunless</div>
            </div>
            @endforeach
        </div>
        <div class="nzd-actions">
            <a href="{{ route('admin.packages.create') }}">New package</a>
            <a href="{{ route('admin.history.index') }}">History</a>
            <a href="/" target="_blank" rel="noopener">View site</a>
        </div>
    </div>
</div>
@endsection
