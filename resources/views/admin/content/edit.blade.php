@extends('layouts.admin')
@section('title', 'Edit content: '.$title)
@section('content')
<style>
    .ce-bar { position: sticky; top: 0; z-index: 20; background: #fff; border: 1px solid #d9e2ec; border-radius: 8px; padding: .75rem; margin-bottom: 1rem; display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; box-shadow: 0 2px 8px rgba(0,0,0,.06); }
    .ce-bar .ce-search { flex: 1 1 14rem; min-width: 12rem; }
    .ce-tab { border: 1px solid #c8d3df; border-radius: 999px; padding: .25rem .8rem; font-size: .85rem; background: #fff; cursor: pointer; }
    .ce-tab[aria-pressed="true"] { background: #183448; color: #fff; border-color: #183448; }
    .ce-row { display: grid; gap: .5rem 1rem; grid-template-columns: 1fr; padding: .8rem; border: 1px solid #e3e9f0; border-radius: 8px; background: #fff; margin-bottom: .6rem; }
    .ce-row.is-dirty { border-color: #ea9216; box-shadow: inset 4px 0 0 #ea9216; }
    .ce-row.is-edited { box-shadow: inset 4px 0 0 #2f855a; }
    .ce-meta { font-size: .75rem; color: #52606d; display: flex; flex-wrap: wrap; gap: .4rem .8rem; align-items: center; }
    .ce-badge { display: inline-block; border-radius: 999px; background: #eef2f6; padding: 0 .5rem; }
    .ce-badge.ok { background: #e6f4ea; color: #1e6b3a; }
    .ce-badge.warn { background: #fff4e0; color: #8a5a00; }
    .ce-was { font-size: .8rem; color: #52606d; margin: .2rem 0 0; word-break: break-word; }
    .ce-thumb { width: 6rem; height: 4.5rem; object-fit: cover; border: 1px solid #d9e2ec; border-radius: 6px; background: #f3f6f9; }
    .ce-img { display: flex; gap: .8rem; align-items: flex-start; }
    .ce-img > div { flex: 1; min-width: 0; }
    .ce-scope { font-size: .8rem; }
    .ce-empty { padding: 2rem; text-align: center; color: #52606d; }
    @media (min-width: 900px) { .ce-row { grid-template-columns: 1fr 1fr; } }
</style>
<p class="mb-2 text-sm"><a class="text-brand-primary underline" href="{{ route('admin.pages.index') }}">&larr; All pages</a></p>
<h1 class="mb-1 text-2xl font-semibold">Edit content: {{ $title }}</h1>
<p class="mb-4 text-sm text-gray-600">Every text, link and image on this page. Change what you want and press <strong>Save changes</strong>; it shows on the website straight away.
    Text in the header and footer applies to the <em>whole site</em> by default (change "Applies to" per row). <a class="text-brand-primary underline" href="{{ $url }}" target="_blank" rel="noopener">View the page &nearr;</a></p>

<div x-data="contentEditor(@js($rows), @js($section), @js($blocks), @js(route('admin.content.block-items')), @js(route('admin.content.blocks')), @js($path))">
<form method="POST" action="{{ route('admin.content.update', ['p' => $path]) }}" @submit="prepare($event)">
    @csrf
    <input type="hidden" name="changes" x-ref="changes">
    <input type="hidden" name="section" :value="section">
    <div class="ce-bar">
        <label class="sr-only" for="ce-q">Search this page</label>
        <input class="a-input ce-search" id="ce-q" type="search" placeholder="Search the page's text, links and images" x-model.debounce.200ms="q">
        <div role="group" aria-label="Show">
            <button type="button" class="ce-tab" :aria-pressed="section === 'main'" @click="section = 'main'">Page content (<span x-text="count('main')"></span>)</button>
            <button type="button" class="ce-tab" :aria-pressed="section === 'header'" @click="section = 'header'">Header &amp; menu (<span x-text="count('header')"></span>)</button>
            <button type="button" class="ce-tab" :aria-pressed="section === 'footer'" @click="section = 'footer'">Footer (<span x-text="count('footer')"></span>)</button>
            <button type="button" class="ce-tab" :aria-pressed="section === 'blocks'" @click="section = 'blocks'">Repeated blocks (<span x-text="blocks.length"></span>)</button>
        </div>
        <div role="group" aria-label="Type" x-show="section !== 'blocks'">
            <button type="button" class="ce-tab" :aria-pressed="kind === ''" @click="kind = ''">All</button>
            <button type="button" class="ce-tab" :aria-pressed="kind === 'text'" @click="kind = 'text'">Text</button>
            <button type="button" class="ce-tab" :aria-pressed="kind === 'href'" @click="kind = 'href'">Links</button>
            <button type="button" class="ce-tab" :aria-pressed="kind === 'src'" @click="kind = 'src'">Images</button>
            <button type="button" class="ce-tab" :aria-pressed="kind === 'edited'" @click="kind = 'edited'">Edited</button>
        </div>
        <span class="text-sm" x-show="dirtyCount()" x-cloak><strong x-text="dirtyCount()"></strong> unsaved</span>
        <button class="a-btn" type="submit" x-show="section !== 'blocks'">Save changes</button>
    </div>

    <template x-for="r in visible()" :key="r.key">
        <div class="ce-row" :class="{ 'is-dirty': isDirty(r), 'is-edited': r.edited && !isDirty(r) }">
            <div>
                <div class="ce-meta">
                    <span class="ce-badge" x-text="label(r)"></span>
                    <span class="ce-badge" x-show="r.count > 1" x-text="'appears ' + r.count + ' times'"></span>
                    <span class="ce-badge ok" x-show="r.edited && !isDirty(r)">edited</span>
                    <span class="ce-badge warn" x-show="isDirty(r)">unsaved</span>
                </div>
                <template x-if="r.kind === 'src'">
                    <div class="ce-img" style="margin-top:.4rem">
                        <img class="ce-thumb" :src="r.value || r.original" alt="" loading="lazy">
                        <div>
                            <p class="ce-was">Image file: <code x-text="r.original"></code></p>
                        </div>
                    </div>
                </template>
                <template x-if="r.kind !== 'src'">
                    <p class="ce-was" x-show="r.value !== r.orig_text || r.edited">Original: <span x-text="r.orig_text.length > 160 ? r.orig_text.slice(0, 160) + '…' : r.orig_text"></span></p>
                </template>
            </div>
            <div>
                <template x-if="r.kind === 'text'">
                    <div>
                        <label class="a-label" :for="'t' + r.key">Text</label>
                        <textarea class="a-input" :id="'t' + r.key" x-model="r.value" :rows="rowsFor(r.value)"></textarea>
                        <p class="ce-was" x-show="r.rich">This text has bold/italic/line breaks (&lt;strong&gt;, &lt;em&gt;, &lt;br&gt;). Keep those tags if you want to keep the formatting.</p>
                    </div>
                </template>
                <template x-if="r.kind === 'href'">
                    <div>
                        <label class="a-label" :for="'h' + r.key">Link address</label>
                        <input class="a-input" :id="'h' + r.key" x-model="r.value" placeholder="/page/ or https://...">
                    </div>
                </template>
                <template x-if="r.kind === 'src'">
                    <div>
                        <label class="a-label" :for="'s' + r.key">Image file (address)</label>
                        <input class="a-input" :id="'s' + r.key" x-model="r.value">
                        <p class="ce-was">
                            <label class="a-btn-ghost" style="display:inline-block;cursor:pointer;padding:.2rem .7rem">Upload a new image
                                <input type="file" accept="image/jpeg,image/png,image/webp" style="display:none" @change="upload($event, r)"></label>
                            <span x-show="r.busy">Uploading...</span> <span x-show="r.error" x-text="r.error" style="color:#b42318"></span>
                        </p>
                        <label class="a-label" :for="'a' + r.key" style="margin-top:.5rem">Description of the image (alt text, for screen readers and Google)</label>
                        <input class="a-input" :id="'a' + r.key" x-model="r.alt">
                    </div>
                </template>
                <p class="ce-scope" style="margin-top:.4rem">
                    <label>Applies to
                        <select x-model="r.scope" class="a-input" style="display:inline-block;width:auto;padding:.1rem .4rem">
                            <option value="page">this page only</option>
                            <option value="site">the whole site (everywhere this appears)</option>
                        </select></label>
                    <button type="button" class="a-btn-ghost" style="padding:.1rem .6rem" x-show="r.edited || isDirty(r)" @click="reset(r)">Undo / back to original</button>
                </p>
            </div>
        </div>
    </template>
    <p class="ce-empty" x-show="visible().length === 0 && section !== 'blocks'" x-cloak>Nothing matches. Try another search or filter.</p>

    <div class="mt-4" x-show="section !== 'blocks'"><button class="a-btn" type="submit">Save changes</button></div>
</form>
    <div x-show="section === 'blocks'" x-cloak>
        <p class="mb-3 text-sm text-gray-600">Repeated parts of this page: FAQ entries, testimonials, package cards, itinerary days. <strong>Remove</strong> hides one from the page, <strong>Add a copy</strong> puts a new one right after it (you then change its words, links and images). Changes show on the website straight away.</p>
        <p class="ce-empty" x-show="!blocks.length">No repeated blocks found on this page.</p>
        <template x-for="b in filteredBlocks()" :key="b.hash">
            <div class="ce-row" :class="{ 'is-edited': b.removed || b.adds.length }" style="grid-template-columns:1fr">
                <div>
                    <div class="ce-meta">
                        <span class="ce-badge" x-text="b.label"></span>
                        <span class="ce-badge" x-text="b.at + ' of ' + b.n"></span>
                        <span class="ce-badge" x-show="b.count > 1" x-text="'shown ' + b.count + ' times on the page'"></span>
                        <span class="ce-badge warn" x-show="b.removed">removed</span>
                    </div>
                    <p style="margin:.3rem 0;font-weight:500" x-text="b.preview" :style="b.removed ? 'text-decoration:line-through;opacity:.6' : ''"></p>
                    <p class="ce-scope">
                        <button type="button" class="a-btn-ghost" style="padding:.1rem .7rem" x-show="!b.removed" @click="postBlock({action:'remove',hash:b.hash})">Remove from page</button>
                        <button type="button" class="a-btn-ghost" style="padding:.1rem .7rem" x-show="b.removed" @click="postBlock({action:'restore',hash:b.hash})">Put back</button>
                        <button type="button" class="a-btn" style="padding:.1rem .7rem" @click="openEditor(b, null)">Add a copy&hellip;</button>
                    </p>
                    <template x-for="a in b.adds" :key="a.id">
                        <p class="ce-scope" style="margin:.4rem 0 0 1rem;padding-left:.7rem;border-left:3px solid #2f855a">
                            <span class="ce-badge ok">added copy</span> <span x-text="a.preview"></span>
                            <button type="button" class="a-btn-ghost" style="padding:0 .6rem" @click="openEditor(b, a)">Edit</button>
                            <button type="button" class="a-btn-ghost" style="padding:0 .6rem" @click="if (confirm('Delete this copy?')) postBlock({action:'delete',id:a.id})">Delete</button>
                        </p>
                    </template>
                    <div x-show="b.editor" x-cloak style="margin-top:.7rem;border:1px solid #c8d3df;border-radius:8px;padding:.8rem;background:#f8fafc">
                        <p class="text-sm" x-show="b.loading">Loading&hellip;</p>
                        <p class="text-sm" style="font-weight:600" x-show="!b.loading" x-text="b.editId ? 'Edit this copy' : 'New copy: change what should differ from the original'"></p>
                        <template x-for="(it, i) in b.items" :key="i">
                            <div style="margin-top:.5rem">
                                <template x-if="it.kind === 'text'"><div><label class="a-label" x-text="'Text'"></label><textarea class="a-input" x-model="it.value" :rows="rowsFor(it.value)"></textarea></div></template>
                                <template x-if="it.kind === 'href'"><div><label class="a-label">Link address</label><input class="a-input" x-model="it.value"></div></template>
                                <template x-if="it.kind === 'src'"><div class="ce-img"><img class="ce-thumb" :src="it.value" alt="" loading="lazy"><div>
                                    <label class="a-label">Image file (address)</label><input class="a-input" x-model="it.value">
                                    <p class="ce-was"><label class="a-btn-ghost" style="display:inline-block;cursor:pointer;padding:.2rem .7rem">Upload a new image<input type="file" accept="image/jpeg,image/png,image/webp" style="display:none" @change="upload($event, it)"></label> <span x-show="it.busy">Uploading...</span> <span x-show="it.error" x-text="it.error" style="color:#b42318"></span></p>
                                    <label class="a-label">Image description (alt text)</label><input class="a-input" x-model="it.alt"></div></div></template>
                            </div>
                        </template>
                        <p style="margin-top:.7rem">
                            <button type="button" class="a-btn" @click="saveEditor(b)" x-text="b.editId ? 'Save copy' : 'Create copy'"></button>
                            <button type="button" class="a-btn-ghost" @click="b.editor = false">Cancel</button>
                        </p>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>

<script>
    function contentEditor(rows, section, blocks, itemsUrl, blocksUrl, page) {
        blocks.forEach(function (b) { b.editor = false; b.loading = false; b.items = []; b.editId = null; });
        rows.forEach(function (r) { r.initial = r.value; r.initialAlt = r.alt; r.initialScope = r.scope; r.busy = false; r.error = ''; r.resetting = false; });
        return {
            rows: rows, blocks: blocks, q: '', kind: '', section: section || 'main',
            filteredBlocks: function () { var q = this.q.trim().toLowerCase(); return this.blocks.filter(function (b) { return !q || b.preview.toLowerCase().indexOf(q) !== -1; }); },
            postBlock: function (fields) {
                var f = document.createElement('form'); f.method = 'POST'; f.action = blocksUrl;
                fields._token = document.querySelector('input[name=_token]').value; fields.p = page;
                Object.keys(fields).forEach(function (k) { var i = document.createElement('input'); i.type = 'hidden'; i.name = k; i.value = fields[k]; f.appendChild(i); });
                document.body.appendChild(f); f.submit();
            },
            openEditor: function (b, a) {
                b.editor = true; b.loading = true; b.items = []; b.editId = a ? a.id : null;
                var url = itemsUrl + '?p=' + encodeURIComponent(page) + (a ? '&id=' + a.id : '&h=' + b.hash);
                fetch(url, { headers: { 'Accept': 'application/json' } }).then(function (r) { return r.json(); }).then(function (j) {
                    b.items = (j.items || []).map(function (it) { it.initial = it.value; it.initialAlt = it.alt; it.busy = false; it.error = ''; return it; }); b.loading = false;
                }).catch(function () { b.loading = false; });
            },
            saveEditor: function (b) {
                var out = [];
                b.items.forEach(function (it) {
                    if (it.value !== it.initial) out.push({ kind: it.kind, original: it.original, value: it.value });
                    if (it.kind === 'src' && it.alt !== it.initialAlt) out.push({ kind: 'alt', original: it.original, value: it.alt });
                });
                this.postBlock(b.editId ? { action: 'update', id: b.editId, items: JSON.stringify(out) } : { action: 'add', hash: b.hash, items: JSON.stringify(out) });
            },
            count: function (s) { return this.rows.filter(function (r) { return r.section === s; }).length; },
            isDirty: function (r) { return r.resetting || r.value !== r.initial || (r.kind === 'src' && r.alt !== r.initialAlt) || r.scope !== r.initialScope; },
            dirtyCount: function () { var n = 0; for (var i = 0; i < this.rows.length; i++) { if (this.isDirty(this.rows[i])) n++; } return n; },
            label: function (r) { return r.kind === 'text' ? ({h1:'Heading 1',h2:'Heading 2',h3:'Heading 3',h4:'Heading 4',h5:'Heading 5',h6:'Heading 6',a:'Link text',button:'Button',li:'List item',p:'Paragraph',span:'Text'}[r.tag] || 'Text') : (r.kind === 'href' ? 'Link' : 'Image'); },
            rowsFor: function (v) { return Math.min(8, Math.max(2, Math.ceil((v || '').length / 60))); },
            visible: function () {
                var q = this.q.trim().toLowerCase(), self = this;
                return this.rows.filter(function (r) {
                    if (self.kind === 'edited') { if (!(r.edited || self.isDirty(r))) return false; } else if (self.kind && r.kind !== self.kind) return false;
                    if (self.section === 'blocks' && self.kind !== 'edited') return false;
                    if (self.kind !== 'edited' && !q && r.section !== self.section) return false;
                    if (q && (r.original + ' ' + r.value + ' ' + (r.alt || '')).toLowerCase().indexOf(q) === -1) return false;
                    return true;
                });
            },
            reset: function (r) { r.value = r.orig_text; if (r.kind === 'src') { r.alt = r.alt_orig; } r.scope = r.initialScope; r.resetting = !!r.edited; },
            upload: function (ev, r) {
                var f = ev.target.files[0]; if (!f) return; r.busy = true; r.error = '';
                var fd = new FormData(); fd.append('image', f); fd.append('_token', document.querySelector('input[name=_token]').value);
                fetch(@js(route('admin.content.upload')), { method: 'POST', body: fd, headers: { 'Accept': 'application/json' } })
                    .then(function (x) { return x.json().then(function (j) { return { ok: x.ok, j: j }; }); })
                    .then(function (x) { r.busy = false; if (x.ok && x.j.url) { r.value = x.j.url; } else { r.error = (x.j && x.j.error) || 'That file could not be used (JPG, PNG or WebP, up to 6 MB).'; } })
                    .catch(function () { r.busy = false; r.error = 'Upload failed.'; });
                ev.target.value = '';
            },
            prepare: function (ev) {
                var out = [];
                this.rows.forEach(function (r) {
                    if (!this.isDirty(r)) return;
                    var scope = r.scope;
                    if (r.resetting) { out.push({ kind: r.kind, original: r.original, reset: 1, scope: scope }); if (r.kind === 'src') out.push({ kind: 'alt', original: r.original, reset: 1, scope: scope }); return; }
                    if (r.kind === 'src') {
                        if (r.value !== r.initial || r.scope !== r.initialScope) out.push({ kind: 'src', original: r.original, value: r.value, scope: scope });
                        if (r.alt !== r.initialAlt) out.push({ kind: 'alt', original: r.original, value: r.alt, scope: scope });
                    } else { out.push({ kind: r.kind, original: r.original, value: r.value, scope: scope }); }
                }, this);
                this.$refs.changes.value = JSON.stringify(out);
            },
        };
    }
</script>
@endsection
