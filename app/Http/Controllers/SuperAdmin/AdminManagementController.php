<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AdminSlug;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminManagementController extends Controller
{
    public function index()
    {
        $admins = User::where('role', 'admin')->latest()->get();
        $slugs = AdminSlug::query()
            ->whereIn('admin_id', $admins->pluck('id'))
            ->get()
            ->keyBy('admin_id');

        return view('super-admin.admins.index', compact('admins', 'slugs'));
    }

    public function create()
    {
        return view('super-admin.admins.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $admin = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'admin',
        ]);

        $base = Str::slug((string) $admin->name, '-');
        $base = $base !== '' ? $base : 'admin-' . $admin->id;
        $slug = $base;
        $i = 2;

        while (AdminSlug::query()->where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i;
            $i++;
        }

        AdminSlug::query()->create([
            'admin_id' => (int) $admin->id,
            'slug' => $slug,
        ]);

        return redirect()->route('super-admin.admins.index')->with('success', 'Admin created successfully.');
    }

    public function edit(User $admin)
    {
        if ($admin->role !== 'admin') {
            abort(403);
        }
        return view('super-admin.admins.edit', compact('admin'));
    }

    public function update(Request $request, User $admin)
    {
        if ($admin->role !== 'admin') {
            abort(403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $admin->id],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $updateData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
        ];

        if (!empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $admin->update($updateData);

        return redirect()->route('super-admin.admins.index')->with('success', 'Admin updated successfully.');
    }

    public function destroy(User $admin)
    {
        if ($admin->role !== 'admin') {
            abort(403);
        }
        $admin->delete();
        return redirect()->route('super-admin.admins.index')->with('success', 'Admin deleted successfully.');
    }
}
