<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Fee - Admin Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: sans-serif; background: #f5f5f5; }
        .header { background: white; padding: 20px; margin-bottom: 20px; }
        .container { max-width: 1000px; margin: 0 auto; padding: 20px; }
        .card { background: white; padding: 30px; border-radius: 4px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        select, input[type="number"], input[type="date"] { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        .btn { padding: 10px 20px; background: #4a90e2; color: white; text-decoration: none; border-radius: 4px; border: none; cursor: pointer; margin-right: 10px; }
        .btn:hover { background: #357abd; }
        .btn-secondary { background: #6c757d; }
        .btn-secondary:hover { background: #5a6268; }
        .btn-danger { background: #dc3545; }
        .btn-danger:hover { background: #c82333; }
        .alert { padding: 12px; margin-bottom: 20px; background: #f8d7da; color: #721c24; border-radius: 4px; }
        .alert-success { background: #d4edda; color: #155724; }
        .installment-row { display: flex; gap: 10px; margin-bottom: 10px; align-items: flex-end; }
        .installment-row input { flex: 1; }
        .total-info { background: #e7f3ff; padding: 15px; border-radius: 4px; margin-bottom: 20px; }
        .total-info strong { font-size: 18px; }
        .student-info { background: #f8f9fa; padding: 15px; border-radius: 4px; margin-bottom: 20px; }
        #installments-container { margin-top: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 8px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f8f9fa; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Assign Fee to Student</h1>
        <a href="{{ route('admin.students.index') }}" class="btn btn-secondary">Back to Students</a>
    </div>

    <div class="container">
        <div class="card">
            @if(session('error'))
                <div class="alert">{{ session('error') }}</div>
            @endif
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            <div class="student-info">
                <strong>Student:</strong> {{ $student->name }} ({{ $student->email }})
            </div>

            <form method="POST" action="{{ route('admin.student-fees.store') }}" id="student-fee-form">
                @csrf
                <input type="hidden" name="student_id" value="{{ $student->id }}">

                <div class="form-group">
                    <label for="course_id">Course *</label>
                    <select name="course_id" id="course_id" required>
                        <option value="">Select Course</option>
                        @foreach($courses as $course)
                            @if($course->fee && isset($course->fee->status) && strtolower($course->fee->status) === 'approved')
                                <option value="{{ $course->id }}" data-fee="{{ $course->fee->total_amount }}" {{ old('course_id') == $course->id ? 'selected' : '' }}>
                                    {{ $course->title }} - ₹{{ number_format($course->fee->total_amount, 2) }}
                                </option>
                            @endif
                        @endforeach
                    </select>
                </div>

                <div class="total-info" id="total-fee-display" style="display: none;">
                    <strong>Total Fee: ₹<span id="total-fee-amount">0.00</span></strong>
                </div>

                <div class="form-group">
                    <label>Installments *</label>
                    <div id="installments-container">
                        <div class="installment-row">
                            <input type="number" name="installments[0][amount]" step="0.01" min="0.01" placeholder="Amount" required>
                            <input type="date" name="installments[0][due_date]" placeholder="Due Date" required>
                            <button type="button" class="btn btn-danger" onclick="removeInstallment(this)" style="display: none;">Remove</button>
                        </div>
                    </div>
                    <button type="button" class="btn" onclick="addInstallment()" style="margin-top: 10px;">Add Installment</button>
                    <div id="total-installments" style="margin-top: 10px; font-weight: bold; color: #333;">
                        Total Installments: ₹<span id="installments-sum">0.00</span>
                    </div>
                </div>

                <button type="submit" class="btn">Assign Fee</button>
            </form>
        </div>
    </div>

    <script>
        let installmentCount = 1;
        const courseSelect = document.getElementById('course_id');
        const totalFeeDisplay = document.getElementById('total-fee-display');
        const totalFeeAmount = document.getElementById('total-fee-amount');

        courseSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const fee = parseFloat(selectedOption.getAttribute('data-fee')) || 0;
            
            if (fee > 0) {
                totalFeeAmount.textContent = fee.toFixed(2);
                totalFeeDisplay.style.display = 'block';
            } else {
                totalFeeDisplay.style.display = 'none';
            }
            updateInstallmentsSum();
        });

        function addInstallment() {
            const container = document.getElementById('installments-container');
            const newRow = document.createElement('div');
            newRow.className = 'installment-row';
            newRow.innerHTML = `
                <input type="number" name="installments[${installmentCount}][amount]" step="0.01" min="0.01" placeholder="Amount" required oninput="updateInstallmentsSum()">
                <input type="date" name="installments[${installmentCount}][due_date]" placeholder="Due Date" required>
                <button type="button" class="btn btn-danger" onclick="removeInstallment(this)">Remove</button>
            `;
            container.appendChild(newRow);
            installmentCount++;
            
            // Show remove buttons if more than one installment
            if (container.children.length > 1) {
                container.querySelectorAll('.btn-danger').forEach(btn => btn.style.display = 'inline-block');
            }
        }

        function removeInstallment(button) {
            const container = document.getElementById('installments-container');
            button.parentElement.remove();
            updateInstallmentsSum();
            
            // Hide remove buttons if only one installment left
            if (container.children.length === 1) {
                container.querySelectorAll('.btn-danger').forEach(btn => btn.style.display = 'none');
            }
        }

        function updateInstallmentsSum() {
            const amounts = document.querySelectorAll('input[name^="installments"][name$="[amount]"]');
            let sum = 0;
            amounts.forEach(input => {
                const value = parseFloat(input.value) || 0;
                sum += value;
            });
            document.getElementById('installments-sum').textContent = sum.toFixed(2);
        }

        // Add event listeners to existing amount inputs
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('input[name^="installments"][name$="[amount]"]').forEach(input => {
                input.addEventListener('input', updateInstallmentsSum);
            });
        });
    </script>
</body>
</html>
