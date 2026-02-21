<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminBrandSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class AdminProfileController extends Controller
{
    public function edit()
    {
        $admin = auth()->user();

        if (!$admin || !method_exists($admin, 'isAdmin') || !$admin->isAdmin()) {
            abort(403);
        }

        $brand = AdminBrandSetting::where('admin_id', (int) $admin->id)->first();

        return view('admin.profile.edit', [
            'admin' => $admin,
            'brand' => $brand,
        ]);
    }

    public function update(Request $request)
    {
        $admin = auth()->user();

        if (!$admin || !method_exists($admin, 'isAdmin') || !$admin->isAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'brand_name' => ['nullable', 'string', 'max:150'],
            'brand_logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:1024'],
        ]);

        $brand = AdminBrandSetting::firstOrNew(['admin_id' => (int) $admin->id]);

        $brand->brand_name = $validated['brand_name'] ?? null;

        if ($request->hasFile('brand_logo')) {
            $file = $request->file('brand_logo');

            if ($file && $file->isValid()) {
                $ext = strtolower((string) $file->getClientOriginalExtension());
                $fileName = 'admin_' . (int) $admin->id . '_' . time() . '.' . $ext;

                $dir = public_path('uploads/admin-brand');
                if (!File::exists($dir)) {
                    File::makeDirectory($dir, 0755, true);
                }

                if (!empty($brand->brand_logo)) {
                    $oldPath = public_path(ltrim((string) $brand->brand_logo, '/'));
                    if (File::exists($oldPath)) {
                        File::delete($oldPath);
                    }
                }

                $file->move($dir, $fileName);
                $brand->brand_logo = 'uploads/admin-brand/' . $fileName;
            }
        }

        $brand->save();

        return back()->with('success', 'Brand settings saved successfully.');
    }
}
