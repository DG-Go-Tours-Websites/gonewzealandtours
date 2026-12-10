<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Models\ContentItem;
use App\Models\Package;
use App\Models\Revision;
use App\Support\ContentOverrides;
use App\Support\History;
use Illuminate\Http\Request;

/** "History": every change made in the admin, with who and when, and a way back to an earlier version. */
class HistoryController extends Controller
{
    public function index(Request $request)
    {
        History::purgeExpired();
        $type = $request->query('type');
        $rows = Revision::query()->when(isset(History::TYPES[$type]), fn ($q) => $q->where('type', $type))->orderByDesc('id')->paginate(40)->withQueryString();

        return view('admin.history.index', [
            'rows' => $rows, 'type' => $type, 'types' => History::TYPES,
            'trashed' => ['package' => Package::onlyTrashed()->pluck('id')->all(), 'admin_user' => AdminUser::onlyTrashed()->pluck('id')->all()],
            'alive' => $this->alive($rows),
        ]);
    }

    /** For each type, which of the listed items still exist (a restore button for an item that is gone would lead nowhere). */
    private function alive($rows): array
    {
        $out = [];
        foreach ($rows->groupBy('type') as $type => $group) {
            $class = History::TYPES[$type]['model'] ?? null;
            if ($class) { $out[$type] = $class::whereIn('id', $group->pluck('subject_id')->filter()->all())->pluck('id')->all(); }
        }

        return $out;
    }

    /** Compare what is on the website now with a version, field by field. */
    public function show(Request $request, Revision $revision)
    {
        $side = $request->query('side') === 'after' ? 'after' : 'before';
        $rows = $this->rows($revision, $side);

        return view('admin.history.show', ['rev' => $revision, 'side' => $side, 'rows' => $rows, 'types' => History::TYPES]);
    }

    public function restore(Request $request, Revision $revision)
    {
        $side = $request->input('side') === 'after' ? 'after' : 'before';
        $picked = array_flip((array) $request->input('fields', []));
        $rows = array_filter($this->rows($revision, $side), fn ($r) => isset($picked[$r['key']]) && ! $r['same']);
        if (! $rows) { return back()->withErrors(['fields' => 'Tick at least one field that differs from what is on the website now.']); }

        if ($revision->type === 'content') {
            $log = [];
            foreach ($rows as $r) {
                $m = $revision->meta[$r['key']];
                $hash = $r['key'];
                ContentItem::where('hash', $hash)->where('page', $m['page'])->delete();
                if ($r['value'] !== null) {
                    ContentItem::create(['page' => $m['page'], 'kind' => $m['kind'], 'hash' => $hash, 'original' => $m['original'], 'value' => $r['value'], 'rich' => $m['rich']]);
                }
                $log[$hash] = ['kind' => $m['kind'], 'original' => $m['original'], 'page' => $m['page'], 'rich' => $m['rich'], 'before' => $r['now'], 'after' => $r['value']];
            }
            History::content($revision->subject_label, $log);
        } else {
            $m = $this->subject($revision);
            $before = History::snap($revision->type, $m);
            $data = [];
            foreach ($rows as $r) { $data[$r['key']] = $r['value']; }
            if ($revision->type === 'page' && $m->path === '') { unset($data['is_published']); }
            if (isset($data['email']) && AdminUser::where('email', $data['email'])->where('id', '!=', $m->id)->exists()) {
                return back()->withErrors(['fields' => 'Another admin already uses that email.']);
            }
            $m->update($data);
            History::updated($revision->type, $m, $before, 'restored');
        }
        ContentOverrides::forget();

        return redirect()->route('admin.history.index')->with('status', 'Restored. It is live on the website now.');
    }

    private function subject(Revision $r)
    {
        $class = History::TYPES[$r->type]['model'] ?? null;
        abort_unless($class && $r->subject_id, 404);
        $m = $class::find($r->subject_id);
        abort_unless($m, 404, 'This item is no longer there (it may be in the Trash: restore it from there first).');

        return $m;
    }

    /** One row per field this change touched: [key, label, now, value (the version), shown now, shown version, same]. */
    private function rows(Revision $rev, string $side): array
    {
        abort_if($rev->action === 'purged' || $rev->action === 'deleted' || isset($rev->after['_trash']) || ! is_array($rev->after), 404);
        $version = $side === 'before' && $rev->action !== 'created' ? ($rev->before ?? []) : $rev->after;
        $rows = [];
        if ($rev->type === 'content') {
            foreach (array_keys($rev->after) as $key) {
                $m = $rev->meta[$key] ?? null;
                if (! $m) { continue; }
                $now = ContentItem::where('hash', $key)->where('page', $m['page'])->value('value');
                $rows[] = $this->row($rev, $key, $now, $version[$key] ?? null);
            }

            return $rows;
        }
        $current = History::snap($rev->type, $this->subject($rev));
        foreach (array_keys($rev->after) as $f) {
            if (! isset(History::TYPES[$rev->type]["fields"][$f])) { continue; } // e.g. a password change is logged but can never be restored
            $rows[] = $this->row($rev, $f, $current[$f] ?? null, $version[$f] ?? null);
        }

        return $rows;
    }

    private function row(Revision $rev, string $key, mixed $now, mixed $value): array
    {
        return ['key' => $key, 'label' => History::label($rev, $key), 'now' => $now, 'value' => $value,
            'show_now' => History::show($rev, $key, $now), 'show_value' => History::show($rev, $key, $value), 'same' => json_encode($now) === json_encode($value)];
    }
}
