<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment - {{ $installment->studentFee->enrollment->course->title ?? 'Installment' }}</title>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: sans-serif; background: #f5f5f5; }
        .header { background: white; padding: 20px; margin-bottom: 20px; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .card { background: white; padding: 30px; border-radius: 4px; text-align: center; }
        .btn { padding: 12px 24px; background: #4a90e2; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; }
        .amount { font-size: 32px; font-weight: bold; color: #333; margin: 20px 0; }
        .details { margin: 20px 0; text-align: left; }
        .details p { margin: 10px 0; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Payment</h1>
        <a href="{{ route('student.fees.index') }}">Back</a>
    </div>

    <div class="container">
        <div class="card">
            <h2>Next Installment</h2>
            @if(!empty($courseInstallment))
                <p>Course Installment #{{ $courseInstallment->installment_no }}</p>
            @elseif(!empty($computerInstallment))
                <p>Computer Installment #{{ (int) ($computerInstallment->installment_number ?? 0) ?: '—' }}</p>
            @endif
            <div class="amount">₹{{ number_format($final_payable ?? 0, 2) }}</div>
            <div class="details">
                <p><strong>Course EMI:</strong> ₹{{ number_format((float) ($course_base_amount ?? $course_payable ?? 0), 2) }}</p>
                @if((float) ($course_late_fee ?? 0) > 0)
                    <p><strong>Late Fee:</strong> ₹{{ number_format((float) ($course_late_fee ?? 0), 2) }}</p>
                @endif
                @if(!empty($computerInstallment))
                    <p><strong>Computer EMI:</strong> ₹{{ number_format((float) ($computer_payable ?? 0), 2) }}</p>
                @endif
                <p><strong>Total Payable:</strong> ₹{{ number_format($final_payable ?? 0, 2) }}</p>
            </div>
            <button id="rzp-button" class="btn">Pay Now</button>
        </div>
    </div>

    <script>
        var options = {
            "key": "{{ $keyId }}",
            "amount": {{ (int) round(($final_payable ?? 0) * 100) }},
            "currency": "INR",
            "name": "Gavels LMS",
            "description": "Course + Computer Installment Payment",
            "order_id": "{{ $razorpayOrderId }}",
            "handler": function (response) {
                window.location.href = "{{ route('student.fees.index') }}?payment=success";
            },
            "prefill": {
                "name": "{{ $user->name }}",
                "email": "{{ $user->email }}"
            },
            "theme": {
                "color": "#4a90e2"
            }
        };
        var rzp = new Razorpay(options);
        document.getElementById('rzp-button').onclick = function(e){
            rzp.open();
            e.preventDefault();
        };
    </script>
</body>
</html>
