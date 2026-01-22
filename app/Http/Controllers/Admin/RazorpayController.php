<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RazorpaySetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class RazorpayController extends Controller
{
    public function settings()
    {
        $settings = RazorpaySetting::getSettings();
        return view('admin.razorpay.settings', compact('settings'));
    }

    public function updateSettings(Request $request)
    {
        $validated = $request->validate([
            'key_id' => ['required', 'string'],
            'key_secret' => ['required', 'string'],
            'webhook_secret' => ['nullable', 'string'],
        ]);

        $settings = RazorpaySetting::first();
        $updateData = [
            'key_id' => $validated['key_id'],
            'key_secret' => Crypt::encryptString($validated['key_secret']),
        ];

        if (!empty($validated['webhook_secret'])) {
            $updateData['webhook_secret'] = Crypt::encryptString($validated['webhook_secret']);
        } elseif ($settings && $settings->webhook_secret) {
            $updateData['webhook_secret'] = $settings->webhook_secret;
        }

        RazorpaySetting::updateOrCreate(
            ['id' => 1],
            $updateData
        );

        return back()->with('success', 'Razorpay settings updated successfully.');
    }
}
