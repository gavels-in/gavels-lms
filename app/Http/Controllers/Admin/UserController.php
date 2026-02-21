<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index()
    {
        $usersQuery = User::query()->latest();

        if (Auth::check() && Auth::user()->isAdmin()) {
            $usersQuery
                ->whereIn('role', ['student', 'panchayat'])
                ->where('admin_id', (int) Auth::id());
        }

        $users = $usersQuery->get();
        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        return view('admin.users.create');
    }

    public function store(Request $request)
    {
        $roleRule = (Auth::check() && Auth::user()->isAdmin())
            ? 'in:panchayat,student'
            : 'in:admin,panchayat,student';

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', $roleRule],
        ]);

        $adminId = null;
        if (Auth::check() && Auth::user()->isAdmin()) {
            $adminId = (int) Auth::id();
        }

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'admin_id' => $adminId,
        ]);

        return redirect()->route('admin.users.index')->with('success', 'User created successfully.');
    }

    public function show(User $user)
    {
        $this->authorizeAdminTenant($user);
        return view('admin.users.show', compact('user'));
    }

    public function edit(User $user)
    {
        $this->authorizeAdminTenant($user);
        return view('admin.users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $this->authorizeAdminTenant($user);

        $roleRule = (Auth::check() && Auth::user()->isAdmin())
            ? 'in:panchayat,student'
            : 'in:admin,panchayat,student';

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'role' => ['required', $roleRule],
        ]);

        $updateData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
        ];

        if (!empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $user->update($updateData);

        return redirect()->route('admin.users.index')->with('success', 'User updated successfully.');
    }

    public function destroy(User $user)
    {
        $this->authorizeAdminTenant($user);
        $user->delete();
        return redirect()->route('admin.users.index')->with('success', 'User deleted successfully.');
    }

    private function authorizeAdminTenant(User $user): void
    {
        if (!Auth::check()) {
            abort(403);
        }

        $authUser = Auth::user();
        if ($authUser && method_exists($authUser, 'isSuperAdmin') && $authUser->isSuperAdmin()) {
            return;
        }

        if ($authUser && method_exists($authUser, 'isAdmin') && $authUser->isAdmin()) {
            $role = (string) ($user->role ?? '');
            if (!in_array($role, ['student', 'panchayat'], true)) {
                abort(403);
            }

            if ((int) ($user->admin_id ?? 0) !== (int) Auth::id()) {
                abort(403);
            }

            return;
        }

        abort(403);
    }
}
