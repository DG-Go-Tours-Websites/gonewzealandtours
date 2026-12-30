@extends('layouts.admin')
@section('title', 'Integrations')
@section('content')
<h1 class="mb-4 text-2xl font-semibold">Site settings</h1>
@include('admin.partials.settings-tabs')
<form method="POST" action="{{ route('admin.settings.integrations.update') }}" class="space-y-6" autocomplete="off">
    @csrf @method('PUT')

    <section class="a-card">
        <h2 class="mb-1 font-semibold">Google reCAPTCHA v2 ("I'm not a robot")</h2>
        <p class="mb-4 text-sm text-gray-600">Used on every enquiry form. Values saved here override the <code>.env</code> file. If the keys are wrong, no enquiry can be sent.</p>
        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label class="a-label" for="recaptcha_site_key">Site key</label>
                <input class="a-input" id="recaptcha_site_key" name="recaptcha_site_key" value="{{ old('recaptcha_site_key', $values['recaptcha_site_key']) }}">
            </div>
            @include('admin.partials.secret', ['name' => 'recaptcha_secret_key', 'label' => 'Secret key'])
        </div>
    </section>

    <section class="a-card">
        <h2 class="mb-1 font-semibold">GoHighLevel <span class="ml-2 rounded px-2 py-0.5 text-xs {{ $ghlOn ? 'bg-green-100 text-green-900' : 'bg-gray-200 text-gray-800' }}">Sync {{ $ghlOn ? 'ON' : 'OFF' }}</span></h2>
        <p class="mb-4 text-sm text-gray-600">The sync switches on when both a token and a location ID are present. After saving, run <code>php artisan ghl:test</code> and <code>php artisan ghl:setup</code> on the server.</p>
        <div class="grid gap-4 md:grid-cols-2">
            @include('admin.partials.secret', ['name' => 'ghl_api_token', 'label' => 'Private Integration token'])
            <div>
                <label class="a-label" for="ghl_location_id">Location ID</label>
                <input class="a-input" id="ghl_location_id" name="ghl_location_id" value="{{ old('ghl_location_id', $values['ghl_location_id']) }}">
                <p class="mt-1 text-xs text-gray-600">Leave empty to use the <code>.env</code> value.</p>
            </div>
        </div>
    </section>

    <section class="a-card">
        <h2 class="mb-1 font-semibold">Chat bubble (GoHighLevel chat widget)</h2>
        <p class="mb-4 text-sm text-gray-600">Chats started here arrive in the widget's GoHighLevel account. Leave empty to switch the bubble off.</p>
        <label class="a-label" for="chat_widget_id">Widget ID</label>
        <input class="a-input" id="chat_widget_id" name="chat_widget_id" value="{{ old('chat_widget_id', $values['chat_widget_id']) }}">
    </section>

    <section class="a-card">
        <h2 class="mb-1 font-semibold">Sign in with Google (admin)</h2>
        <p class="mb-4 text-sm text-gray-600">Adds a "Sign in with Google" button to the admin login. Only people who already have an admin user (same email) can use it. In Google Cloud Console create an OAuth client (type Web application) and add this redirect address: <code>{{ $googleCallback }}</code>. Leave empty to switch it off.</p>
        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label class="a-label" for="google_client_id">Client ID</label>
                <input class="a-input" id="google_client_id" name="google_client_id" value="{{ old('google_client_id', $values['google_client_id']) }}">
            </div>
            @include('admin.partials.secret', ['name' => 'google_client_secret', 'label' => 'Client secret'])
        </div>
    </section>

    <button class="a-btn">Save integration settings</button>
</form>
@endsection
