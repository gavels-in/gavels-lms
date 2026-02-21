<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Main Exam Fee Payment</title>
    <style>
        :root {
            --exam-gold: #E6C200;
            --exam-gold-muted: #d8bc5a;
            --exam-dark: #0b1220;
            --exam-panel: #111827;
            --exam-border: #1f2937;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            background: linear-gradient(180deg, #3E2723 0%, #5D4037 100%);
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        .exam-pay-card {
            width: min(520px, 100%);
            background: var(--exam-dark);
            border: 1px solid var(--exam-border);
            border-radius: 14px;
            padding: 22px;
            box-shadow: 0 16px 40px rgba(0, 0, 0, 0.28);
        }

        .exam-pay-title,
        .exam-pay-amount {
            margin: 0;
            color: var(--exam-gold);
            font-weight: 700;
            text-shadow: 0 0 1px rgba(0,0,0,0.6);
            letter-spacing: 0.3px;
        }

        .exam-pay-title {
            font-size: 1.3rem;
            margin-bottom: 8px;
        }

        .exam-pay-note {
            margin: 0 0 14px;
            color: var(--exam-gold-muted);
            font-size: 0.92rem;
            font-weight: 600;
            text-shadow: 0 0 1px rgba(0,0,0,0.6);
            letter-spacing: 0.3px;
        }

        .exam-pay-amount {
            margin-bottom: 16px;
            font-size: 1.05rem;
        }

        .exam-pay-btn {
            padding: 11px 16px;
            border-radius: 10px;
            border: 1px solid #FFD700;
            background: #FFD700;
            color: #3E2723;
            font-size: 0.92rem;
            font-weight: 700;
            cursor: pointer;
            transition: background-color 0.2s ease, transform 0.2s ease;
        }

        .exam-pay-btn:hover {
            background: #f3cf45;
            transform: translateY(-1px);
        }
    </style>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
</head>
<body>
    <div class="exam-pay-card">
        <h2 class="exam-pay-title">Main Exam Fee</h2>
        <p class="exam-pay-note">Proceed with secure payment to complete your exam form.</p>
        <p class="exam-pay-amount">Amount: ₹{{ number_format((float) ($amount ?? 0), 2) }}</p>
        <button id="rzp-button" class="exam-pay-btn">Pay Now</button>
    </div>

    <script>
        var options = {
            "key": "{{ $keyId }}",
            "amount": {{ (int) ($amount ?? 0) * 100 }},
            "currency": "INR",
            "name": "Gavels LMS",
            "description": "Main Exam Form Fee",
            "order_id": "{{ $razorpayOrderId }}",
            "handler": function (response) {
                window.location.href = "{{ route('student.dashboard') }}?main_exam_payment=success";
            },
            "prefill": {
                "name": "{{ $user->name }}",
                "email": "{{ $user->email }}"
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
