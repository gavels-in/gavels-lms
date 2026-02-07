<?php

namespace App\Services;

use App\Models\RazorpaySetting;
use Illuminate\Support\Facades\Crypt;
use Razorpay\Api\Api;

class RazorpayService
{
    public function getModeFromKeyId(string $keyId): string
    {
        $keyId = trim($keyId);

        if (str_starts_with($keyId, 'rzp_test_')) {
            return 'test';
        }
        if (str_starts_with($keyId, 'rzp_live_')) {
            return 'live';
        }
        throw new \RuntimeException('Invalid Razorpay Key ID.');
    }

    public function getSettingsForAdminOrFail(int $adminId): RazorpaySetting
    {
        $settings = RazorpaySetting::getForAdmin($adminId);
        if (!$settings || trim((string) $settings->key_id) === '' || !$settings->key_secret) {
            throw new \RuntimeException('Payment gateway not configured.');
        }

        $mode = $this->getModeFromKeyId((string) $settings->key_id);
        if (app()->environment('production') && $mode === 'test') {
            throw new \RuntimeException('Payment gateway not configured.');
        }

        return $settings;
    }

    public function apiForAdminOrFail(int $adminId): Api
    {
        $settings = $this->getSettingsForAdminOrFail($adminId);

        try {
            $keySecret = Crypt::decryptString($settings->key_secret);
        } catch (\Throwable $e) {
            throw new \RuntimeException('Payment gateway not configured.');
        }

        return new Api((string) $settings->key_id, $keySecret);
    }
}
