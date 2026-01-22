<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment - {{ $installment->fee->course->title }}</title>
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
            <h2>{{ $installment->fee->course->title }}</h2>
            <p>Installment #{{ $installment->installment_no }}</p>
            <div class="amount">₹{{ number_format($totalAmount, 2) }}</div>
            <div class="details">
                <p><strong>Installment Amount:</strong> ₹{{ number_format($installment->amount, 2) }}</p>
                @if($lateFee)
                    <p><strong>Late Fee:</strong> ₹{{ number_format($lateFeeAmount, 2) }} ({{ $lateFee->days_late }} days late)</p>
                @endif
            </div>
            <button id="rzp-button" class="btn">Pay Now</button>
        </div>
    </div>

    <script>
        var options = {
            "key": "{{ $keyId }}",
            "amount": {{ $totalAmount * 100 }},
            "currency": "INR",
            "name": "Gavels LMS",
            "description": "Installment #{{ $installment->installment_no }} - {{ $installment->fee->course->title }}",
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
