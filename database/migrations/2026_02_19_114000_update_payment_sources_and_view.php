<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration 
{
    public function up(): void
    {
        // 1. Backfill sources in payments table
        // Mark as razorpay if razorpay_payment_id exists
        DB::table('payments')
            ->whereNotNull('razorpay_payment_id')
            ->whereNull('source')
            ->update(['source' => 'razorpay']);

        // Mark remaining successful payments as manual
        DB::table('payments')
            ->whereNull('source')
            ->where('status', 'success')
            ->update(['source' => 'manual']);

        // 2. Recreate admin_fee_collection_view
        DB::statement('DROP VIEW IF EXISTS admin_fee_collection_view');
        DB::statement(<<<'SQL'
CREATE VIEW admin_fee_collection_view AS
SELECT
    CAST(p.id AS CHAR(32)) AS txn_id,
    p.user_id AS student_id,
    p.admin_id AS admin_id,
    p.institute_id AS institute_id,
    COALESCE(p.source, 'manual') AS source,
    CASE
        WHEN p.installment_id IS NOT NULL THEN 'course'
        ELSE 'computer'
    END AS module,
    'credit' AS direction,
    p.amount AS amount,
    p.paid_at AS paid_at,
    p.razorpay_payment_id AS razorpay_payment_id,
    p.razorpay_order_id AS razorpay_order_id
FROM payments p
WHERE p.status = 'success'
  AND p.paid_at IS NOT NULL

UNION ALL

SELECT
    CONCAT('exam_', efp.id) AS txn_id,
    efp.student_id AS student_id,
    efp.admin_id AS admin_id,
    efp.institute_id AS institute_id,
    CASE
        WHEN efp.razorpay_payment_id IS NOT NULL AND efp.razorpay_payment_id <> '' THEN 'razorpay'
        ELSE 'manual'
    END AS source,
    'exam' AS module,
    'credit' AS direction,
    efp.amount AS amount,
    efp.paid_at AS paid_at,
    efp.razorpay_payment_id AS razorpay_payment_id,
    efp.razorpay_order_id AS razorpay_order_id
FROM exam_form_payments efp
WHERE efp.status = 'success'
  AND efp.paid_at IS NOT NULL
SQL);
    }

    public function down(): void
    {
        // Standard view recreation (revert to previous logic)
        DB::statement('DROP VIEW IF EXISTS admin_fee_collection_view');
        DB::statement(<<<'SQL'
CREATE VIEW admin_fee_collection_view AS
SELECT
    CAST(p.id AS CHAR(32)) AS txn_id,
    p.user_id AS student_id,
    p.admin_id AS admin_id,
    p.institute_id AS institute_id,
    p.source AS source,
    CASE
        WHEN p.installment_id IS NOT NULL THEN 'course'
        ELSE 'computer'
    END AS module,
    'credit' AS direction,
    p.amount AS amount,
    p.paid_at AS paid_at,
    p.razorpay_payment_id AS razorpay_payment_id,
    p.razorpay_order_id AS razorpay_order_id
FROM payments p
WHERE p.status = 'success'
  AND p.paid_at IS NOT NULL

UNION ALL

SELECT
    CONCAT('exam_', efp.id) AS txn_id,
    efp.student_id AS student_id,
    efp.admin_id AS admin_id,
    efp.institute_id AS institute_id,
    CASE
        WHEN efp.razorpay_payment_id IS NOT NULL AND efp.razorpay_payment_id <> '' THEN 'razorpay'
        ELSE 'manual'
    END AS source,
    'exam' AS module,
    'credit' AS direction,
    efp.amount AS amount,
    efp.paid_at AS paid_at,
    efp.razorpay_payment_id AS razorpay_payment_id,
    efp.razorpay_order_id AS razorpay_order_id
FROM exam_form_payments efp
WHERE efp.status = 'success'
  AND efp.paid_at IS NOT NULL
SQL);
    }
};
