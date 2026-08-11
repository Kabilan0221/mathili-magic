<?php
require_once '../config/db_connect.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['customer_id']) || empty($_SESSION['cart']) || !isset($_SESSION['checkout_address'])) {
    redirect('cart.php');
}
?>
<!DOCTYPE html>
<html lang="ta">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" href="../assets/images/logo.png" type="image/png">
<title>Payment - Mythili Magic Makes</title>
<link rel="stylesheet" href="../assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
<?php include '../includes/customer_header.php'; ?>

<div class="card" style="text-align:center;">
    <h2>Complete payment</h2>
    <p class="sub">Secure checkout powered by Razorpay</p>
    <div id="status" style="color:var(--muted); font-size:14px; margin-bottom:16px;">Preparing your payment...</div>
    <button id="retryBtn" class="btn btn-gold btn-block" style="display:none;">Pay now</button>
</div>

<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
async function startPayment() {
    document.getElementById('status').textContent = 'Preparing your payment...';
    document.getElementById('retryBtn').style.display = 'none';

    const res = await fetch('create_order.php');
    const data = await res.json();

    if (data.error) {
        document.getElementById('status').textContent = data.error;
        document.getElementById('retryBtn').style.display = 'block';
        return;
    }

    const options = {
        key: data.key,
        amount: data.amount,
        currency: 'INR',
        name: 'Mythili Magic Makes',
        description: 'Order payment',
        order_id: data.order_id,
        prefill: {
            name: data.customer_name,
            contact: data.customer_phone
        },
        theme: { color: '#3B1F2B' },
        handler: function (response) {
            document.getElementById('status').textContent = 'Verifying your payment...';
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'payment_success.php';
            for (const key in response) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = key;
                input.value = response[key];
                form.appendChild(input);
            }
            document.body.appendChild(form);
            form.submit();
        },
        modal: {
            ondismiss: function () {
                document.getElementById('status').textContent = 'Payment cancelled.';
                document.getElementById('retryBtn').style.display = 'block';
            }
        }
    };

    const rzp = new Razorpay(options);
    rzp.open();
    document.getElementById('status').textContent = 'Opening Razorpay window...';
}

document.getElementById('retryBtn').addEventListener('click', startPayment);
startPayment();
</script>
<?php include '../includes/customer_footer.php'; ?>
</body>
</html>
