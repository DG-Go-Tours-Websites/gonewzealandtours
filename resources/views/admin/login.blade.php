<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin login | Go New Zealand Tours</title>
    <style>
        :root { --navy: #183448; --ink: #0f2230; --orange: #ea9216; --soft: #eef2f5; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; font: 16px/1.5 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color: var(--ink); background: var(--navy) url('/wp-content/uploads/2025/09/Mount-Cook-National-Park-1536x864.webp') center / cover no-repeat fixed; }
        body::before { content: ""; position: fixed; inset: 0; background: linear-gradient(100deg, rgba(15, 34, 48, .88) 0%, rgba(24, 52, 72, .55) 55%, rgba(24, 52, 72, .25) 100%); }
        .wrap { position: relative; display: flex; flex-direction: column; min-height: 100vh; padding: 28px clamp(20px, 5vw, 64px); }
        header { display: flex; align-items: center; justify-content: space-between; gap: 16px; }
        header img { display: block; height: 46px; width: auto; }
        .site-link { white-space: nowrap; display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; font-size: 14px; color: #fff; text-decoration: none; border: 1px solid rgba(255, 255, 255, .45); border-radius: 999px; transition: background .15s; }
        .site-link:hover { background: rgba(255, 255, 255, .15); }
        .stage { flex: 1; display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 540px); align-items: center; gap: 48px; padding: 32px clamp(0px, 7vw, 120px) 32px 0; }
        .intro { color: #fff; max-width: 460px; }
        .intro h1 { margin: 0 0 14px; font-size: clamp(30px, 3.2vw, 42px); line-height: 1.15; font-weight: 700; letter-spacing: -.01em; }
        .intro p { margin: 0 0 22px; font-size: 18px; opacity: .9; }
        .chips { display: flex; flex-wrap: wrap; gap: 8px; padding: 0; margin: 0; list-style: none; }
        .chips li { padding: 6px 14px; font-size: 14px; background: rgba(255, 255, 255, .14); border: 1px solid rgba(255, 255, 255, .28); border-radius: 999px; backdrop-filter: blur(4px); }
        .card { padding: 48px 46px 42px; background: #fff; border-radius: 20px; border-top: 6px solid var(--orange); box-shadow: 0 30px 70px rgba(0, 0, 0, .35); }
        .card h2 { margin: 0 0 6px; font-size: 32px; line-height: 1.2; font-weight: 700; color: var(--navy); }
        .card .sub { margin: 0 0 28px; color: #566673; font-size: 17px; }
        .alert { display: flex; gap: 8px; margin: 0 0 18px; padding: 10px 12px; font-size: 14px; color: #8a1f1f; background: #fdecec; border-left: 4px solid #c0392b; border-radius: 6px; }
        .lbl { display: block; margin: 0 0 8px; font-size: 16px; font-weight: 600; color: var(--navy); }
        .field { margin-bottom: 22px; } .box { position: relative; }
        .field .ico { position: absolute; left: 15px; top: 50%; width: 20px; height: 20px; margin-top: -10px; color: #6b8294; pointer-events: none; }
        .field input[type=email], .field input[type=password], .field input[type=text] { width: 100%; height: 58px; padding: 0 52px 0 46px; font: inherit; font-size: 17px; color: var(--ink); background: var(--soft); border: 2px solid transparent; border-radius: 12px; transition: border-color .15s, background .15s; }
        .field input:focus { outline: 0; background: #fff; border-color: var(--navy); }
        .field.err input { border-color: #c0392b; background: #fff; }
        .eye { position: absolute; right: 5px; top: 5px; width: 48px; height: 48px; display: grid; place-items: center; color: #4d6578; background: none; border: 0; border-radius: 10px; cursor: pointer; }
        .eye:hover { background: #dfe7ed; }
        .eye svg { width: 20px; height: 20px; }
        .eye .off { display: none; }
        .eye[aria-pressed=true] .on { display: none; }
        .eye[aria-pressed=true] .off { display: block; }
        .eye:focus-visible, .btn:focus-visible, .site-link:focus-visible, .remember input:focus-visible { outline: 3px solid var(--orange); outline-offset: 2px; }
        .remember { display: flex; align-items: center; gap: 10px; margin: 2px 0 26px; font-size: 16px; color: #3d4f5c; cursor: pointer; }
        .remember input { width: 18px; height: 18px; accent-color: var(--navy); }
        .btn { display: flex; align-items: center; justify-content: center; gap: 10px; width: 100%; height: 60px; font-family: inherit; font-size: 18px; font-weight: 600; color: #fff; background: var(--navy); border: 0; border-radius: 12px; cursor: pointer; transition: background .15s, transform .05s; }
        .btn:hover { background: #10293a; }
        .btn:active { transform: translateY(1px); }
        .btn[disabled] { opacity: .75; cursor: progress; }
        .btn svg { width: 18px; height: 18px; color: var(--orange); }
        @media (max-width: 899px) {
            .stage { grid-template-columns: 1fr; gap: 24px; align-content: center; }
            .intro { display: none; }
            .card { padding: 32px 24px 28px; } .card h2 { font-size: 28px; }
            body::before { background: rgba(15, 34, 48, .72); }
        }
        @media (prefers-reduced-motion: reduce) { * { transition: none !important; } }
    </style>
</head>
<body>
<div class="wrap">
    <header>
        <a href="/" aria-label="Go New Zealand Tours, home"><img src="/wp-content/uploads/2025/09/main-logo-68c26050f2003.webp" width="314" height="68" alt="Go New Zealand Tours"></a>
        <a class="site-link" href="/">&larr; View website</a>
    </header>

    <main class="stage">
        <section class="intro" aria-label="About the admin">
            <h1>Your tours, enquiries and website content.</h1>
            <p>Sign in to update packages, answer enquiries and keep the site fresh.</p>
            <ul class="chips"><li>Packages</li><li>Enquiries</li><li>FAQs</li><li>Quiz</li><li>Site settings</li></ul>
        </section>

        <form method="POST" action="{{ route('admin.login.store') }}" class="card" id="login-form">
            @csrf
            <h2>Admin sign in</h2>
            <p class="sub">Enter your details to continue.</p>
            @error('email')<p class="alert" role="alert">{{ $message }}</p>@enderror

            <div class="field @error('email') err @enderror">
                <label class="lbl" for="email">Email address</label>
                <div class="box">
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" @error('email') aria-invalid="true" @enderror>
                </div>
            </div>

            <div class="field">
                <label class="lbl" for="password">Password</label>
                <div class="box">
                <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                <input id="password" name="password" type="password" required autocomplete="current-password">
                <button type="button" class="eye" id="toggle" aria-controls="password" aria-pressed="false" aria-label="Show password">
                    <svg class="on" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg class="off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3l18 18M10.6 5.1A10 10 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4M6.5 6.6C3.8 8.4 2 12 2 12s3.6 7 10 7a9.7 9.7 0 0 0 4.2-.9M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                </button>
                </div>
            </div>

            <label class="remember"><input type="checkbox" name="remember" value="1"> Keep me signed in on this device</label>
            <button class="btn" id="submit"><span id="submit-text">Sign in</span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button>
            @if (\App\Http\Controllers\Admin\GoogleLoginController::enabled())
            <p style="text-align:center;margin:18px 0 0"><a class="site-link" style="color:var(--navy);border-color:#9fb0bd" href="{{ route('admin.google') }}">Sign in with Google</a></p>
            @endif
        </form>
    </main>
</div>
<script>
    (function () {
        var pw = document.getElementById('password'), t = document.getElementById('toggle');
        t.addEventListener('click', function () {
            var show = pw.type === 'password';
            pw.type = show ? 'text' : 'password';
            t.setAttribute('aria-pressed', show ? 'true' : 'false');
            t.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
        document.getElementById('login-form').addEventListener('submit', function () {
            document.getElementById('submit-text').textContent = 'Signing in…';
            setTimeout(function () { document.getElementById('submit').disabled = true; }, 0);
        });
    })();
</script>
</body>
</html>
