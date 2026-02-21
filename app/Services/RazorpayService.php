<?php

namespace App\Services;

use App\Models\User;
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

    public function getCredentialsForAdminOrFail(int $adminId): array
    {
        $admin = User::query()->select([
            'id',
            'role',
            'razorpay_key_id',
            'razorpay_key_secret',
            'razorpay_webhook_secret',
        ])->find($adminId);

        $keyId = trim((string) ($admin?->razorpay_key_id ?? ''));
        $encKeySecret = (string) ($admin?->razorpay_key_secret ?? '');

        if (!$admin || ($admin->role ?? null) !== 'admin' || $keyId === '' || $encKeySecret === '') {
            throw new \RuntimeException('Payment gateway not configured.');
        }

        $mode = $this->getModeFromKeyId($keyId);
        if (app()->environment('production') && $mode === 'test') {
            throw new \RuntimeException('Payment gateway not configured.');
        }

        try {
            $keySecret = Crypt::decryptString($encKeySecret);
        } catch (\Throwable $e) {
            throw new \RuntimeException('Payment gateway not configured.');
        }

        return [
            'admin_id' => (int) $admin->id,
            'key_id' => $keyId,
            'key_secret' => $keySecret,
            'webhook_secret_encrypted' => $admin->razorpay_webhook_secret,
        ];
    }

    public function apiForAdminOrFail(int $adminId): Api
    {
        $creds = $this->getCredentialsForAdminOrFail($adminId);

        return new Api((string) $creds['key_id'], (string) $creds['key_secret']);
    }

    public function webhookSecretForAdminOrFail(int $adminId): string
    {
        $admin = User::query()->select(['id', 'role', 'razorpay_webhook_secret'])->find($adminId);
        if (!$admin || ($admin->role ?? null) !== 'admin' || !$admin->razorpay_webhook_secret) {
            throw new \RuntimeException('Payment gateway not configured.');
        }

        try {
            return Crypt::decryptString((string) $admin->razorpay_webhook_secret);
        } catch (\Throwable $e) {
            throw new \RuntimeException('Payment gateway not configured.');
        }
    }
}
