<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Models\Package;
use App\Support\ContentOverrides;
use App\Support\History;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/** "Trash": deleted packages and admin users, kept for 60 days. Restore them, or delete them for good (asks for your password). */
class TrashController extends Controller
{
    private const TYPES = ['package' => [Package::class, 'Package'], 'admin_user' => [AdminUser::class, 'Admin user']];

    public function index()
    {
        History::purgeExpired();
        $items = collect();
        foreach (self::TYPES as $type => [$class, $label]) {
            foreach ($class::onlyTrashed()->get() as $m) {
                $items->push(['type' => $type, 'kind' => $label, 'id' => $m->id, 'name' => History::name($type, $m), 'deleted' => $m->deleted_at, 'purge' => $m->deleted_at->copy()->addDays(History::TRASH_DAYS)]);
            }
        }

        return view('admin.trash.index', ['items' => $items->sortByDesc('deleted')->values(), 'days' => History::TRASH_DAYS]);
    }

    public function restore(string $type, int $id)
    {
        [$class] = self::TYPES[$type] ?? abort(404);
        $m = $class::onlyTrashed()->findOrFail($id);
        $m->restore();
        History::fromTrash($type, $m);
        ContentOverrides::forget();

        return redirect()->route('admin.trash.index')->with('status', '"'.History::name($type, $m).'" is back.');
    }

    public function destroy(Request $request, string $type, int $id)
    {
        [$class] = self::TYPES[$type] ?? abort(404);
        $m = $class::onlyTrashed()->findOrFail($id);
        if (! Hash::check((string) $request->input('password'), (string) $request->user('admin')->password)) {
            return back()->withErrors(['password' => 'That password is not right. Nothing was deleted.']);
        }
        History::purged($type, $m);
        $m->forceDelete();
        ContentOverrides::forget();

        return redirect()->route('admin.trash.index')->with('status', 'Deleted for good.');
    }
}
