<?php

namespace App\Services;

use App\Models\AdminBrandSetting;

class AdminBrandService
{
    public function getAdminBrand(int $adminId): array
    {
        $brand = AdminBrandSetting::where('admin_id', $adminId)->first();

        $defaultName = 'Gavels LMS';
        $defaultLogo = 'favicon.ico';

        return [
            'brand_name' => $brand && trim((string) $brand->brand_name) !== '' ? (string) $brand->brand_name : $defaultName,
            'brand_logo' => $brand && trim((string) $brand->brand_logo) !== '' ? (string) $brand->brand_logo : $defaultLogo,
        ];
    }
}
