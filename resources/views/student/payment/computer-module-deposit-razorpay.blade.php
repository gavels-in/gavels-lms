<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Computer Deposit Payment</title>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
</head>
<body style="font-family:sans-serif; background:#f5f5f5; margin:0;">
    <div style="max-width:680px; margin:40px auto; background:#fff; border-radius:10px; padding:24px;">
        <h2 style="margin-top:0;">Computer Deposit Payment</h2>
        <p>Request ID: #{{ (int) $requestRow->id }}</p>
        <p>Deposit Amount: <strong>₹{{ number_format((float) ($depositAmount ?? 0), 2) }}</strong></p>
        <button id="rzp-button" style="border:0; background:#0f766e; color:#fff; border-radius:6px; padding:10px 16px; cursor:pointer;">Pay Deposit</button>
    </div>

    <script>
        var options = {
            key: "{{ $keyId }}",
            amount: {{ (int) round(($depositAmount ?? 0) * 100) }},
            currency: "INR",
            name: "Gavels LMS",
            description: "Computer Module Deposit",
            order_id: "{{ $razorpayOrderId }}",
            handler: function () {
                window.location.href = "{{ route('student.computer-module.index') }}?payment=success";
            },
            prefill: {
                name: "{{ $user->name }}",
                email: "{{ $user->email }}"
            },
            theme: { color: "#0f766e" }
        };

        var rzp = new Razorpay(options);
        document.getElementById('rzp-button').onclick = function (e) {
            rzp.open();
            e.preventDefault();
        };
    </script>
</body>
</html>
