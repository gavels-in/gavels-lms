<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RazorpaySetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class RazorpayController extends Controller
{
    public function settings()
    {
        $adminId = 1;
        $settings = RazorpaySetting::getForAdmin($adminId);
        return view('admin.razorpay.settings', compact('settings'));
    }

    public function updateSettings(Request $request)
    {
        Log::info('Admin Razorpay settings save attempt (request received)', [
            'user_id' => auth()->id(),
            'path' => $request->path(),
        ]);

        $validator = Validator::make($request->all(), [
            'key_id' => ['required', 'string'],
            'key_secret' => ['required', 'string'],
            'webhook_secret' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            Log::warning('Admin Razorpay settings validation failed', [
                'user_id' => auth()->id(),
                'errors' => $validator->errors()->toArray(),
            ]);
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();

        $keyId = trim((string) $validated['key_id']);
        $keySecret = trim((string) $validated['key_secret']);
        $webhookSecret = trim((string) $validated['webhook_secret']);

        if (str_contains($keyId, ',') || str_contains($keyId, ' ') || str_contains($keyId, "\n") || str_contains($keyId, "\r")) {
            return back()->with('error', 'Key ID must be a single value (e.g., rzp_test_xxx). Do not paste "key_id,key_secret" or combined values.')->withInput();
        }

        if (!preg_match('/^rzp_(test|live)_[A-Za-z0-9]+$/', $keyId)) {
            return back()->with('error', 'Invalid Razorpay Key ID format. It must look like rzp_test_xxx or rzp_live_xxx.')->withInput();
        }

        if (app()->environment('production') && str_starts_with($keyId, 'rzp_test_')) {
            return back()->with('error', 'Test mode Razorpay keys are not allowed in production.')->withInput();
        }

        $adminId = 1;

        $settings = RazorpaySetting::getForAdmin($adminId);
        if (!$settings) {
            // Backward compatibility: older DBs may have a single settings row with NULL admin_id.
            // Reuse that row so admins can actually update the record they see in DB,
            // and so the webhook (which reads admin_id=1) picks up the latest secret.
            $settings = RazorpaySetting::whereNull('admin_id')->orderBy('id')->first();
        }

        if ($settings) {
            $settings->admin_id = $adminId;
            $settings->key_id = $keyId;
            $settings->key_secret = Crypt::encryptString($keySecret);
            $settings->webhook_secret = Crypt::encryptString($webhookSecret);
            $settings->save();

            Log::info('Admin Razorpay settings saved (updated existing row)', [
                'saved_row_id' => $settings->id,
                'admin_id' => $settings->admin_id,
                'updated_at' => optional($settings->updated_at)->toDateTimeString(),
            ]);
        } else {
            $created = RazorpaySetting::create([
                'admin_id' => $adminId,
                'key_id' => $keyId,
                'key_secret' => Crypt::encryptString($keySecret),
                'webhook_secret' => Crypt::encryptString($webhookSecret),
            ]);

            Log::info('Admin Razorpay settings saved (created new row)', [
                'saved_row_id' => $created->id,
                'admin_id' => $created->admin_id,
                'updated_at' => optional($created->updated_at)->toDateTimeString(),
            ]);
        }

        return back()->with('success', 'Razorpay settings updated successfully.');
    }
}
