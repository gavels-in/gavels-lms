# Computer Module Cutover Checklist

## 1) Pre-migration checks
- Take DB backup and verify restore procedure.
- Confirm payment gateway credentials are set for admin accounts.
- Confirm webhook endpoint is reachable and signature validation works.
- Confirm old computer module traffic is low and announce maintenance window.

## 2) Deploy order
1. Deploy code containing new `computer_module` models/controllers/views/routes.
2. Run migrations:
   - `2026_02_18_160500_create_computer_products_table.php`
   - `2026_02_18_160600_create_computer_requests_table.php`
   - `2026_02_18_160700_create_computer_installments_table.php`
   - `2026_02_18_160800_create_payment_items_table.php`
   - `2026_02_18_160900_create_computer_request_status_logs_table.php`
3. Clear route/view/config caches.

## 3) Smoke tests (mandatory)
- Admin:
  - Create product.
  - Verify total installments auto-calculated.
  - Open requests page, filter by status, export CSV.
  - Change status via modal and verify persistence.
- Student:
  - Verify apply button appears only when 2nd course installment is paid.
  - Apply with terms accepted.
  - Complete deposit payment via Razorpay.
  - Verify request status + installment progress on dashboard/module page.
  - Pay one computer installment online and verify webhook settlement.
  - Verify return apply only after all eligibility conditions are satisfied.

## 4) Webhook checks
- Verify `payment_items` rows are created for:
  - `type=course`
  - `type=computer`
- Verify webhook marks:
  - payment status `success`
  - computer deposit paid flag
  - computer installment paid rows
- Verify legacy webhook flow still works for existing course/old computer payments.

## 5) Data integrity checks
- `computer_requests.student_id` always maps to student users.
- `computer_installments.request_id` rows count matches product `total_installments` after issue.
- No late-fee columns/logic used for computer module.
- Status log rows are written for every admin/student transition.

## 6) Rollback strategy
- If major issue occurs:
  - Keep old module routes active (already preserved in phased mode).
  - Disable new module links temporarily.
  - Restore DB from backup only if required.

## 7) Final cleanup phase (post-approval)
- Remove old computer routes/controllers/views.
- Drop old computer columns and old computer-related fee ledger usage.
- Remove old computer status references.
- Keep course fee tables untouched.

