@extends('layouts.admin')
@section('title', 'Media')
@section('content')
<style>
    .mm-bar { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin-bottom: 14px; }
    .mm-bar h1 { margin: 0 auto 0 0; }
    .mm-tabs { display: flex; flex-wrap: wrap; gap: 6px; margin: 0 0 14px; }
    .mm-tabs a { white-space: nowrap; padding: 6px 14px; border-radius: 999px; font-size: 14px; background: #fff; border: 1px solid #d5d0c8; color: #183448; text-decoration: none; }
    .mm-tabs a[aria-current=true] { background: #183448 !important; color: #fff !important; border-color: #183448; font-weight: 600; }
    .mm-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 10px; }
    .mm-tile { position: relative; padding: 0; border: 2px solid transparent; border-radius: 10px; overflow: hidden; background: #e4e0d8; cursor: pointer; aspect-ratio: 1; display: block; width: 100%; }
    .mm-tile img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .mm-tile:hover, .mm-tile:focus-visible { border-color: #183448; outline: none; box-shadow: 0 0 0 3px rgba(24,52,72,.25); }
    .mm-tile .mm-warn { position: absolute; left: 6px; bottom: 6px; padding: 2px 8px; font-size: 11px; font-weight: 600; color: #5a3200; background: #ffe2b0; border-radius: 999px; }
    .mm-tile .mm-site { position: absolute; right: 6px; top: 6px; padding: 2px 8px; font-size: 11px; color: #fff; background: rgba(24,52,72,.78); border-radius: 999px; }
    .mm-drop { display: none; position: fixed; inset: 0; z-index: 50; align-items: center; justify-content: center; font-size: 26px; font-weight: 600; color: #fff; background: rgba(24,52,72,.88); }
    .mm-drop.on { display: flex; }
    dialog.mm-dlg { width: min(980px, 94vw); max-height: 92vh; padding: 0; border: 0; border-radius: 16px; overflow: auto; box-shadow: 0 30px 80px rgba(0,0,0,.4); }
    dialog.mm-dlg::backdrop { background: rgba(15,34,48,.6); }
    .mm-dlg-in { display: grid; grid-template-columns: minmax(0, 1.3fr) minmax(0, 1fr); }
    .mm-prev { display: grid; place-items: center; padding: 16px; background: #1b2a35; min-height: 260px; }
    .mm-prev img { max-width: 100%; max-height: 74vh; border-radius: 6px; background: repeating-conic-gradient(#2a3a46 0 25%, #1b2a35 0 50%) 0 0 / 16px 16px; }
    .mm-side { padding: 22px; display: flex; flex-direction: column; gap: 10px; }
    .mm-side dl { display: grid; grid-template-columns: auto 1fr; gap: 2px 12px; margin: 0; font-size: 13px; color: #566673; }
    .mm-side dd { margin: 0; color: #183448; word-break: break-all; }
    .mm-addr { display: flex; gap: 6px; }
    @media (max-width: 760px) { .mm-dlg-in { grid-template-columns: 1fr; } }
</style>

<form id="mm-up" method="POST" action="{{ route('admin.media.store') }}" enctype="multipart/form-data" hidden>@csrf<input type="file" id="mm-files" name="files[]" accept="image/jpeg,image/png,image/webp" multiple></form>
<form id="mm-import" method="POST" action="{{ route('admin.media.import') }}" hidden>@csrf</form>

<div class="mm-bar">
    <h1 class="text-2xl font-semibold">Media <span class="text-base font-normal text-gray-600">({{ number_format($counts['all']) }})</span></h1>
    <button type="button" class="a-btn" onclick="document.getElementById('mm-files').click()">Upload images</button>
    <button type="submit" form="mm-import" class="a-btn-ghost" title="Lists the website's pictures and anything uploaded before this screen existed. Safe to press again.">Add existing images</button>
</div>
<p class="mb-3 text-sm text-gray-600">Click a picture to describe it, copy its address or delete it. You can also drag pictures onto this page to upload them (JPG, PNG or WebP, up to 6 MB each).</p>

<form method="GET" class="mb-3 flex gap-2">
    <input type="hidden" name="show" value="{{ $show }}">
    <label class="sr-only" for="q">Search</label><input class="a-input" id="q" name="q" value="{{ $q }}" placeholder="Search by file name or description"><button class="a-btn-ghost">Search</button>
</form>
<nav class="mm-tabs" aria-label="Filter">
    @foreach (['all' => 'All', 'missing' => 'No description', 'site' => 'Website pictures', 'uploads' => 'My uploads'] as $k => $label)
        <a href="{{ route('admin.media.index', array_filter(['show' => $k === 'all' ? null : $k, 'q' => $q ?: null])) }}" @if ($show === $k) aria-current="true" @endif>{{ $label }} ({{ number_format($counts[$k]) }})</a>
    @endforeach
</nav>

@if ($items->isEmpty())
    <p class="a-card text-sm text-gray-600">Nothing here. @if ($counts['all'] === 0) Press <strong>Add existing images</strong> to list the website's pictures, or <strong>Upload images</strong> to add new ones. @endif</p>
@else
<div class="mm-grid">
    @foreach ($items as $m)
        <button type="button" class="mm-tile" data-id="{{ $m->id }}"
            data-url="{{ $m->url() }}" data-thumb="{{ $m->thumbUrl() }}" data-alt="{{ $m->alt }}" data-credit="{{ $m->credit }}"
            data-name="{{ basename($m->path) }}" data-size="{{ $m->width }} × {{ $m->height }}" data-date="{{ $m->created_at?->format('j M Y') }}"
            data-site="{{ $m->isSite() ? 1 : 0 }}" data-update="{{ route('admin.media.update', $m) }}" data-delete="{{ route('admin.media.destroy', $m) }}"
            aria-label="Open {{ basename($m->path) }}">
            <img src="{{ $m->thumbUrl() }}" alt="{{ $m->alt }}" loading="lazy" width="150" height="150">
            @if (! $m->alt)<span class="mm-warn">No description</span>@endif
            @if ($m->isSite())<span class="mm-site">Website</span>@endif
        </button>
    @endforeach
</div>
<div class="mt-4">{{ $items->links() }}</div>
@endif

<dialog class="mm-dlg" id="mm-dlg" aria-label="Picture details">
    <div class="mm-dlg-in">
        <div class="mm-prev"><img id="d-img" alt=""></div>
        <div class="mm-side">
            <dl><dt>File</dt><dd id="d-name"></dd><dt>Size</dt><dd id="d-size"></dd><dt>Added</dt><dd id="d-date"></dd><dt>Used as</dt><dd id="d-kind"></dd></dl>
            <form method="POST" id="d-update" class="space-y-2">@csrf @method('PUT')
                <label class="a-label" for="d-alt">Description (read out by screen readers, helps search engines)</label>
                <textarea class="a-input" id="d-alt" name="alt" rows="3" maxlength="200"></textarea>
                <label class="a-label" for="d-credit">Credit (optional)</label>
                <input class="a-input" id="d-credit" name="credit" maxlength="200">
                <button class="a-btn">Save</button>
            </form>
            <div>
                <label class="a-label" for="d-url">Picture address</label>
                <div class="mm-addr"><input class="a-input" id="d-url" readonly><button type="button" class="a-btn-ghost" id="d-copy">Copy</button></div>
            </div>
            <div class="mt-auto flex flex-wrap items-center gap-2 pt-2">
                <a class="a-btn-ghost" id="d-open" target="_blank" rel="noopener">Open full size</a>
                <form method="POST" id="d-delete">@csrf @method('DELETE')<button class="a-btn-danger" id="d-del-btn">Delete</button></form>
                <button type="button" class="a-btn-ghost ml-auto" id="d-close">Close</button>
            </div>
        </div>
    </div>
</dialog>
<div class="mm-drop" id="mm-drop" aria-hidden="true">Drop pictures to upload</div>

<script>
(function () {
    var dlg = document.getElementById('mm-dlg'), $ = function (i) { return document.getElementById(i); }, cur = null;
    document.querySelectorAll('.mm-tile').forEach(function (t) {
        t.addEventListener('click', function () {
            cur = t; var d = t.dataset, site = d.site === '1';
            $('d-img').src = d.url; $('d-img').alt = d.alt;
            $('d-name').textContent = d.name; $('d-size').textContent = d.size + ' pixels'; $('d-date').textContent = d.date;
            $('d-kind').textContent = site ? 'A picture of the website' : 'Uploaded in the admin';
            $('d-alt').value = d.alt; $('d-credit').value = d.credit; $('d-url').value = d.url; $('d-open').href = d.url;
            $('d-update').action = d.update; $('d-delete').action = d.delete;
            $('d-del-btn').textContent = site ? 'Remove from list' : 'Delete';
            $('d-delete').onsubmit = function () {
                return confirm(site ? 'Take this picture off the list? The picture itself stays on the website.' : 'Delete this image for good? Any page using it will lose its picture.');
            };
            dlg.showModal();
        });
    });
    $('d-close').onclick = function () { dlg.close(); };
    dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
    $('d-copy').onclick = function () {
        var v = location.origin + $('d-url').value;
        (navigator.clipboard ? navigator.clipboard.writeText(v) : Promise.reject()).catch(function () { $('d-url').select(); document.execCommand('copy'); });
        this.textContent = 'Copied'; var b = this; setTimeout(function () { b.textContent = 'Copy'; }, 1500);
    };
    // upload: choose files or drop them on the page
    var up = $('mm-up'), files = $('mm-files');
    files.addEventListener('change', function () { if (files.files.length) { up.submit(); } });
    var drop = $('mm-drop'), n = 0;
    addEventListener('dragenter', function (e) { if (e.dataTransfer && [].indexOf.call(e.dataTransfer.types, 'Files') > -1) { n++; drop.classList.add('on'); } });
    addEventListener('dragleave', function () { if (--n <= 0) { n = 0; drop.classList.remove('on'); } });
    addEventListener('dragover', function (e) { e.preventDefault(); });
    addEventListener('drop', function (e) {
        e.preventDefault(); n = 0; drop.classList.remove('on');
        if (e.dataTransfer && e.dataTransfer.files.length) { files.files = e.dataTransfer.files; up.submit(); }
    });
})();
</script>
@endsection
