@if(is_array($lateFeeBreakdown ?? null) && !empty($lateFeeBreakdown['rows'] ?? []))
<div class="table-responsive">
    <table class="table table-sm table-bordered mb-3" style="background: #fff;">
        <thead class="table-light">
            <tr>
                <th>Installment No</th>
                <th>Due Date</th>
                <th>Days Late</th>
                <th>Slab Label</th>
                <th>{{ $lateFeeColumnLabel ?? 'Late Fee' }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($lateFeeBreakdown['rows'] as $row)
            <tr>
                <td>{{ $row['installment_no'] }}</td>
                <td>{{ $row['due_date'] ? \Carbon\Carbon::parse($row['due_date'])->format('d M Y') : '—' }}</td>
                <td>{{ $row['days_late'] }}</td>
                <td>{{ $row['slab_label'] }}</td>
                <td>₹{{ number_format($row['late_fee'], 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@else
<p class="text-muted small mb-0" style="font-size: 0.8rem;">
    Late fee for Plan A is calculated at payment time.
    No slab-wise per-installment data is stored.
</p>
@endif
