<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Support\History;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class AdminUserController extends Controller
{
    public function index()
    {
        return view('admin.users.index', ['users' => AdminUser::orderBy('name')->get()]);
    }

    public function create()
    {
        return view('admin.users.form', ['user' => new AdminUser]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:admin_users,email'],
            'password' => ['required', Password::min(10)->letters()->numbers()],
        ]);
        $new = AdminUser::create($data); // password is hashed by the model cast
        History::created('admin_user', $new);

        return redirect()->route('admin.users.index')->with('status', 'Admin user added.');
    }

    public function edit(AdminUser $user)
    {
        return view('admin.users.form', ['user' => $user]);
    }

    public function update(Request $request, AdminUser $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:admin_users,email,'.$user->id],
            'password' => ['nullable', Password::min(10)->letters()->numbers()],
        ]);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $was = History::snap('admin_user', $user);
        $pwChanged = ! empty($data['password']);
        $user->update($data);
        History::updated('admin_user', $user, $was);
        if ($pwChanged) { History::log('admin_user', $user, 'updated', ['password' => null], ['password' => '(changed)']); }

        return redirect()->route('admin.users.index')->with('status', 'Admin user saved.');
    }

    /** You cannot delete yourself or the last remaining admin. */
    public function destroy(Request $request, AdminUser $user)
    {
        if ($user->is($request->user('admin'))) {
            return back()->withErrors(['delete' => 'You cannot delete your own account.']);
        }
        if (AdminUser::count() <= 1) {
            return back()->withErrors(['delete' => 'You cannot delete the last admin.']);
        }
        $user->delete();
        History::deleted('admin_user', $user);

        return redirect()->route('admin.users.index')->with('status', 'Admin user moved to the Trash. You can restore them there for '.History::TRASH_DAYS.' days.');
    }
}
