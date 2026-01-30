# Installment + Late Fee + Super Admin Rollback – Audit & Fix

## 1. BUGS FOUND (file + line-level)

| # | File | Issue |
|---|------|--------|
| A | `StudentInstallmentController@index` | Days Late already correct: `due_date->diffInDays(now(), false)`. No change. |
| B | `StudentInstallmentController@markPaid` (old ~107) | **Days Late wrong sign:** `now()->diffInDays($inst->due_date, false)` gives (due_date − now). When due_date is past, result is negative → max(0,…)=0. **Fixed:** use `$studentInstallment->due_date->copy()->startOfDay()->diffInDays(now()->startOfDay(), false)` for (now − due_date). |
| B2 | `StudentInstallmentController@markPaid` | **Late fee rule:** Late fee must apply only when marking the **last** pending installment paid, and only for **that** installment. Code was summing late fee across all installments. **Fixed:** apply late fee only for `$studentInstallment` when `$pendingCount === 1`, using its own days late and slabs. |
| C | `routes/web.php` | **Super Admin could not see installments:** Installments index was only under `role_only:admin`. Super admin got 403. **Fixed:** Added GET `/super-admin/student-fees/{studentFee}/installments` and `SuperAdmin\InstallmentController@index` (same view + data). |
| D | `routes/web.php` | **404/403 on super-admin delete:** Delete for paid used `admin.installments.destroy` (admin prefix). Super admin got 403. **Fixed:** Added DELETE `/super-admin/student-installments/{studentInstallment}` and `SuperAdmin\InstallmentController@destroy`. Blade uses `super-admin.installments.destroy` when `isSuperAdmin && paid`. |
| E | Blade / app | **auth guard [super_admin]:** No `auth()->guard('super_admin')` or `@auth('super_admin')` found in views. Role checks use `auth()->user()->role === 'super_admin'`. No change. |
| F | `installments.blade.php` | **Delete for paid (Super Admin):** Form for paid installment was posting to `admin.installments.destroy`. **Fixed:** When `$isSuperAdmin && $inst->status === 'paid'`, form action set to `route('super-admin.installments.destroy', $inst)`. |
| G | `SuperAdmin\InstallmentController@rollbackPaid` | Rollback logic was correct. **Improved:** After rollback/delete, redirect to `super-admin.student-fees.installments.index` with success message so Super Admin stays in super-admin context. |
| M | `StudentInstallment` model | **Duplicate casts:** Both `protected $casts = [...]` and `protected function casts(): array` existed. **Fixed:** Removed `protected $casts`; kept `casts()` only. |

---

## 2. FILES CHANGED (summary)

### Admin `StudentInstallmentController`
- **markPaid:** Days late for the installment being marked paid now uses `$studentInstallment->due_date->copy()->startOfDay()->diffInDays(now()->startOfDay(), false)`. Late fee applied only when `$pendingCount === 1`, using only that installment’s slabs and days late; `paid_amount = amount + lateAmount`.

### SuperAdmin `InstallmentController`
- **index:** Added. Loads `StudentFee`, installments with `lateFees`, computes `days_late` and `applied_late_fee` (same logic as Admin index), returns `admin.students.fees.installments` with `studentFee`, `installments`, `allocated`, `remaining`. Abort 403 if not `super_admin`.
- **destroy:** Added. Abort 403 if not `super_admin`, then delete installment and redirect to `super-admin.student-fees.installments.index`.
- **rollbackPaid:** Unchanged logic. Redirect changed to `super-admin.student-fees.installments.index` with success message.

### `routes/web.php`
- Inside `role_only:super_admin` + `prefix('super-admin')` group:
  - `GET /student-fees/{studentFee}/installments` → `SuperAdminInstallmentController@index` → `super-admin.student-fees.installments.index`
  - `DELETE /student-installments/{studentInstallment}` → `SuperAdminInstallmentController@destroy` → `super-admin.installments.destroy`
  - Existing: `POST /installments/{studentInstallment}/rollback-paid` → `rollbackPaid` → `super-admin.installments.rollback-paid`

### Blade `admin/students/fees/installments.blade.php`
- For paid + super_admin: Delete form action changed from `route('admin.installments.destroy', $inst)` to `route('super-admin.installments.destroy', $inst)`.

### `StudentInstallment` model
- Removed duplicate `protected $casts = [...]`; only `protected function casts(): array` remains.

---

## 3. CONFIRMATION CHECKLIST

| Rule | Status |
|------|--------|
| Late fee slabs never in session | Yes – only in DB `late_fees` |
| Late fee slabs stored in DB | Yes – `late_fees` table, `InstallmentLateFee` |
| Late fee calculated at runtime only | Yes – in index and markPaid, not persisted as “days_late” |
| Student never sees days late / slabs / breakup | Yes – blade uses `$isStudent`; admin columns unchanged |
| Admin sees days late + applicable late fee | Yes – index sets `days_late` and `applied_late_fee` from DB slabs |
| Late fee added only when last installment marked paid | Yes – markPaid applies late fee only when `$pendingCount === 1` |
| Earlier installments marked paid: no late fee | Yes – when `$pendingCount > 1`, `paid_amount = amount` |
| UI layout / blade design / buttons / table unchanged | Yes – only form action for paid+super_admin delete |
| Super Admin can see all installments | Yes – GET `/super-admin/student-fees/{studentFee}/installments` |
| Super Admin can delete paid installment | Yes – `super-admin.installments.destroy` |
| Super Admin can rollback paid to pending | Yes – `super-admin.installments.rollback-paid` |
| Normal Admin cannot delete paid installments | Yes – Admin destroy returns error when status is paid and role !== super_admin |
| No `auth()->guard('super_admin')` usage | Yes – role only via `auth()->user()->role` |
| Rollback sets status=pending, paid_at=null, paid_amount=null | Yes – no change to late_fees |
| No new tables | Yes |
| No existing features removed | Yes |

---

## 4. VERIFICATION STEPS (URLs to test)

**As Admin (role `admin`):**
1. `GET /admin/student-fees/{studentFee}/installments` – installments list, days late and late fee from DB.
2. Mark an installment paid (not last) – paid_amount = amount only.
3. Mark last pending installment paid – paid_amount = amount + late fee (from slabs for that installment).
4. Try DELETE on a paid installment – must get error “Only Super Admin can delete paid installments”.
5. Pending: Mark Paid, Edit, Delete all available.

**As Super Admin (role `super_admin`):**
1. `GET /super-admin/student-fees/{studentFee}/installments` – same view, installments with days late and late fee.
2. On a paid installment: “Rollback Paid” and “Delete” visible; both use super-admin routes.
3. POST rollback-paid – status pending, paid_at/paid_amount null; redirect to same index with success.
4. DELETE paid installment – 200 + redirect to same index with success.
5. Pending installments: Mark Paid, Edit, Delete (admin routes) – if used from admin context; from super-admin URL, Add Installment is hidden by blade (`!$isStudent && !$isSuperAdmin`), so super_admin does not see Add form (by design).

**As Student (role `student`):**
1. If student can open installments view: no admin actions (only “—” in action column).

**Data checks:**
- Days late > 0 when today > due_date (Carbon: due_date->diffInDays(now(), false)).
- Late fee column shows value from DB slab when days late > 0 and slab exists; otherwise “—”.
- No `auth()->guard('super_admin')` or similar; no 500 from undefined guard.
