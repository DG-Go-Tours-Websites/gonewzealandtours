<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin login | Go New Zealand Tours</title>
    <link rel="stylesheet" href="/admin-assets/admin.css">
</head>
<body class="flex min-h-screen items-center justify-center bg-brand-tint p-4">
    <form method="POST" action="{{ route('admin.login.store') }}" class="a-card w-full max-w-sm space-y-4">
        @csrf
        <h1 class="text-xl font-semibold">Admin login</h1>
        @error('email')<p class="rounded bg-red-50 p-2 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
        <div><label class="a-label" for="email">Email</label><input class="a-input" id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"></div>
        <div><label class="a-label" for="password">Password</label><input class="a-input" id="password" name="password" type="password" required autocomplete="current-password"></div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
        <button class="a-btn w-full">Log in</button>
    </form>
</body>
</html>
