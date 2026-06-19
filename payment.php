<?php
include 'includes/config.php';
$page_title = 'Payment';

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$uid      = (int)$_SESSION['user_id'];
$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

if ($order_id <= 0) {
    header('Location: cart.php');
    exit;
}

// Fetch order — must belong to this user
$order = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT * FROM orders 
    WHERE id = $order_id AND user_id = $uid 
    LIMIT 1
"));

if (!$order) {
    header('Location: orders.php');
    exit;
}

// If already paid, go to confirmation
if ($order['payment_status'] === 'paid') {
    header("Location: order-confirmation.php?order_id=$order_id");
    exit;
}

$error   = '';
$success = '';

// ── Handle Payment Submission ────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['process_payment'])) {

    $payment_method = $order['payment_method'];
    $amount         = $order['total_amount'];

    // ── CASH ON DELIVERY ────────────────────────────────
    if ($payment_method === 'Cash on Delivery') {
        // No processing needed, just confirm
        $txn_id = 'COD-' . strtoupper(uniqid());
        mysqli_query($conn,"
            UPDATE orders 
            SET payment_status = 'pending',
                transaction_id = '$txn_id',
                status         = 'processing'
            WHERE id = $order_id
        ");
        header("Location: order-confirmation.php?order_id=$order_id");
        exit;
    }

    // ── JAZZCASH ────────────────────────────────────────
    if ($payment_method === 'JazzCash') {
        $mobile = trim($_POST['jazzcash_mobile'] ?? '');
        $cnic   = trim($_POST['jazzcash_cnic']   ?? '');

        if (empty($mobile) || strlen($mobile) < 11) {
            $error = 'Please enter a valid JazzCash mobile number.';
        } elseif (empty($cnic) || strlen($cnic) < 6) {
            $error = 'Please enter your CNIC last 6 digits.';
        } else {
            // Simulate JazzCash processing
            // In real project: integrate JazzCash REST API here
            $txn_id = 'JC-' . strtoupper(substr(md5(time()), 0, 10));

            mysqli_query($conn,"
                UPDATE orders 
                SET payment_status = 'paid',
                    transaction_id = '$txn_id',
                    status         = 'processing'
                WHERE id = $order_id
            ");

            $_SESSION['payment_success'] = [
                'method' => 'JazzCash',
                'txn_id' => $txn_id,
                'amount' => $amount,
            ];

            header("Location: order-confirmation.php?order_id=$order_id&paid=1");
            exit;
        }
    }

    // ── EASYPAISA ───────────────────────────────────────
    if ($payment_method === 'EasyPaisa') {
        $mobile = trim($_POST['easypaisa_mobile'] ?? '');

        if (empty($mobile) || strlen($mobile) < 11) {
            $error = 'Please enter a valid EasyPaisa mobile number.';
        } else {
            // Simulate EasyPaisa processing
            $txn_id = 'EP-' . strtoupper(substr(md5(time()), 0, 10));

            mysqli_query($conn,"
                UPDATE orders 
                SET payment_status = 'paid',
                    transaction_id = '$txn_id',
                    status         = 'processing'
                WHERE id = $order_id
            ");

            $_SESSION['payment_success'] = [
                'method' => 'EasyPaisa',
                'txn_id' => $txn_id,
                'amount' => $amount,
            ];

            header("Location: order-confirmation.php?order_id=$order_id&paid=1");
            exit;
        }
    }
}
?>
<?php include 'includes/header.php'; ?>

<!-- CHECKOUT STEPS BAR -->
<div class="checkout-steps-bar">
    <div class="container">
        <div class="checkout-steps">
            <div class="checkout-step done">
                <span class="step-num"><i class="bi bi-check-lg"></i></span>
                <span class="step-label">Cart</span>
            </div>
            <div class="step-line done"></div>
            <div class="checkout-step done">
                <span class="step-num"><i class="bi bi-check-lg"></i></span>
                <span class="step-label">Checkout</span>
            </div>
            <div class="step-line done"></div>
            <div class="checkout-step active">
                <span class="step-num">3</span>
                <span class="step-label">Payment</span>
            </div>
            <div class="step-line"></div>
            <div class="checkout-step">
                <span class="step-num">4</span>
                <span class="step-label">Confirmation</span>
            </div>
        </div>
    </div>
</div>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-6">

            <!-- Error Alert -->
            <?php if ($error): ?>
                <div class="alert alert-danger d-flex align-items-center gap-2 mb-4">
                    <i class="bi bi-exclamation-circle-fill"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <!-- Order Summary Box -->
            <div class="payment-summary-box mb-4">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="payment-summary-label">Order</div>
                        <div class="payment-summary-id">
                            #<?php echo str_pad($order['id'],5,'0',STR_PAD_LEFT); ?>
                        </div>
                    </div>
                    <div class="text-end">
                        <div class="payment-summary-label">Amount to Pay</div>
                        <div class="payment-summary-amount">
                            Rs. <?php echo number_format($order['total_amount']); ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Payment Method Card -->
            <div class="checkout-card">
                <div class="checkout-card-header">
                    <i class="bi bi-credit-card-fill text-accent me-2"></i>
                    Payment via <?php echo htmlspecialchars($order['payment_method']); ?>
                </div>
                <div class="checkout-card-body">

                    <form method="POST">

                    <!-- ══ CASH ON DELIVERY ══ -->
                    <?php if ($order['payment_method'] === 'Cash on Delivery'): ?>

                        <div class="payment-method-display">
                            <div class="pmd-icon">💵</div>
                            <div class="pmd-info">
                                <h5>Cash on Delivery</h5>
                                <p>
                                    You will pay <strong>Rs. <?php echo number_format($order['total_amount']); ?></strong>
                                    when your order arrives at your doorstep.
                                </p>
                            </div>
                        </div>

                        <div class="cod-info-box">
                            <i class="bi bi-info-circle text-accent me-2"></i>
                            Please keep the exact amount ready at the time of delivery.
                        </div>

                        <button type="submit" name="process_payment"
                                class="btn-checkout-now mt-4">
                            <i class="bi bi-check-circle me-2"></i>
                            Confirm Order
                        </button>

                    <!-- ══ JAZZCASH ══ -->
                    <?php elseif ($order['payment_method'] === 'JazzCash'): ?>

                        <div class="payment-method-display">
                            <div class="pmd-icon">📱</div>
                            <div class="pmd-info">
                                <h5>JazzCash Mobile Payment</h5>
                                <p>Enter your JazzCash registered number to complete payment.</p>
                            </div>
                        </div>

                        <div class="jazzcash-form">

                            <div class="form-group-custom">
                                <label class="form-label-custom">
                                    JazzCash Mobile Number
                                    <span class="text-danger">*</span>
                                </label>
                                <div class="input-icon-wrap">
                                    <i class="bi bi-telephone input-icon"></i>
                                    <input type="text"
                                           name="jazzcash_mobile"
                                           class="form-control-custom"
                                           placeholder="e.g. 03001234567"
                                           maxlength="11"
                                           required>
                                </div>
                            </div>

                            <div class="form-group-custom">
                                <label class="form-label-custom">
                                    CNIC Last 6 Digits
                                    <span class="text-danger">*</span>
                                </label>
                                <div class="input-icon-wrap">
                                    <i class="bi bi-credit-card input-icon"></i>
                                    <input type="text"
                                           name="jazzcash_cnic"
                                           class="form-control-custom"
                                           placeholder="e.g. 123456"
                                           maxlength="6"
                                           required>
                                </div>
                                <small class="text-muted">
                                    Last 6 digits of your CNIC linked to JazzCash
                                </small>
                            </div>

                            <div class="payment-amount-confirm">
                                <span>Amount to be deducted:</span>
                                <span class="pay-amount-num">
                                    Rs. <?php echo number_format($order['total_amount']); ?>
                                </span>
                            </div>

                        </div>

                        <button type="submit" name="process_payment"
                                class="btn-checkout-now mt-3"
                                onclick="return confirmPayment('JazzCash')">
                            <i class="bi bi-phone me-2"></i>
                            Pay Rs. <?php echo number_format($order['total_amount']); ?> via JazzCash
                        </button>

                    <!-- ══ EASYPAISA ══ -->
                    <?php elseif ($order['payment_method'] === 'EasyPaisa'): ?>

                        <div class="payment-method-display">
                            <div class="pmd-icon">💳</div>
                            <div class="pmd-info">
                                <h5>EasyPaisa Mobile Payment</h5>
                                <p>Enter your EasyPaisa registered number to complete payment.</p>
                            </div>
                        </div>

                        <div class="jazzcash-form">

                            <div class="form-group-custom">
                                <label class="form-label-custom">
                                    EasyPaisa Mobile Number
                                    <span class="text-danger">*</span>
                                </label>
                                <div class="input-icon-wrap">
                                    <i class="bi bi-telephone input-icon"></i>
                                    <input type="text"
                                           name="easypaisa_mobile"
                                           class="form-control-custom"
                                           placeholder="e.g. 03001234567"
                                           maxlength="11"
                                           required>
                                </div>
                            </div>

                            <div class="payment-amount-confirm">
                                <span>Amount to be deducted:</span>
                                <span class="pay-amount-num">
                                    Rs. <?php echo number_format($order['total_amount']); ?>
                                </span>
                            </div>

                        </div>

                        <button type="submit" name="process_payment"
                                class="btn-checkout-now mt-3"
                                onclick="return confirmPayment('EasyPaisa')">
                            <i class="bi bi-wallet2 me-2"></i>
                            Pay Rs. <?php echo number_format($order['total_amount']); ?> via EasyPaisa
                        </button>

                    <?php endif; ?>

                    </form>

                </div>
            </div>

            <!-- Security Note -->
            <div class="security-note mt-3">
                <i class="bi bi-shield-check text-accent"></i>
                <span>
                    Your payment information is secure and encrypted.
                    This is a demo payment system for educational purposes.
                </span>
            </div>

            <!-- Back Link -->
            <div class="text-center mt-3">
                <a href="orders.php" class="text-muted small">
                    <i class="bi bi-arrow-left me-1"></i>
                    Back to My Orders
                </a>
            </div>

        </div>
    </div>
</div>

<script>
function confirmPayment(method) {
    return confirm(
        'Confirm payment of Rs. <?php echo number_format($order["total_amount"]); ?> via ' + method + '?'
    );
}
</script>

<?php include 'includes/footer.php'; ?>