<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\AdminSlug;
use App\Models\StudentInstallment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        $this->ensureDefaultAdminContext(request());
        return view('auth.login');
    }

    public function showRegister()
    {
        $this->ensureDefaultAdminContext(request());
        return view('auth.register');
    }

    public function login(Request $request)
    {
        $this->ensureDefaultAdminContext($request);

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            $user = Auth::user();
            if ($user && method_exists($user, 'isStudent') && $user->isStudent() && (int) ($user->admin_id ?? 0) <= 0) {
                $adminContextId = (int) $request->session()->get('admin_context_id', 0);
                if ($adminContextId > 0) {
                    $contextAdmin = User::query()
                        ->where('role', 'admin')
                        ->find($adminContextId);

                    if ($contextAdmin) {
                        $user->admin_id = (int) $contextAdmin->id;
                        $user->institute_id = (int) ($contextAdmin->institute_id ?? 0) ?: null;
                        $user->save();
                    }
                }
            }

            if ($user && method_exists($user, 'isStudent') && $user->isStudent()) {
                try {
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
                } catch (\Throwable $e) {
                    // Ignore login counter failures.
                }
            }
            
            // Validate role and redirect
            if ($user->isSuperAdmin()) {
                return redirect()->intended('/super-admin/dashboard');
            }

            if ($user->isAdmin()) {
                return redirect()->intended('/admin/dashboard');
            }

            if ($user->isStudent()) {
                return redirect()->intended('/student/dashboard');
            }

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect('/login')->withErrors([
                'email' => 'Your account has an invalid role. Please contact administrator.',
            ]);
        }

        throw ValidationException::withMessages([
            'email' => __('The provided credentials do not match our records.'),
        ]);
    }

    public function register(Request $request)
    {
        $this->ensureDefaultAdminContext($request);

        $adminContextId = (int) $request->session()->get('admin_context_id', 0);
        if ($adminContextId <= 0) {
            return back()
                ->withErrors(['email' => 'Please register from your institute login link provided by admin.'])
                ->withInput();
        }

        $contextAdmin = User::query()
            ->where('role', 'admin')
            ->find($adminContextId);

        if (!$contextAdmin) {
            return back()
                ->withErrors(['email' => 'Invalid admin registration context. Please use your institute login link again.'])
                ->withInput();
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
            'admin_id' => (int) $contextAdmin->id,
            'institute_id' => (int) ($contextAdmin->institute_id ?? 0) ?: null,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        try {
            if (method_exists($user, 'isStudent') && $user->isStudent()) {
                $user->admission_login_count = (int) ($user->admission_login_count ?? 0) + 1;
                $user->save();
            }
        } catch (\Throwable $e) {
            // Ignore login counter failures.
        }

        return redirect('/student/dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    private function ensureDefaultAdminContext(Request $request): void
    {
        $existingAdminContextId = (int) $request->session()->get('admin_context_id', 0);
        if ($existingAdminContextId > 0) {
            return;
        }

        $defaultSlug = 'admin-1';

        $adminSlug = AdminSlug::query()
            ->where('slug', $defaultSlug)
            ->with('admin:id,role,institute_id')
            ->first();

        if ($adminSlug && $adminSlug->admin && ($adminSlug->admin->role ?? null) === 'admin') {
            $request->session()->put('admin_context_id', (int) $adminSlug->admin_id);
            $request->session()->put('admin_context_slug', $defaultSlug);
            return;
        }

        $defaultAdmin = User::query()
            ->where('role', 'admin')
            ->whereKey(1)
            ->first();

        if (!$defaultAdmin) {
            $defaultAdmin = User::query()
                ->where('role', 'admin')
                ->orderBy('id')
                ->first();
        }

        if (!$defaultAdmin) {
            return;
        }

        $resolvedSlug = (string) (AdminSlug::query()
            ->where('admin_id', (int) $defaultAdmin->id)
            ->value('slug') ?? '');

        $request->session()->put('admin_context_id', (int) $defaultAdmin->id);
        $request->session()->put('admin_context_slug', $resolvedSlug !== '' ? $resolvedSlug : $defaultSlug);
    }
}
