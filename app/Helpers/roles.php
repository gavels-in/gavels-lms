<?php

if (!defined('ROLE_SUPER_ADMIN')) {
    define('ROLE_SUPER_ADMIN', 'super_admin');
}

if (!defined('ROLE_ADMIN')) {
    define('ROLE_ADMIN', 'admin');
}

if (!defined('ROLE_PANCHAYAT')) {
    define('ROLE_PANCHAYAT', 'panchayat');
}

if (!defined('ROLE_STUDENT')) {
    define('ROLE_STUDENT', 'student');
}

if (!function_exists('current_user_role')) {
    function current_user_role()
    {
        if (!function_exists('auth')) {
            return null;
        }
        
        try {
            if (!auth()->check()) {
                return null;
            }
            
            $user = auth()->user();
            return $user ? ($user->role ?? null) : null;
        } catch (\Exception $e) {
            return null;
        }
    }
}
