@php
    $phone = \App\Models\SiteSetting::get('phone') ?: '1-800-686-5645';
    $href = \App\Models\SiteSetting::get('phone_href') ?: $phone;
@endphp
<!doctype html>
<html lang="en-NZ">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, follow">
    <title>Page not found | Go New Zealand Tours</title>
    <meta name="description" content="That page could not be found. Browse Go New Zealand Tours self-drive, chauffeur-driven and coach tours instead.">
    <link rel="icon" href="/favicon.ico">
    <style>
        :root { --navy: #183448; --ink: #0f2230; --orange: #ea9216; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; font: 16px/1.5 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color: var(--ink); background: var(--navy) url('/wp-content/uploads/2025/09/Mount-Cook-National-Park-1536x864.webp') center / cover no-repeat; }
        body::before { content: ""; position: fixed; inset: 0; background: linear-gradient(180deg, rgba(15, 34, 48, .82), rgba(15, 34, 48, .6)); }
        .wrap { position: relative; display: flex; flex-direction: column; min-height: 100vh; padding: 24px clamp(20px, 5vw, 64px); }
        header img { display: block; height: 46px; width: auto; }
        main { flex: 1; display: grid; place-items: center; padding: 28px 0; }
        .card { width: 100%; max-width: 720px; padding: 44px clamp(24px, 5vw, 52px); text-align: center; background: #fff; border-radius: 20px; border-top: 6px solid var(--orange); box-shadow: 0 30px 70px rgba(0, 0, 0, .35); }
        .code { margin: 0; font-size: 14px; font-weight: 700; letter-spacing: .14em; text-transform: uppercase; color: #9a5a06; }
        h1 { margin: 6px 0 10px; font-size: clamp(28px, 4vw, 38px); line-height: 1.15; color: var(--navy); }
        p { margin: 0 0 24px; font-size: 18px; color: #475966; }
        .grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; margin: 0 0 26px; padding: 0; list-style: none; }
        .grid a { display: block; padding: 14px 16px; font-weight: 600; color: var(--navy); text-decoration: none; background: #eef2f5; border: 2px solid transparent; border-radius: 12px; }
        .grid a:hover, .grid a:focus-visible { border-color: var(--orange); background: #fff; outline: 0; }
        .grid small { display: block; font-weight: 400; color: #566673; }
        @media (max-width: 560px) { .grid { grid-template-columns: 1fr; } }
        .home { display: inline-block; padding: 15px 32px; font-size: 17px; font-weight: 700; color: #fff; text-decoration: none; background: var(--navy); border-radius: 12px; }
        .home:hover, .home:focus-visible { background: #0f2230; outline: 3px solid var(--orange); outline-offset: 2px; }
        .help { margin: 24px 0 0; font-size: 16px; }
        .help a { color: var(--navy); font-weight: 600; }
        footer { position: relative; text-align: center; font-size: 14px; color: rgba(255, 255, 255, .8); }
    </style>
</head>
<body>
<div class="wrap">
    <header><a href="/"><img src="/wp-content/uploads/2025/09/main-logo-68c26050f2003.webp" alt="Go New Zealand Tours" width="160" height="46"></a></header>
    <main>
        <section class="card">
            <p class="code">Error 404</p>
            <h1>We can't find that page</h1>
            <p>The link may be out of date or mistyped. Here is where most visitors go next.</p>
            <ul class="grid">
                <li><a href="/self-drive/">Self-drive tours<small>Go at your own pace</small></a></li>
                <li><a href="/chauffeur-driven/">Chauffeur-driven<small>Private driver and guide</small></a></li>
                <li><a href="/coach-tours/">Coach tours<small>Guided small groups</small></a></li>
                <li><a href="/blog/">Travel guides<small>Tips and ideas</small></a></li>
            </ul>
            <a class="home" href="/">Back to the home page</a>
            <p class="help">Need a hand? <a href="/contact-us/">Contact us</a> or call <a href="tel:{{ str_replace(' ', '', $href) }}">{{ $phone }}</a>.</p>
        </section>
    </main>
    <footer>&copy; {{ date('Y') }} Go New Zealand Tours</footer>
</div>
</body>
</html>
