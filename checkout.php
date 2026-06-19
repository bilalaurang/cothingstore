<?php
include 'includes/config.php';
$page_title = 'Checkout';

if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_after_login'] = 'checkout.php';
    header('Location: login.php');
    exit;
}

$uid = (int)$_SESSION['user_id'];

$cart_items = mysqli_query($conn,"
    SELECT c.id as cart_id, c.quantity,
           p.id as product_id, p.name, p.price, p.sale_price,
           p.image, p.stock
    FROM cart c
    JOIN products p ON c.product_id = p.id
    WHERE c.user_id = $uid
");

$cart_rows = [];
$subtotal  = 0;
while ($row = mysqli_fetch_assoc($cart_items)) {
    $row['unit_price'] = $row['sale_price'] ?? $row['price'];
    $row['line_total'] = $row['unit_price'] * $row['quantity'];
    $subtotal         += $row['line_total'];
    $cart_rows[]       = $row;
}

if (empty($cart_rows)) {
    header('Location: cart.php');
    exit;
}

$shipping    = $subtotal < 2000 ? 200 : 0;
$grand_total = $subtotal + $shipping;

$user = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT * FROM users WHERE id = $uid LIMIT 1"
));

$errors = [];
$form   = [
    'name'    => $user['full_name'] ?? '',
    'phone'   => $user['phone']     ?? '',
    'address' => $user['address']   ?? '',
    'city'    => '',
    'payment' => 'Cash on Delivery',
    'notes'   => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $form['name']    = trim($_POST['name']    ?? '');
    $form['phone']   = trim($_POST['phone']   ?? '');
    $form['address'] = trim($_POST['address'] ?? '');
    $form['city']    = trim($_POST['city']    ?? '');
    $form['payment'] = trim($_POST['payment'] ?? 'Cash on Delivery');
    $form['notes']   = trim($_POST['notes']   ?? '');

    if (empty($form['name']))    $errors[] = 'Full name is required.';
    if (empty($form['phone']))   $errors[] = 'Phone number is required.';
    if (empty($form['address'])) $errors[] = 'Street address is required.';
    if (empty($form['city']))    $errors[] = 'City is required.';

    if (empty($errors)) {
        $full_address = $form['address'] . ', ' . $form['city'];
        $s_name    = mysqli_real_escape_string($conn, $form['name']);
        $s_phone   = mysqli_real_escape_string($conn, $form['phone']);
        $s_address = mysqli_real_escape_string($conn, $full_address);
        $s_payment = mysqli_real_escape_string($conn, $form['payment']);

        mysqli_begin_transaction($conn);
        try {
            mysqli_query($conn,"
                INSERT INTO orders (user_id, total_amount, status,
                     shipping_name, shipping_address, shipping_phone, payment_method)
                VALUES ($uid, $grand_total, 'pending',
                     '$s_name', '$s_address', '$s_phone', '$s_payment')
            ");
            $order_id = mysqli_insert_id($conn);

            foreach ($cart_rows as $item) {
                $pid   = (int)$item['product_id'];
                $qty   = (int)$item['quantity'];
                $price = (float)$item['unit_price'];
                mysqli_query($conn,"INSERT INTO order_items (order_id, product_id, quantity, price) VALUES ($order_id, $pid, $qty, $price)");
                mysqli_query($conn,"UPDATE products SET stock = stock - $qty WHERE id = $pid AND stock >= $qty");
            }

            mysqli_query($conn,"DELETE FROM cart WHERE user_id = $uid");
            mysqli_commit($conn);
            header("Location: payment.php?order_id=$order_id");
            exit;
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $errors[] = 'Something went wrong. Please try again.';
        }
    }
}
?>
<?php include 'includes/header.php'; ?>

<style>
/* ===== CHECKOUT PAGE STYLES ===== */
.checkout-wrap {
    background: #f1f5f9;
    min-height: 100vh;
    padding: 40px 0 60px;
}

/* Steps Bar */
.steps-bar {
    background: #fff;
    border-bottom: 1px solid #e8e0d8;
    padding: 16px 0;
    margin-bottom: 36px;
}

.steps-inner {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0;
    max-width: 500px;
    margin: 0 auto;
}

.step-dot {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
}

.step-circle {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: #e2e8f0;
    color: #94a3b8;
    font-size: 0.85rem;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 2px solid #e2e8f0;
    transition: all 0.3s;
}

.step-dot.done .step-circle {
    background: #16a34a;
    border-color: #16a34a;
    color: #fff;
}

.step-dot.active .step-circle {
    background: #e94560;
    border-color: #e94560;
    color: #fff;
    box-shadow: 0 4px 12px rgba(233,69,96,0.35);
}

.step-text {
    font-size: 0.68rem;
    font-weight: 700;
    color: #94a3b8;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.step-dot.done .step-text,
.step-dot.active .step-text {
    color: #1e293b;
}

.step-connector {
    width: 70px;
    height: 2px;
    background: #e2e8f0;
    margin: 0 4px;
    margin-bottom: 22px;
    transition: background 0.3s;
}

.step-connector.done { background: #16a34a; }

/* ===== SECTION CARDS ===== */
.section-card {
    background: #fff;
    border-radius: 20px;
    border: 1px solid #e2e8f0;
    overflow: hidden;
    box-shadow: 0 2px 16px rgba(0,0,0,0.06);
    margin-bottom: 24px;
}

.section-card-head {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 18px 24px;
    background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
    color: #fff;
}

.section-head-num {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: #e94560;
    color: #fff;
    font-size: 0.85rem;
    font-weight: 800;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.section-head-title {
    font-size: 1rem;
    font-weight: 700;
    margin-bottom: 1px;
    font-family: 'Playfair Display', serif;
}

.section-head-sub {
    font-size: 0.75rem;
    color: rgba(255,255,255,0.55);
}

.section-card-body {
    padding: 24px;
}

/* ===== FORM INPUTS ===== */
.field-group { margin-bottom: 18px; }

.field-label {
    display: block;
    font-size: 0.8rem;
    font-weight: 700;
    color: #1e293b;
    margin-bottom: 8px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.field-wrap {
    position: relative;
}

.field-icon {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    font-size: 0.95rem;
    pointer-events: none;
    z-index: 1;
}

.field-input {
    width: 100%;
    padding: 13px 16px 13px 42px;
    border: 2px solid #e2e8f0;
    border-radius: 12px;
    font-size: 0.92rem;
    font-family: 'DM Sans', sans-serif;
    color: #1e293b;
    background: #f8fafc;
    outline: none;
    transition: all 0.2s;
}

.field-input:focus {
    border-color: #e94560;
    background: #fff;
    box-shadow: 0 0 0 4px rgba(233,69,96,0.1);
}

.field-input::placeholder { color: #cbd5e1; }

.field-input[readonly] {
    background: #f1f5f9;
    cursor: not-allowed;
    color: #64748b;
}

.field-textarea {
    width: 100%;
    padding: 13px 16px;
    border: 2px solid #e2e8f0;
    border-radius: 12px;
    font-size: 0.9rem;
    font-family: 'DM Sans', sans-serif;
    color: #1e293b;
    background: #f8fafc;
    outline: none;
    resize: none;
    transition: all 0.2s;
}

.field-textarea:focus {
    border-color: #e94560;
    background: #fff;
    box-shadow: 0 0 0 4px rgba(233,69,96,0.1);
}

/* ===== PAYMENT CARDS ===== */
.payment-grid {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.payment-card-btn {
    display: flex;
    align-items: center;
    gap: 0;
    border: 2.5px solid #e2e8f0;
    border-radius: 16px;
    padding: 0;
    cursor: pointer;
    transition: all 0.25s;
    background: #fff;
    overflow: hidden;
    position: relative;
    user-select: none;
}

.payment-card-btn:hover {
    border-color: #1a1a2e;
    box-shadow: 0 6px 20px rgba(0,0,0,0.1);
    transform: translateY(-2px);
}

.payment-card-btn.active-pay {
    border-color: #e94560;
    background: linear-gradient(135deg, rgba(233,69,96,0.04) 0%, rgba(233,69,96,0.02) 100%);
    box-shadow: 0 6px 24px rgba(233,69,96,0.2);
    transform: translateY(-2px);
}

.payment-card-btn input[type="radio"] { display: none; }

.pay-left-stripe {
    width: 6px;
    height: 100%;
    min-height: 80px;
    background: #e2e8f0;
    flex-shrink: 0;
    transition: background 0.25s;
}

.payment-card-btn.active-pay .pay-left-stripe {
    background: #e94560;
}

.pay-body {
    display: flex;
    align-items: center;
    gap: 16px;
    flex: 1;
    padding: 16px 18px;
}

.pay-icon-box {
    width: 56px;
    height: 56px;
    border-radius: 14px;
    background: #f1f5f9;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.8rem;
    flex-shrink: 0;
    transition: all 0.25s;
    border: 1px solid #e2e8f0;
}

.payment-card-btn.active-pay .pay-icon-box {
    background: rgba(233,69,96,0.08);
    border-color: rgba(233,69,96,0.25);
}

.pay-text { flex: 1; }

.pay-title {
    font-size: 1rem;
    font-weight: 700;
    color: #1e293b;
    margin-bottom: 3px;
    font-family: 'Playfair Display', serif;
}

.pay-subtitle {
    font-size: 0.78rem;
    color: #64748b;
    line-height: 1.4;
}

.pay-right {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    padding-right: 16px;
    flex-shrink: 0;
}

.pay-tag {
    font-size: 0.65rem;
    font-weight: 800;
    padding: 4px 10px;
    border-radius: 50px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    white-space: nowrap;
}

.pay-tag-popular { background: #fef3c7; color: #d97706; }
.pay-tag-instant  { background: #dcfce7; color: #16a34a; }

.pay-check-circle {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    border: 2.5px solid #e2e8f0;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.9rem;
    color: transparent;
    transition: all 0.25s;
    background: #f8fafc;
}

.payment-card-btn.active-pay .pay-check-circle {
    background: #e94560;
    border-color: #e94560;
    color: #fff;
}

.pay-notice {
    background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
    border: 1px solid #bfdbfe;
    border-radius: 12px;
    padding: 14px 18px;
    font-size: 0.84rem;
    color: #1d4ed8;
    line-height: 1.6;
    margin-top: 16px;
    display: flex;
    align-items: flex-start;
    gap: 10px;
}

.pay-notice i { flex-shrink: 0; margin-top: 2px; }

/* ===== ORDER SUMMARY CARD ===== */
.summary-outer {
    background: #fff;
    border-radius: 20px;
    border: 1px solid #e2e8f0;
    overflow: hidden;
    box-shadow: 0 8px 32px rgba(0,0,0,0.1);
    position: sticky;
    top: 90px;
}

.summary-head {
    background: linear-gradient(135deg, #1a1a2e 0%, #0f3460 100%);
    padding: 18px 24px;
    color: #fff;
}

.summary-head-title {
    font-family: 'Playfair Display', serif;
    font-size: 1.1rem;
    font-weight: 800;
    margin-bottom: 2px;
}

.summary-head-sub {
    font-size: 0.75rem;
    color: rgba(255,255,255,0.5);
}

.summary-items {
    max-height: 240px;
    overflow-y: auto;
    border-bottom: 1px solid #f1f5f9;
}

.summary-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 13px 20px;
    border-bottom: 1px solid #f8fafc;
    transition: background 0.15s;
}

.summary-item:last-child { border-bottom: none; }
.summary-item:hover { background: #fafaf9; }

.summary-item-img {
    width: 52px;
    height: 52px;
    border-radius: 10px;
    overflow: hidden;
    background: #f0ebe4;
    flex-shrink: 0;
    position: relative;
    border: 1px solid #e2e8f0;
}

.summary-item-img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.summary-item-no-img {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #cbd5e1;
    font-size: 1.3rem;
}

.summary-item-qty {
    position: absolute;
    top: -5px;
    right: -5px;
    background: #e94560;
    color: #fff;
    font-size: 0.58rem;
    font-weight: 800;
    width: 17px;
    height: 17px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.summary-item-info { flex: 1; min-width: 0; }

.summary-item-name {
    font-size: 0.85rem;
    font-weight: 600;
    color: #1e293b;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    margin-bottom: 3px;
}

.summary-item-price {
    font-size: 0.75rem;
    color: #64748b;
}

.summary-item-total {
    font-size: 0.9rem;
    font-weight: 700;
    color: #1e293b;
    flex-shrink: 0;
}

.summary-calc {
    padding: 16px 20px;
    border-bottom: 1px solid #f1f5f9;
}

.calc-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 0.88rem;
    color: #64748b;
    margin-bottom: 8px;
}

.calc-row:last-child { margin-bottom: 0; }

.calc-row span:last-child {
    font-weight: 600;
    color: #1e293b;
}

.free-ship-tag {
    background: #dcfce7;
    color: #16a34a;
    font-size: 0.65rem;
    font-weight: 800;
    padding: 2px 7px;
    border-radius: 50px;
    margin-left: 6px;
}

.summary-total {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 16px 20px;
    border-bottom: 1px solid #f1f5f9;
    background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
}

.summary-total-label {
    font-size: 0.9rem;
    font-weight: 700;
    color: #1e293b;
}

.summary-total-amount {
    font-family: 'Playfair Display', serif;
    font-size: 1.4rem;
    font-weight: 900;
    color: #e94560;
}

.summary-pay-selected {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 20px;
    border-bottom: 1px solid #f1f5f9;
    background: #f8fafc;
    font-size: 0.84rem;
}

.summary-pay-label {
    font-size: 0.7rem;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    color: #94a3b8;
    font-weight: 700;
    margin-bottom: 1px;
}

.summary-pay-value {
    font-size: 0.88rem;
    font-weight: 700;
    color: #1e293b;
}

/* ===== PLACE ORDER BUTTON ===== */
.place-order-btn {
    display: flex;
    align-items: center;
    justify-content: space-between;
    width: 100%;
    padding: 0;
    background: none;
    border: none;
    cursor: pointer;
    font-family: 'DM Sans', sans-serif;
    transition: all 0.25s;
}

.place-order-btn:disabled {
    opacity: 0.7;
    cursor: not-allowed;
}

.btn-main-part {
    flex: 1;
    background: linear-gradient(135deg, #e94560 0%, #c73652 100%);
    color: #fff;
    padding: 18px 20px;
    font-size: 0.95rem;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: all 0.25s;
}

.place-order-btn:not(:disabled):hover .btn-main-part {
    background: linear-gradient(135deg, #c73652 0%, #a02840 100%);
}

.btn-amount-chip {
    background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
    color: #fff;
    padding: 18px 20px;
    font-size: 0.95rem;
    font-weight: 800;
    font-family: 'Playfair Display', serif;
    flex-shrink: 0;
    transition: all 0.25s;
    border-left: 1px solid rgba(255,255,255,0.1);
}

.place-order-btn:not(:disabled):hover .btn-amount-chip {
    background: linear-gradient(135deg, #16213e 0%, #0f1a2e 100%);
}

/* ===== TRUST BADGES ===== */
.trust-row {
    display: flex;
    justify-content: space-around;
    align-items: center;
    padding: 14px 16px;
    background: #f8fafc;
    border-top: 1px solid #f1f5f9;
}

.trust-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 5px;
    font-size: 0.68rem;
    color: #64748b;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    text-align: center;
}

.trust-item i {
    font-size: 1.2rem;
    color: #e94560;
}

/* ===== ERROR ALERT ===== */
.checkout-error {
    background: #fee2e2;
    border: 1px solid #fecaca;
    border-radius: 12px;
    padding: 14px 18px;
    color: #7f1d1d;
    font-size: 0.9rem;
    margin-bottom: 24px;
    display: flex;
    gap: 10px;
    align-items: flex-start;
}
</style>

<!-- STEPS BAR -->
<div class="steps-bar">
    <div class="container">
        <div class="steps-inner">
            <div class="step-dot done">
                <div class="step-circle"><i class="bi bi-check-lg"></i></div>
                <div class="step-text">Cart</div>
            </div>
            <div class="step-connector done"></div>
            <div class="step-dot active">
                <div class="step-circle">2</div>
                <div class="step-text">Checkout</div>
            </div>
            <div class="step-connector"></div>
            <div class="step-dot">
                <div class="step-circle">3</div>
                <div class="step-text">Payment</div>
            </div>
            <div class="step-connector"></div>
            <div class="step-dot">
                <div class="step-circle">4</div>
                <div class="step-text">Done</div>
            </div>
        </div>
    </div>
</div>

<div class="checkout-wrap">
<div class="container">

    <?php if (!empty($errors)): ?>
    <div class="checkout-error">
        <i class="bi bi-exclamation-circle-fill" style="font-size:1.1rem;flex-shrink:0;"></i>
        <div>
            <strong>Please fix the following:</strong>
            <ul style="margin:6px 0 0;padding-left:16px;">
                <?php foreach ($errors as $e): ?>
                    <li><?php echo htmlspecialchars($e); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <?php endif; ?>

    <form method="POST" id="checkoutForm">
    <div class="row g-4 align-items-start">

        <!-- ════ LEFT COLUMN ════ -->
        <div class="col-lg-7">

            <!-- SHIPPING CARD -->
            <div class="section-card">
                <div class="section-card-head">
                    <div class="section-head-num">1</div>
                    <div>
                        <div class="section-head-title">Shipping Information</div>
                        <div class="section-head-sub">Where should we deliver your order?</div>
                    </div>
                </div>
                <div class="section-card-body">
                    <div class="row g-3">

                        <div class="col-md-6">
                            <div class="field-group">
                                <label class="field-label">
                                    Full Name <span style="color:#e94560;">*</span>
                                </label>
                                <div class="field-wrap">
                                    <i class="bi bi-person field-icon"></i>
                                    <input type="text" name="name"
                                           class="field-input"
                                           placeholder="Recipient full name"
                                           value="<?php echo htmlspecialchars($form['name']); ?>"
                                           required>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="field-group">
                                <label class="field-label">
                                    Phone Number <span style="color:#e94560;">*</span>
                                </label>
                                <div class="field-wrap">
                                    <i class="bi bi-telephone field-icon"></i>
                                    <input type="text" name="phone"
                                           class="field-input"
                                           placeholder="e.g. 0300-1234567"
                                           value="<?php echo htmlspecialchars($form['phone']); ?>"
                                           required>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="field-group">
                                <label class="field-label">
                                    Street Address <span style="color:#e94560;">*</span>
                                </label>
                                <div class="field-wrap">
                                    <i class="bi bi-house field-icon"></i>
                                    <input type="text" name="address"
                                           class="field-input"
                                           placeholder="House no., street, area, landmark"
                                           value="<?php echo htmlspecialchars($form['address']); ?>"
                                           required>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="field-group">
                                <label class="field-label">
                                    City <span style="color:#e94560;">*</span>
                                </label>
                                <div class="field-wrap">
                                    <i class="bi bi-building field-icon"></i>
                                    <input type="text" name="city"
                                           class="field-input"
                                           placeholder="e.g. Karachi, Lahore"
                                           value="<?php echo htmlspecialchars($form['city']); ?>"
                                           required>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="field-group">
                                <label class="field-label">Country</label>
                                <div class="field-wrap">
                                    <i class="bi bi-globe field-icon"></i>
                                    <input type="text" class="field-input"
                                           value="Pakistan" readonly>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="field-group" style="margin-bottom:0;">
                                <label class="field-label">
                                    Order Notes
                                    <span style="color:#94a3b8;font-weight:400;text-transform:none;">
                                        (optional)
                                    </span>
                                </label>
                                <textarea name="notes"
                                          class="field-textarea"
                                          rows="3"
                                          placeholder="Any special delivery instructions, preferred time, etc."><?php echo htmlspecialchars($form['notes']); ?></textarea>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

            <!-- PAYMENT METHOD CARD -->
            <div class="section-card">
                <div class="section-card-head">
                    <div class="section-head-num">2</div>
                    <div>
                        <div class="section-head-title">Payment Method</div>
                        <div class="section-head-sub">Choose how you want to pay for your order</div>
                    </div>
                </div>
                <div class="section-card-body">

                    <div class="payment-grid">

                        <!-- CASH ON DELIVERY -->
                        <label class="payment-card-btn active-pay"
                               id="pay-cod"
                               onclick="selectPay('Cash on Delivery','pay-cod')">
                            <input type="radio" name="payment"
                                   value="Cash on Delivery" checked>
                            <div class="pay-left-stripe"></div>
                            <div class="pay-body">
                                <div class="pay-icon-box">💵</div>
                                <div class="pay-text">
                                    <div class="pay-title">Cash on Delivery</div>
                                    <div class="pay-subtitle">
                                        Pay with cash when your order arrives at your doorstep.
                                        No advance payment needed.
                                    </div>
                                </div>
                            </div>
                            <div class="pay-right">
                                <span class="pay-tag pay-tag-popular">Most Popular</span>
                                <div class="pay-check-circle">
                                    <i class="bi bi-check-lg"></i>
                                </div>
                            </div>
                        </label>

                        <!-- JAZZCASH -->
                        <label class="payment-card-btn"
                               id="pay-jazz"
                               onclick="selectPay('JazzCash','pay-jazz')">
                            <input type="radio" name="payment" value="JazzCash">
                            <div class="pay-left-stripe"></div>
                            <div class="pay-body">
                                <div class="pay-icon-box">📱</div>
                                <div class="pay-text">
                                    <div class="pay-title">JazzCash</div>
                                    <div class="pay-subtitle">
                                        Pay instantly using your JazzCash mobile wallet.
                                        Fast, secure &amp; easy.
                                    </div>
                                </div>
                            </div>
                            <div class="pay-right">
                                <span class="pay-tag pay-tag-instant">Instant</span>
                                <div class="pay-check-circle">
                                    <i class="bi bi-check-lg"></i>
                                </div>
                            </div>
                        </label>

                        <!-- EASYPAISA -->
                        <label class="payment-card-btn"
                               id="pay-easy"
                               onclick="selectPay('EasyPaisa','pay-easy')">
                            <input type="radio" name="payment" value="EasyPaisa">
                            <div class="pay-left-stripe"></div>
                            <div class="pay-body">
                                <div class="pay-icon-box">💳</div>
                                <div class="pay-text">
                                    <div class="pay-title">EasyPaisa</div>
                                    <div class="pay-subtitle">
                                        Pay instantly using your EasyPaisa mobile wallet.
                                        Trusted by millions in Pakistan.
                                    </div>
                                </div>
                            </div>
                            <div class="pay-right">
                                <span class="pay-tag pay-tag-instant">Instant</span>
                                <div class="pay-check-circle">
                                    <i class="bi bi-check-lg"></i>
                                </div>
                            </div>
                        </label>

                    </div>

                    <!-- Info Note -->
                    <div class="pay-notice">
                        <i class="bi bi-shield-lock-fill"
                           style="font-size:1.1rem;"></i>
                        <div>
                            After placing your order you will be taken to the
                            <strong>secure payment page</strong> to complete
                            your transaction. Your payment details are
                            protected with 256-bit encryption.
                        </div>
                    </div>

                </div>
            </div>

        </div>

        <!-- ════ RIGHT COLUMN: Order Summary ════ -->
        <div class="col-lg-5">
            <div class="summary-outer">

                <!-- Header -->
                <div class="summary-head">
                    <div class="summary-head-title">
                        <i class="bi bi-bag-check-fill me-2"></i>
                        Your Order
                    </div>
                    <div class="summary-head-sub">
                        <?php echo count($cart_rows); ?> product<?php echo count($cart_rows)!=1?'s':''; ?>
                        · <?php echo array_sum(array_column($cart_rows,'quantity')); ?> items
                    </div>
                </div>

                <!-- Items -->
                <div class="summary-items">
                    <?php foreach ($cart_rows as $item): ?>
                    <div class="summary-item">
                        <div class="summary-item-img">
                            <?php
                            $img = __DIR__ . '/uploads/' . ($item['image'] ?? '');
                            if (!empty($item['image']) && file_exists($img)):
                            ?>
                                <img src="<?php echo SITE_URL; ?>/uploads/<?php echo htmlspecialchars($item['image']); ?>"
                                     alt="<?php echo htmlspecialchars($item['name']); ?>">
                            <?php else: ?>
                                <div class="summary-item-no-img">
                                    <i class="bi bi-image"></i>
                                </div>
                            <?php endif; ?>
                            <span class="summary-item-qty">
                                <?php echo $item['quantity']; ?>
                            </span>
                        </div>
                        <div class="summary-item-info">
                            <div class="summary-item-name">
                                <?php echo htmlspecialchars($item['name']); ?>
                            </div>
                            <div class="summary-item-price">
                                Rs. <?php echo number_format($item['unit_price']); ?>
                                × <?php echo $item['quantity']; ?>
                            </div>
                        </div>
                        <div class="summary-item-total">
                            Rs. <?php echo number_format($item['line_total']); ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Calculation -->
                <div class="summary-calc">
                    <div class="calc-row">
                        <span>Subtotal</span>
                        <span>Rs. <?php echo number_format($subtotal); ?></span>
                    </div>
                    <div class="calc-row">
                        <span>
                            Shipping
                            <?php if ($shipping === 0): ?>
                                <span class="free-ship-tag">FREE</span>
                            <?php endif; ?>
                        </span>
                        <span>
                            <?php echo $shipping > 0
                                ? 'Rs. ' . number_format($shipping)
                                : '—'; ?>
                        </span>
                    </div>
                </div>

                <!-- Total -->
                <div class="summary-total">
                    <div class="summary-total-label">
                        <i class="bi bi-receipt me-1"></i>
                        Total Amount
                    </div>
                    <div class="summary-total-amount">
                        Rs. <?php echo number_format($grand_total); ?>
                    </div>
                </div>

                <!-- Selected Payment -->
                <div class="summary-pay-selected">
                    <div style="width:32px;height:32px;border-radius:8px;
                                background:#f1f5f9;display:flex;
                                align-items:center;justify-content:center;
                                font-size:1rem;flex-shrink:0;
                                border:1px solid #e2e8f0;">
                        <span id="payIconDisplay">💵</span>
                    </div>
                    <div>
                        <div class="summary-pay-label">Paying with</div>
                        <div class="summary-pay-value" id="payNameDisplay">
                            Cash on Delivery
                        </div>
                    </div>
                </div>

                <!-- PLACE ORDER BUTTON -->
                <button type="submit"
                        name="place_order"
                        class="place-order-btn"
                        id="placeOrderBtn"
                        onclick="return submitOrder()">
                    <div class="btn-main-part">
                        <i class="bi bi-bag-check-fill"
                           style="font-size:1.1rem;"></i>
                        <span>Place Order &amp; Proceed to Pay</span>
                    </div>
                    <div class="btn-amount-chip">
                        Rs. <?php echo number_format($grand_total); ?>
                    </div>
                </button>

                <!-- Trust Badges -->
                <div class="trust-row">
                    <div class="trust-item">
                        <i class="bi bi-shield-check"></i>
                        <span>Secure<br>Checkout</span>
                    </div>
                    <div class="trust-item">
                        <i class="bi bi-arrow-counterclockwise"></i>
                        <span>Easy<br>Returns</span>
                    </div>
                    <div class="trust-item">
                        <i class="bi bi-truck"></i>
                        <span>Fast<br>Delivery</span>
                    </div>
                    <div class="trust-item">
                        <i class="bi bi-headset"></i>
                        <span>24/7<br>Support</span>
                    </div>
                </div>

            </div>
        </div>

    </div>
    </form>

</div>
</div>

<script>
// Payment icons map
const payIcons = {
    'Cash on Delivery': '💵',
    'JazzCash':         '📱',
    'EasyPaisa':        '💳',
};

function selectPay(value, labelId) {
    // Remove active from all cards
    document.querySelectorAll('.payment-card-btn').forEach(el => {
        el.classList.remove('active-pay');
    });

    // Set radio
    const radio = document.querySelector(
        '.payment-card-btn#' + labelId + ' input[type="radio"]'
    );
    if (radio) radio.checked = true;

    // Activate selected card
    document.getElementById(labelId).classList.add('active-pay');

    // Update summary display
    document.getElementById('payNameDisplay').textContent = value;
    document.getElementById('payIconDisplay').textContent = payIcons[value] || '💳';
}

// Payment icons map
const payIcons = {
    'Cash on Delivery': '💵',
    'JazzCash':         '📱',
    'EasyPaisa':        '💳',
};

function selectPay(value, labelId) {
    document.querySelectorAll('.payment-card-btn').forEach(el => {
        el.classList.remove('active-pay');
    });
    const radio = document.querySelector(
        '.payment-card-btn#' + labelId + ' input[type="radio"]'
    );
    if (radio) radio.checked = true;
    document.getElementById(labelId).classList.add('active-pay');
    document.getElementById('payNameDisplay').textContent = value;
    document.getElementById('payIconDisplay').textContent = payIcons[value] || '💳';
}

function submitOrder() {
    // Validate required fields before showing spinner
    const name    = document.querySelector('input[name="name"]').value.trim();
    const phone   = document.querySelector('input[name="phone"]').value.trim();
    const address = document.querySelector('input[name="address"]').value.trim();
    const city    = document.querySelector('input[name="city"]').value.trim();

    if (!name || !phone || !address || !city) {
        alert('Please fill in all required fields before placing your order.');
        return false; // Stop — do NOT disable button
    }

    // All good — show loading state and submit
    const btn      = document.getElementById('placeOrderBtn');
    const mainPart = btn.querySelector('.btn-main-part');

    mainPart.innerHTML = `
        <span class="spinner-border spinner-border-sm"
              style="width:18px;height:18px;border-width:2px;"></span>
        <span>Processing Your Order…</span>
    `;
    btn.disabled = true;

    return true; // Submit the form

}
</script>

<?php include 'includes/footer.php'; ?>