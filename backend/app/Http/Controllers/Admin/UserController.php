<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index() { return view('admin.users.index', ['users' => User::orderByRaw("CASE role WHEN 'developer' THEN 1 WHEN 'admin' THEN 2 ELSE 3 END")->orderBy('username')->get()]); }
    public function create() { return view('admin.users.form', ['operator' => new User]); }
    public function store(Request $request) { User::create($this->validated($request)); return redirect()->route('admin.users.index')->with('status', 'User created.'); }
    public function edit(User $user) { return view('admin.users.form', ['operator' => $user]); }
    public function update(Request $request, User $user) { $user->update($this->validated($request, $user)); return redirect()->route('admin.users.index')->with('status', 'User updated.'); }
    public function destroy(Request $request, User $user)
    {
        abort_if($request->user()->is($user), 422, 'You cannot delete your own account.');
        abort_if($user->role === 'admin', 422, 'The single Admin account cannot be deleted.');
        abort_if($user->role === 'developer' && User::where('role','developer')->where('is_active',true)->count() <= 1, 422, 'The last active Developer cannot be deleted.');
        $user->delete(); return redirect()->route('admin.users.index')->with('status', 'User deleted.');
    }
    private function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate(['username' => ['required','string','max:150',Rule::unique('users')->ignore($user)], 'display_name' => ['nullable','string','max:200'], 'email' => ['nullable','email','max:255'], 'role' => ['required','in:developer,admin,staff'], 'password' => [$user?->exists ? 'nullable' : 'required','nullable','string','min:8'], 'is_active' => ['nullable','boolean']]);
        $otherAdminExists = User::where('role', 'admin')->when($user, fn ($query) => $query->where('id', '!=', $user->id))->exists();
        if ($data['role'] === 'admin' && $otherAdminExists) {
            throw ValidationException::withMessages(['role' => 'Only one Admin account is allowed.']);
        }
        if ($user?->role === 'admin' && $data['role'] !== 'admin') {
            throw ValidationException::withMessages(['role' => 'The single Admin account must remain Admin.']);
        }
        if (empty($data['password'])) unset($data['password']);
        $data['is_active'] = $user?->role === 'admin' ? true : $request->boolean('is_active'); return $data;
    }
}
