@extends('layouts.admin')
@section('title', 'FAQs')
@section('content')
<style>
    .fq-pages { display: flex; flex-wrap: wrap; gap: .4rem; margin-bottom: 1rem; }
    .fq-pages a { border: 1px solid #c8d3df; border-radius: 999px; padding: .25rem .8rem; font-size: .85rem; background: #fff; text-decoration: none; color: inherit; }
    .fq-pages a.on { background: #183448; color: #fff; border-color: #183448; }
    .fq-card { background: #fff; border: 1px solid #e3e9f0; border-radius: 8px; padding: 1rem; margin-bottom: .8rem; }
    .fq-card.is-removed { background: #fafafa; opacity: .75; }
    .fq-card.is-copy { border-left: 4px solid #2f855a; }
    .fq-card.is-dirty { border-color: #ea9216; box-shadow: inset 4px 0 0 #ea9216; }
    .fq-head { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; justify-content: space-between; margin-bottom: .5rem; }
    .fq-num { font-size: .8rem; font-weight: 600; color: #52606d; text-transform: uppercase; letter-spacing: .03em; }
    .fq-tag { display: inline-block; font-size: .75rem; border-radius: 999px; padding: 0 .5rem; background: #fff4e0; color: #8a5a00; margin-left: .4rem; text-transform: none; letter-spacing: 0; }
    .fq-tag.ok { background: #e6f4ea; color: #1e6b3a; }
    .fq-lab { display: block; font-size: .85rem; font-weight: 600; margin: .6rem 0 .2rem; }
    .fq-bar { position: sticky; top: 0; z-index: 20; background: #fff; border: 1px solid #d9e2ec; border-radius: 8px; padding: .6rem .8rem; margin-bottom: 1rem; display: flex; gap: .8rem; align-items: center; justify-content: space-between; flex-wrap: wrap; box-shadow: 0 2px 8px rgba(0,0,0,.06); }
    .fq-new { background: #f4f9f6; border: 2px dashed #9ac5ae; border-radius: 8px; padding: 1rem; margin-top: 1.2rem; }
</style>
<h1 class="mb-1 text-2xl font-semibold">FAQs</h1>
<p class="mb-3 text-sm text-gray-600">Choose a page, then edit each <strong>question and its answer</strong> below. <strong>Save changes</strong> publishes your edits to the website straight away. <strong>Remove</strong> hides a FAQ from the page (you can put it back), and <strong>Add a new FAQ</strong> at the bottom creates one.</p>
<nav class="fq-pages" aria-label="Pages with FAQs">
    @foreach ($pages as $pg)<a href="{{ route('admin.faqs.index', ['p' => $pg['path']]) }}" class="{{ $pg['path'] === $path ? 'on' : '' }}">{{ $pg['title'] }} ({{ $pg['n'] }})</a>@endforeach
</nav>

<div x-data="faqEditor(@js($faqs), @js(route('admin.content.update')), @js(route('admin.content.blocks')), @js($path), @js(route('admin.faqs.index', ['p' => $path], false)))">
    @csrf
    <div class="fq-bar">
        <span class="text-sm">Page: <a class="text-brand-primary underline" href="{{ $url }}" target="_blank" rel="noopener">{{ $url }} &nearr;</a> &middot; <span x-text="liveCount() + ' FAQs showing'"></span><span x-show="dirtyCount()" x-cloak> &middot; <strong x-text="dirtyCount()"></strong> unsaved</span></span>
        <button type="button" class="a-btn" @click="saveAll()" :disabled="!dirtyCount()" :style="!dirtyCount() ? 'opacity:.5' : ''">Save changes</button>
    </div>

    <template x-for="(f, i) in faqs" :key="f.hash">
        <div>
            <div class="fq-card" :class="{ 'is-removed': f.removed, 'is-dirty': isDirty(f) }">
                <div class="fq-head">
                    <span class="fq-num">FAQ <span x-text="numberOf(i)"></span><span class="fq-tag" x-show="f.removed">removed from the page</span><span class="fq-tag" x-show="isDirty(f)">unsaved</span></span>
                    <span>
                        <button type="button" class="a-btn-ghost" style="padding:.1rem .7rem" x-show="!f.removed" @click="post({action:'remove',hash:f.hash})">Remove</button>
                        <button type="button" class="a-btn-ghost" style="padding:.1rem .7rem" x-show="f.removed" @click="post({action:'restore',hash:f.hash})">Put back</button>
                    </span>
                </div>
                <label class="fq-lab" :for="'q' + f.hash">Question</label>
                <input class="a-input" :id="'q' + f.hash" x-model="f.q.value" :disabled="f.removed">
                <template x-for="(a, k) in f.a" :key="k">
                    <div>
                        <label class="fq-lab" :for="'a' + f.hash + k" x-text="f.a.length > 1 ? 'Answer (part ' + (k + 1) + ')' : 'Answer'"></label>
                        <textarea class="a-input" :id="'a' + f.hash + k" x-model="a.value" :rows="rowsFor(a.value)" :disabled="f.removed"></textarea>
                    </div>
                </template>
                <p class="text-sm text-gray-600" style="margin-top:.4rem" x-show="f.a.length === 0">This FAQ has no answer text.</p>
            </div>
            <template x-for="c in f.adds" :key="c.id">
                <div class="fq-card is-copy" style="margin-left:1.5rem" :class="{ 'is-dirty': copyDirty(c) }">
                    <div class="fq-head">
                        <span class="fq-num">Added FAQ <span class="fq-tag ok">new</span><span class="fq-tag" x-show="copyDirty(c)">unsaved</span></span>
                        <span>
                            <button type="button" class="a-btn" style="padding:.1rem .7rem" x-show="copyDirty(c)" @click="saveCopy(c)">Save this one</button>
                            <button type="button" class="a-btn-ghost" style="padding:.1rem .7rem" @click="if (confirm('Delete this FAQ?')) post({action:'delete',id:c.id})">Delete</button>
                        </span>
                    </div>
                    <label class="fq-lab">Question</label>
                    <input class="a-input" x-model="c.q.value">
                    <template x-for="(a, k) in c.a" :key="k"><div><label class="fq-lab" x-text="c.a.length > 1 ? 'Answer (part ' + (k + 1) + ')' : 'Answer'"></label><textarea class="a-input" x-model="a.value" :rows="rowsFor(a.value)"></textarea></div></template>
                </div>
            </template>
        </div>
    </template>

    <p class="fq-card text-sm" x-show="!faqs.length">No FAQs found on this page.</p>

    <div class="fq-new" x-show="faqs.length">
        <h2 class="font-semibold">Add a new FAQ</h2>
        <p class="text-sm text-gray-600">It appears at the end of this page's FAQs, in the same style as the others.</p>
        <label class="fq-lab" for="newq">Question</label>
        <input class="a-input" id="newq" x-model="nq" placeholder="e.g. Do you offer vegetarian meals?">
        <label class="fq-lab" for="newa">Answer</label>
        <textarea class="a-input" id="newa" x-model="na" rows="4" placeholder="The answer visitors will see"></textarea>
        <p style="margin-top:.7rem"><button type="button" class="a-btn" @click="addNew()" :disabled="!nq.trim() || !na.trim()" :style="(!nq.trim() || !na.trim()) ? 'opacity:.5' : ''">Add FAQ</button></p>
    </div>
</div>

<script>
    function faqEditor(faqs, updateUrl, blocksUrl, page, backUrl) {
        faqs.forEach(function (f) {
            f.q.initial = f.q.value; f.a.forEach(function (a) { a.initial = a.value; });
            f.adds.forEach(function (c) { c.q.initial = c.q.value; c.a.forEach(function (a) { a.initial = a.value; }); });
        });
        var token = function () { return document.querySelector('input[name=_token]').value; };
        var send = function (url, fields) {
            var f = document.createElement('form'); f.method = 'POST'; f.action = url;
            fields._token = token(); fields.p = page; fields.back = backUrl;
            Object.keys(fields).forEach(function (k) { var i = document.createElement('input'); i.type = 'hidden'; i.name = k; i.value = fields[k]; f.appendChild(i); });
            document.body.appendChild(f); f.submit();
        };
        return {
            faqs: faqs, nq: '', na: '',
            rowsFor: function (v) { return Math.min(10, Math.max(2, Math.ceil((v || '').length / 70))); },
            numberOf: function (i) { var n = 0; for (var k = 0; k <= i; k++) { n++; } return n; },
            isDirty: function (f) { return f.q.value !== f.q.initial || f.a.some(function (a) { return a.value !== a.initial; }); },
            copyDirty: function (c) { return c.q.value !== c.q.initial || c.a.some(function (a) { return a.value !== a.initial; }); },
            dirtyCount: function () { return this.faqs.filter(this.isDirty).length; },
            liveCount: function () { var n = 0; this.faqs.forEach(function (f) { if (!f.removed) n++; n += f.adds.length; }); return n; },
            post: function (fields) { send(blocksUrl, fields); },
            saveAll: function () {
                var out = [];
                this.faqs.forEach(function (f) {
                    if (f.q.value !== f.q.initial) out.push({ kind: 'text', original: f.q.original, value: f.q.value, scope: 'page' });
                    f.a.forEach(function (a) { if (a.value !== a.initial) out.push({ kind: 'text', original: a.original, value: a.value, scope: 'page' }); });
                });
                send(updateUrl, { changes: JSON.stringify(out) });
            },
            saveCopy: function (c) {
                var out = [];
                if (c.q.value !== c.q.initial) out.push({ kind: 'text', original: c.q.original, value: c.q.value });
                c.a.forEach(function (a) { if (a.value !== a.initial) out.push({ kind: 'text', original: a.original, value: a.value }); });
                send(blocksUrl, { action: 'update', id: c.id, items: JSON.stringify(out) });
            },
            addNew: function () {
                var last = this.faqs[this.faqs.length - 1]; if (!last || !this.nq.trim() || !this.na.trim()) return;
                var out = [{ kind: 'text', original: last.q.original, value: this.nq.trim() }];
                last.a.forEach(function (a, k) { out.push({ kind: 'text', original: a.original, value: k === 0 ? this.na.trim() : '' }); }, this);
                send(blocksUrl, { action: 'add', hash: last.hash, items: JSON.stringify(out) });
            },
        };
    }
</script>
@endsection
