@extends('admin.layouts.app')

@section('title', 'Student Report')

@section('content')
    <div class="container">
        <div class="card" style="margin-bottom: 1rem;">
            <div class="card-body">
                <h2 style="margin-bottom: 0.75rem;">Student Report</h2>

                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                    <h2 style="margin: 0;">Student Report</h2>

                    <form method="GET" action="{{ route('admin.reports.students.index') }}" style="display:flex; flex-wrap: wrap; gap:0.75rem; align-items:end;">
                        <div>
                            <label style="display:block; font-size:0.82rem; margin-bottom:0.3rem; color:#475569;">Search (Name / Mobile)</label>
                            <input type="text" name="search" class="form-control" value="{{ (string) ($search ?? '') }}" placeholder="Enter name or mobile" style="min-width: 200px;">
                        </div>

                        <div>
                            <label style="display:block; font-size:0.82rem; margin-bottom:0.3rem; color:#475569;">Filter by Course</label>
                            <select class="form-control" name="course_id" style="min-width: 180px;">
                                <option value="">All courses</option>
                                @foreach(($courseOptions ?? collect()) as $course)
                                    <option value="{{ (int) $course->id }}" @selected((int) ($selectedCourseId ?? 0) === (int) $course->id)>
                                        {{ $course->title }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label style="display:block; font-size:0.82rem; margin-bottom:0.3rem; color:#475569;">Filter by Admission Session</label>
                            <select class="form-control" name="admission_session_id" style="min-width: 180px;">
                                <option value="">All sessions</option>
                                @foreach(($admissionSessions ?? collect()) as $session)
                                    <option value="{{ (int) $session->id }}" @selected((int) ($selectedSessionId ?? 0) === (int) $session->id)>
                                        {{ $session->session_name }}{{ $session->is_active ? '' : ' (Inactive)' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label style="display:block; font-size:0.82rem; margin-bottom:0.3rem; color:#475569;">Filter by Payment Status</label>
                            <select class="form-control" name="payment_status" style="min-width: 150px;">
                                <option value="all" @selected(($selectedPaymentStatus ?? 'all') === 'all')>All</option>
                                <option value="fully_paid" @selected(($selectedPaymentStatus ?? '') === 'fully_paid')>Fully Paid</option>
                                <option value="partially_paid" @selected(($selectedPaymentStatus ?? '') === 'partially_paid')>Partially Paid</option>
                                <option value="pending" @selected(($selectedPaymentStatus ?? '') === 'pending')>Pending</option>
                            </select>
                        </div>

                        <div style="display:flex; gap:0.5rem;">
                            <button type="submit" class="btn btn-primary">Apply</button>
                            <a href="{{ route('admin.reports.students.index') }}" class="btn" style="background:#475569; color: white;">Reset</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="card" style="margin-bottom: 1rem;">
            <div class="card-body">
                <h3 style="margin: 0 0 0.8rem; font-size:1rem; color:#0f172a;">Financial Summary</h3>

                <div style="overflow:auto;">
                    <table class="table">
                        <thead>
                            <tr class="text-center">
                                <th>Category</th>
                                <th class="text-center">Total Expected</th>
                                <th class="text-center">Total Received</th>
                                <th class="text-center">Total Pending</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(($financialSummary ?? []) as $row)
                                <tr class="text-center">
                                    <td class="text-left" style="text-align: left;">{{ $row['label'] ?? '-' }}</td>
                                    <td>₹{{ number_format((float) ($row['expected'] ?? 0), 2) }}</td>
                                    <td>₹{{ number_format((float) ($row['received'] ?? 0), 2) }}</td>
                                    <td>₹{{ number_format((float) ($row['pending'] ?? 0), 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center">No financial summary data available.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); gap:0.75rem; margin-bottom:0.85rem;">
                    <div class="text-center" style="padding:0.7rem 0.8rem; border:1px solid #e2e8f0; border-radius:10px; background:#f8fafc;">
                        <div style="font-size:0.76rem; color:#64748b;">Total Students</div>
                        <div style="font-size:1rem; font-weight:700; color:#0f172a;">{{ (int) ($totalStudents ?? 0) }}</div>
                    </div>
                    <div class="text-center" style="padding:0.7rem 0.8rem; border:1px solid #e2e8f0; border-radius:10px; background:#f8fafc;">
                        <div style="font-size:0.76rem; color:#64748b;">Total Late Admission Fee</div>
                        <div style="font-size:1rem; font-weight:700; color:#0f172a;">₹{{ number_format((float) ($totalLateAdmissionFee ?? 0), 2) }}</div>
                    </div>
                    <div class="text-center" style="padding:0.7rem 0.8rem; border:1px solid #e2e8f0; border-radius:10px; background:#f8fafc;">
                        <div style="font-size:0.76rem; color:#64748b;">Total Admission Amount</div>
                        <div style="font-size:1rem; font-weight:700; color:#0f172a;">₹{{ number_format((float) ($totalAdmissionAmount ?? 0), 2) }}</div>
                    </div>
                </div>

                <div style="overflow:auto;">
                    <table class="table">
                        <thead>
                            <tr class="text-center">
                                <th>ID</th>
                                <th>Student Name</th>
                                <th>Mobile</th>
                                <th>Course</th>
                                <th>Admission Session</th>
                                <th>Joined Date</th>
                                <th>Total Payable</th>
                                <th>Total Paid</th>
                                <th>Total Refunded</th>
                                <th>Net Revenue</th>
                                <th>Total Pending</th>
                                <th>View</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($students as $student)
                                @php
                                    $courseTitles = collect($student->enrollments ?? [])
                                        ->map(fn ($enrollment) => $enrollment->course?->title)
                                        ->filter()
                                        ->unique()
                                        ->values()
                                        ->all();

                                    $totalPayable = (float) ($student->total_payable_amount ?? 0);
                                    $totalPaid = (float) ($student->total_paid_amount ?? 0);
                                    $totalRefunded = (float) ($student->total_refunded_amount ?? 0);
                                    $netRevenue = (float) ($student->total_revenue_amount ?? 0);
                                    $totalPending = (float) ($student->total_pending_amount ?? 0);
                                @endphp
                                <tr class="text-center">
                                    <td>{{ (int) $student->id }}</td>
                                    <td class="text-left" style="text-align: left;">{{ $student->name }}</td>
                                    <td>{{ (string) ($student->report_mobile ?? '-') !== '' ? (string) ($student->report_mobile ?? '-') : '-' }}</td>
                                    <td>{{ !empty($courseTitles) ? implode(', ', $courseTitles) : '-' }}</td>
                                    <td>{{ $student->admissionSession?->session_name ?: '-' }}</td>
                                    <td class="muted">{{ $student->created_at ? \Carbon\Carbon::parse($student->created_at)->format('d M Y') : '-' }}</td>
                                    <td style="font-weight: 600;">₹{{ number_format($totalPayable, 2) }}</td>
                                    <td>₹{{ number_format($totalPaid, 2) }}</td>
                                    <td>₹{{ number_format($totalRefunded, 2) }}</td>
                                    <td>₹{{ number_format($netRevenue, 2) }}</td>
                                    <td>₹{{ number_format($totalPending, 2) }}</td>
                                    <td>
                                        <a href="{{ route('admin.students.show', $student) }}" class="btn">View</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="12" class="text-center">No students found for selected filter.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="text-center" style="margin-top:0.85rem; display: flex; justify-content: center;">
                    {{ $students->links() }}
                </div>
            </div>
        </div>
    </div>
@endsection
