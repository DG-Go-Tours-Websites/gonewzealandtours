<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin login | Go New Zealand Tours</title>
    <style>
        :root { --navy: #183448; --ink: #0f2230; --orange: #ea9216; --line: #c3ccd4; --tint: #f3efe8; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; font: 16px/1.5 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color: var(--ink); background: var(--tint); }
        .split { display: grid; grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr); min-height: 100vh; }
        .hero { position: relative; display: flex; flex-direction: column; justify-content: space-between; gap: 32px; padding: 40px 56px; color: #fff; background: var(--navy) url('/wp-content/uploads/2025/09/Mount-Cook-National-Park-1536x864.webp') center / cover no-repeat; }
        .hero::before { content: ""; position: absolute; inset: 0; background: linear-gradient(180deg, rgba(24, 52, 72, .78), rgba(24, 52, 72, .45) 45%, rgba(24, 52, 72, .85)); }
        .hero > * { position: relative; }
        .hero img { display: block; height: 52px; width: auto; }
        .eyebrow { margin: 0 0 18px; font-size: 13px; letter-spacing: .22em; text-transform: uppercase; opacity: .9; }
        .hero h1 { margin: 0 0 16px; max-width: 14ch; font: 600 clamp(32px, 4vw, 52px)/1.12 Georgia, "Times New Roman", serif; }
        .hero p { margin: 0; max-width: 34ch; font-size: 18px; opacity: .92; }
        .hero small { font-size: 14px; opacity: .8; }
        .panel { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 20px; padding: 40px 24px; }
        .card { width: 100%; max-width: 440px; padding: 40px; background: #fff; border-radius: 16px; box-shadow: 0 24px 60px rgba(24, 52, 72, .14); }
        .card h2 { margin: 0 0 6px; font: 600 30px/1.2 Georgia, "Times New Roman", serif; color: var(--navy); }
        .card .sub { margin: 0 0 24px; color: #4a5a66; }
        .alert { margin: 0 0 18px; padding: 10px 14px; border-radius: 8px; font-size: 15px; color: #8a1f1f; background: #fdecec; border: 1px solid #f3b7b7; }
        label.lbl { display: block; margin: 0 0 6px; font-weight: 600; font-size: 15px; color: var(--navy); }
        .field { position: relative; margin-bottom: 18px; }
        .field svg.ico { position: absolute; left: 14px; top: 50%; width: 20px; height: 20px; margin-top: -10px; color: #5b7384; pointer-events: none; }
        .field input[type=email], .field input[type=password], .field input[type=text] { width: 100%; height: 52px; padding: 0 76px 0 44px; font: inherit; color: var(--ink); background: #fff; border: 1px solid var(--line); border-radius: 10px; transition: border-color .15s, box-shadow .15s; }
        .field input:focus { outline: 0; border-color: var(--orange); box-shadow: 0 0 0 3px rgba(234, 146, 22, .3); }
        .field.err input { border-color: #c0392b; }
        .toggle { position: absolute; right: 6px; top: 6px; height: 40px; padding: 0 12px; font-family: inherit; font-size: 12px; font-weight: 600; letter-spacing: .08em; color: #2f5169; background: none; border: 0; border-radius: 8px; cursor: pointer; }
        .toggle:hover { background: #eef3f6; }
        .toggle:focus-visible, .btn:focus-visible, .back:focus-visible, .remember input:focus-visible { outline: 3px solid var(--navy); outline-offset: 2px; }
        .remember { display: flex; align-items: center; gap: 10px; margin: 4px 0 22px; font-size: 15px; cursor: pointer; }
        .remember input { width: 18px; height: 18px; accent-color: var(--navy); }
        .btn { width: 100%; height: 54px; font-family: inherit; font-size: 17px; font-weight: 600; letter-spacing: .04em; color: var(--ink); background: var(--orange); border: 0; border-radius: 10px; cursor: pointer; transition: filter .15s, transform .05s; }
        .btn:hover { filter: brightness(.95); }
        .btn:active { transform: translateY(1px); }
        .btn[disabled] { opacity: .7; cursor: progress; }
        .back { font-size: 15px; color: var(--navy); }
        @media (max-width: 899px) {
            .split { grid-template-columns: 1fr; }
            .hero { padding: 24px; gap: 16px; }
            .hero .copy, .hero small { display: none; }
            .hero img { height: 40px; }
            .panel { padding: 24px 16px 40px; }
            .card { padding: 28px 22px; margin-top: -8px; }
        }
        @media (prefers-reduced-motion: reduce) { * { transition: none !important; } }
    </style>
</head>
<body>
<div class="split">
    <section class="hero" aria-label="Go New Zealand Tours">
        <a href="/" aria-label="Go New Zealand Tours, back to the website"><img src="/wp-content/uploads/2025/09/main-logo-68c26050f2003.webp" width="314" height="68" alt="Go New Zealand Tours"></a>
        <div class="copy">
            <p class="eyebrow">Website admin</p>
            <h1>Plan less. Welcome more travelers.</h1>
            <p>Packages, enquiries and everything on the site, in one place.</p>
        </div>
        <small>&copy; {{ date('Y') }} Go New Zealand Tours</small>
    </section>

    <main class="panel">
        <form method="POST" action="{{ route('admin.login.store') }}" class="card" id="login-form">
            @csrf
            <h2>Welcome back</h2>
            <p class="sub">Sign in to manage Go New Zealand Tours.</p>
            @error('email')<p class="alert" role="alert">{{ $message }}</p>@enderror

            <div class="field @error('email') err @enderror">
                <label class="lbl" for="email">Email</label>
                <div style="position:relative">
                    <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" @error('email') aria-invalid="true" @enderror>
                </div>
            </div>

            <div class="field">
                <label class="lbl" for="password">Password</label>
                <div style="position:relative">
                    <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                    <input id="password" name="password" type="password" required autocomplete="current-password">
                    <button type="button" class="toggle" id="toggle" aria-controls="password" aria-pressed="false">SHOW</button>
                </div>
            </div>

            <label class="remember"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
            <button class="btn" id="submit">Sign in</button>
        </form>
        <a class="back" href="/">&larr; Back to the website</a>
    </main>
</div>
<script>
    (function () {
        var pw = document.getElementById('password'), t = document.getElementById('toggle');
        t.addEventListener('click', function () {
            var show = pw.type === 'password';
            pw.type = show ? 'text' : 'password';
            t.textContent = show ? 'HIDE' : 'SHOW';
            t.setAttribute('aria-pressed', show ? 'true' : 'false');
        });
        document.getElementById('login-form').addEventListener('submit', function () {
            var b = document.getElementById('submit'); b.textContent = 'Signing in…'; setTimeout(function () { b.disabled = true; }, 0);
        });
    })();
</script>
</body>
</html>
