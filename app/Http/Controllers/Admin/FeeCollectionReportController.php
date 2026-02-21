<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdmissionSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class FeeCollectionReportController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        if (!$user || !$user->isAdmin()) {
            abort(403);
        }

        $adminId = (int) $user->id;

        $admissionSessions = AdmissionSession::query()
            ->where('admin_id', $adminId)
            ->orderByDesc('is_active')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get(['id', 'session_name', 'is_active', 'start_date', 'end_date']);

        $validated = $request->validate([
            'admission_session_id' => [
                'nullable',
                'integer',
                Rule::exists('admission_sessions', 'id')->where(function ($query) use ($adminId) {
                    $query->where('admin_id', $adminId);
                }),
            ],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'admin_id' => ['nullable', 'integer'],
            'institute_id' => ['nullable', 'integer'],
            'source' => ['nullable', Rule::in(['razorpay', 'manual', 'system', 'exam'])],
            'module' => ['nullable', Rule::in(['course', 'computer', 'exam'])],
        ]);

        $selectedSessionId = isset($validated['admission_session_id'])
            ? (int) $validated['admission_session_id']
            : null;

        $baseQuery = DB::table('admin_fee_collection_view as afcv');

        $filterAdminId = isset($validated['admin_id'])
            ? (int) $validated['admin_id']
            : $adminId;
        $baseQuery->where('afcv.admin_id', $filterAdminId);

        if ($selectedSessionId) {
            $baseQuery->whereExists(function ($query) use ($selectedSessionId) {
                $query->select(DB::raw(1))
                    ->from('users as u')
                    ->whereColumn('u.id', 'afcv.student_id')
                    ->where('u.admission_session_id', $selectedSessionId);
            });
        }

        if (!empty($validated['date_from'])) {
            $baseQuery->whereDate('afcv.paid_at', '>=', (string) $validated['date_from']);
        }

        if (!empty($validated['date_to'])) {
            $baseQuery->whereDate('afcv.paid_at', '<=', (string) $validated['date_to']);
        }

        if (!empty($validated['institute_id'])) {
            $baseQuery->where('afcv.institute_id', (int) $validated['institute_id']);
        }

        if (!empty($validated['source'])) {
            $baseQuery->where('afcv.source', (string) $validated['source']);
        }

        if (!empty($validated['module'])) {
            $baseQuery->where('afcv.module', (string) $validated['module']);
        }

        $collectionSummary = [
            'total' => (float) (clone $baseQuery)->sum('afcv.amount'),
            'razorpay' => (float) (clone $baseQuery)->where('afcv.source', 'razorpay')->sum('afcv.amount'),
            'manual' => (float) (clone $baseQuery)->where('afcv.source', 'manual')->sum('afcv.amount'),
            'exam' => (float) (clone $baseQuery)->where('afcv.module', 'exam')->sum('afcv.amount'),
            'course' => (float) (clone $baseQuery)->where('afcv.module', 'course')->sum('afcv.amount'),
            'computer' => (float) (clone $baseQuery)->where('afcv.module', 'computer')->sum('afcv.amount'),
        ];

        $transactions = (clone $baseQuery)
            ->select([
                'afcv.txn_id',
                'afcv.student_id',
                'afcv.source',
                'afcv.module',
                'afcv.direction',
                'afcv.amount',
                'afcv.paid_at',
                'afcv.razorpay_payment_id',
                'afcv.razorpay_order_id',
            ])
            ->orderByDesc('afcv.paid_at')
            ->orderByDesc('afcv.txn_id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.reports.fee-collection.index', [
            'transactions' => $transactions,
            'admissionSessions' => $admissionSessions,
            'selectedSessionId' => $selectedSessionId,
            'collectionSummary' => $collectionSummary,
        ]);
    }
}
