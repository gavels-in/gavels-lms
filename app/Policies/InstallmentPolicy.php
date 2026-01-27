<?php

namespace App\Policies;

use App\Models\StudentInstallment;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class InstallmentPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        // Admin and Super Admin can view all installments
        return $user->isAdmin() || $user->isSuperAdmin();
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, StudentInstallment $installment): bool
    {
        // Admin and Super Admin can view any installment
        if ($user->isAdmin() || $user->isSuperAdmin()) {
            return true;
        }

        // Student can only view installments for courses they're enrolled in
        if ($user->isStudent()) {
            $studentFee = $installment->studentFee;
            if (!$studentFee) {
                return false;
            }
            
            $studentFee->load('enrollment');
            
            return $user->enrollments()
                ->where('course_id', $studentFee->enrollment->course_id)
                ->where('status', 'enrolled')
                ->exists();
        }

        return false;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        // Only Admin can create installments
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, StudentInstallment $installment): bool
    {
        // Only Admin can update installments
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, StudentInstallment $installment): bool
    {
        // Only Admin can delete installments
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, StudentInstallment $installment): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, StudentInstallment $installment): bool
    {
        return false;
    }
}
