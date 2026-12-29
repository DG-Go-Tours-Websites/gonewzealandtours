@extends('layouts.admin')
@section('title', 'Login security')
@section('content')
<h1 class="mb-4 text-2xl font-semibold">Site settings</h1>
@include('admin.partials.settings-tabs')

<form method="POST" action="{{ route('admin.settings.security.update') }}" class="a-card mb-6 space-y-4">
    @csrf @method('PUT')
    <h2 class="font-semibold">Brute-force protection</h2>
    <p class="text-sm text-gray-600">After too many wrong passwords from one IP address the address is locked out. Each repeat doubles the lock (up to 24 hours), and the IP address is emailed to you.</p>
    <div class="grid gap-4 md:grid-cols-2">
        <div>
            <label class="a-label" for="lockout_attempts">Failed attempts before a lock-out</label>
            <input class="a-input" id="lockout_attempts" name="lockout_attempts" type="number" min="2" max="20" value="{{ old('lockout_attempts', $values['attempts']) }}" required>
            <p class="mt-1 text-xs text-gray-600">Counted over {{ \App\Services\LoginGuard::WINDOW_MINUTES }} minutes. 2 to 20.</p>
            @error('lockout_attempts')<p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="a-label" for="lockout_minutes">First lock-out (minutes)</label>
            <input class="a-input" id="lockout_minutes" name="lockout_minutes" type="number" min="1" max="1440" value="{{ old('lockout_minutes', $values['minutes']) }}" required>
            <p class="mt-1 text-xs text-gray-600">1 to 1440.</p>
            @error('lockout_minutes')<p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>@enderror
        </div>
    </div>
    <div>
        <label class="a-label" for="admin_idle_minutes">Sign out after no activity (minutes)</label>
        <input class="a-input md:w-1/2" id="admin_idle_minutes" name="admin_idle_minutes" type="number" min="0" max="1440" value="{{ old('admin_idle_minutes', $values['idle']) }}" required>
        <p class="mt-1 text-xs text-gray-600">An admin who has not clicked or typed for this long is signed out. 0 = never.</p>
        @error('admin_idle_minutes')<p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="a-label" for="lockout_alert_emails">Send lock-out alerts to</label>
        <input class="a-input" id="lockout_alert_emails" name="lockout_alert_emails" value="{{ old('lockout_alert_emails', $values['emails']) }}" placeholder="name@example.com, other@example.com">
        <p class="mt-1 text-xs text-gray-600">One or more addresses, separated by commas. Empty = the enquiry notification address ({{ $fallback ? 'now: '.$fallback : 'none set: nobody is emailed' }}).</p>
        @error('lockout_alert_emails')<p class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>@enderror
    </div>
    <button class="a-btn">Save login security</button>
</form>

<section class="a-card mb-6">
    <h2 class="mb-1 font-semibold">Locked out right now</h2>
    @if ($locked->isEmpty())
        <p class="text-sm text-gray-600">No IP address is locked out.</p>
    @else
        <p class="mb-3 text-sm text-gray-600">These addresses cannot sign in until the time shown. Unblock lets one sign in again straight away.</p>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead><tr class="border-b text-gray-600"><th class="py-2 pr-4">IP address</th><th class="py-2 pr-4">Locked until</th><th class="py-2 pr-4">Times locked</th><th class="py-2"><span class="sr-only">Action</span></th></tr></thead>
                <tbody>
                @foreach ($locked as $row)
                    <tr class="border-b last:border-0">
                        <td class="py-2 pr-4 font-mono">{{ $row->ip }}@if ($row->ip === $myIp) <span class="ml-1 rounded bg-gray-100 px-1.5 text-xs">you</span>@endif</td>
                        <td class="py-2 pr-4">{{ $row->locked_until->format('j M Y, H:i') }} <span class="text-gray-600">({{ $row->locked_until->diffForHumans() }})</span></td>
                        <td class="py-2 pr-4">{{ $row->strikes }}</td>
                        <td class="py-2 text-right">
                            <form method="POST" action="{{ route('admin.settings.security.unblock') }}">@csrf<input type="hidden" name="ip" value="{{ $row->ip }}"><button class="a-btn">Unblock</button></form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

<section class="a-card">
    <h2 class="mb-1 font-semibold">Recent wrong passwords (last 24 hours)</h2>
    @if ($recent->isEmpty())
        <p class="text-sm text-gray-600">None.</p>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead><tr class="border-b text-gray-600"><th class="py-2 pr-4">When</th><th class="py-2 pr-4">IP address</th><th class="py-2">Email tried</th></tr></thead>
                <tbody>
                @foreach ($recent as $r)
                    <tr class="border-b last:border-0"><td class="py-2 pr-4">{{ \Illuminate\Support\Carbon::parse($r->created_at)->format('j M, H:i') }}</td><td class="py-2 pr-4 font-mono">{{ $r->ip }}</td><td class="py-2">{{ $r->email }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
    <p class="mt-3 text-xs text-gray-600">Your address now: <span class="font-mono">{{ $myIp }}</span>. Locked out yourself? Run <code>php artisan admin:unblock --all</code> on the server.</p>
</section>
@endsection
