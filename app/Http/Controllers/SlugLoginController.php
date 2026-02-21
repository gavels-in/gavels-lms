<?php

namespace App\Http\Controllers;

use App\Services\AdminBrandService;
use App\Models\StudentInstallment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class SlugLoginController extends Controller
{
    public function show(Request $request, string $slug)
    {
        $admin = $request->attributes->get('resolved_admin');
        $adminId = $admin ? (int) ($admin->id ?? 0) : 0;

        $brand = app(AdminBrandService::class)->getAdminBrand($adminId);

        return view('auth.slug-login', [
            'slug' => $slug,
            'brandName' => $brand['brand_name'] ?? null,
            'brandLogo' => $brand['brand_logo'] ?? null,
        ]);
    }

    public function showRegister(Request $request, string $slug)
    {
        $admin = $request->attributes->get('resolved_admin');
        $adminId = $admin ? (int) ($admin->id ?? 0) : 0;

        $brand = app(AdminBrandService::class)->getAdminBrand($adminId);

        return view('auth.slug-register', [
            'slug' => $slug,
            'brandName' => $brand['brand_name'] ?? null,
            'brandLogo' => $brand['brand_logo'] ?? null,
        ]);
    }

    public function register(Request $request, string $slug)
    {
        $admin = $request->attributes->get('resolved_admin');
        $adminId = $admin ? (int) ($admin->id ?? 0) : 0;
        $adminInstituteId = $admin ? (int) ($admin->institute_id ?? 0) : 0;

        if ($adminId <= 0) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'student',
            'admin_id' => $adminId,
            'institute_id' => $adminInstituteId,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        try {
            if (method_exists($user, 'isStudent') && $user->isStudent()) {
                $user->admission_login_count = (int) ($user->admission_login_count ?? 0) + 1;

                $admissionFeePaid = StudentInstallment::query()
                    ->whereHas('studentFee', function ($q) use ($user) {
                        $q->where('student_id', (int) ($user->id ?? 0));
                    })
                    ->where('installment_no', 1)
                    ->where('status', 'paid')
                    ->exists();

                $admissionIncomplete = !(bool) ($user->profile_completed ?? false) || !(bool) ($user->documents_completed ?? false)
                    || ((string) ($user->student_status ?? 'REGISTERED') !== 'ACTIVE');

                if ($admissionFeePaid && $admissionIncomplete) {
                    $user->admission_post_fee_login_count = (int) ($user->admission_post_fee_login_count ?? 0) + 1;
                }

                $user->save();
            }
        } catch (\Throwable $e) {
            // Ignore login counter failures.
        }

        return redirect('/student/dashboard');
    }

    public function login(Request $request, string $slug)
    {
        $admin = $request->attributes->get('resolved_admin');
        $adminId = $admin ? (int) ($admin->id ?? 0) : 0;

        if ($adminId <= 0) {
            abort(404);
        }

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        // Resolve user by email first to enforce admin context before auth attempt
        $user = User::where('email', (string) $credentials['email'])->first();

        $allowed = false;
        if ($user) {
            $role = (string) ($user->role ?? '');
            if ($role === 'admin') {
                $allowed = ((int) $user->id) === $adminId;
            } elseif ($role === 'student') {
                $allowed = ((int) ($user->admin_id ?? 0)) === $adminId;
            }
        }

        if (!$allowed) {
            throw ValidationException::withMessages([
                'email' => __('The provided credentials do not match our records.'),
            ]);
        }

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            $authed = Auth::user();
            if ($authed && method_exists($authed, 'isStudent') && $authed->isStudent()) {
                try {
                    $authed->admission_login_count = (int) ($authed->admission_login_count ?? 0) + 1;

                    $admissionFeePaid = StudentInstallment::query()
                        ->whereHas('studentFee', function ($q) use ($authed) {
                            $q->where('student_id', (int) ($authed->id ?? 0));
                        })
                        ->where('installment_no', 1)
                        ->where('status', 'paid')
                        ->exists();

                    $admissionIncomplete = !(bool) ($authed->profile_completed ?? false) || !(bool) ($authed->documents_completed ?? false)
                        || ((string) ($authed->student_status ?? 'REGISTERED') !== 'ACTIVE');

                    if ($admissionFeePaid && $admissionIncomplete) {
                        $authed->admission_post_fee_login_count = (int) ($authed->admission_post_fee_login_count ?? 0) + 1;
                    }

                    $authed->save();
                } catch (\Throwable $e) {
                    // Ignore login counter failures.
                }
            }
            if ($authed && method_exists($authed, 'isSuperAdmin') && $authed->isSuperAdmin()) {
                return redirect()->intended('/super-admin/dashboard');
            }

            if ($authed && method_exists($authed, 'isAdmin') && $authed->isAdmin()) {
                return redirect()->intended('/admin/dashboard');
            }

            if ($authed && method_exists($authed, 'isStudent') && $authed->isStudent()) {
                return redirect()->intended('/student/dashboard');
            }

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => __('The provided credentials do not match our records.'),
            ]);
        }

        throw ValidationException::withMessages([
            'email' => __('The provided credentials do not match our records.'),
        ]);
    }
}
