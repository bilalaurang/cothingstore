<?php
include 'includes/config.php';
$page_title = 'Order Confirmed';

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$uid      = (int)$_SESSION['user_id'];
$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

if ($order_id <= 0) {
    header('Location: index.php');
    exit;
}

$order = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT * FROM orders
    WHERE id = $order_id AND user_id = $uid
    LIMIT 1
"));

// Get payment success data if exists
$payment_info = $_SESSION['payment_success'] ?? null;
unset($_SESSION['payment_success']);

if (!$order) {
    header('Location: index.php');
    exit;
}

// Fetch order items
$items = mysqli_query($conn,"
    SELECT oi.*, p.name, p.image, c.name as cat_name
    FROM order_items oi
    JOIN products p  ON oi.product_id  = p.id
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE oi.order_id = $order_id
");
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
                <span class="step-label">Confirmation</span>
            </div>
        </div>
    </div>
</div>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">

            <!-- SUCCESS BANNER -->
<div class="confirm-success-card text-center mb-4">
    <div class="confirm-check-icon">
        <i class="bi bi-check-circle-fill"></i>
    </div>
    <h2 class="confirm-title">Order Placed Successfully!</h2>
    <p class="confirm-subtitle">
        Thank you, <strong><?php echo htmlspecialchars($order['shipping_name']); ?></strong>!
        Your order has been received and is being processed.
    </p>
    <div class="confirm-order-id">
        Order ID: <strong>#<?php echo str_pad($order['id'], 5, '0', STR_PAD_LEFT); ?></strong>
    </div>

    <?php if ($order['payment_status'] === 'paid'): ?>
        <div class="payment-confirmed-badge mt-3">
            <i class="bi bi-patch-check-fill me-2"></i>
            Payment Confirmed
            <?php if ($order['transaction_id']): ?>
                · TXN: <?php echo htmlspecialchars($order['transaction_id']); ?>
            <?php endif; ?>
        </div>
    <?php elseif ($order['payment_method'] === 'Cash on Delivery'): ?>
        <div class="payment-cod-badge mt-3">
            <i class="bi bi-cash-coin me-2"></i>
            Pay on Delivery
        </div>
    <?php endif; ?>
</div>

            <!-- ORDER DETAILS CARD -->
            <div class="checkout-card mb-4">
                <div class="checkout-card-header">
                    <i class="bi bi-receipt text-accent me-2"></i>
                    Order Details
                </div>
                <div class="checkout-card-body">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="confirm-detail-label">Order Number</div>
                            <div class="confirm-detail-value">
                                #<?php echo str_pad($order['id'], 5, '0', STR_PAD_LEFT); ?>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="confirm-detail-label">Order Date</div>
                            <div class="confirm-detail-value">
                                <?php echo date('d M Y, h:i A', strtotime($order['created_at'])); ?>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="confirm-detail-label">Payment Method</div>
                            <div class="confirm-detail-value">
                                <?php echo htmlspecialchars($order['payment_method']); ?>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="confirm-detail-label">Order Status</div>
                            <div class="confirm-detail-value">
                                <span class="status-badge status-pending">
                                    <i class="bi bi-clock me-1"></i>
                                    <?php echo ucfirst($order['status']); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SHIPPING INFO CARD -->
            <div class="checkout-card mb-4">
                <div class="checkout-card-header">
                    <i class="bi bi-truck text-accent me-2"></i>
                    Shipping Address
                </div>
                <div class="checkout-card-body">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="confirm-detail-label">Recipient</div>
                            <div class="confirm-detail-value">
                                <?php echo htmlspecialchars($order['shipping_name']); ?>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="confirm-detail-label">Phone</div>
                            <div class="confirm-detail-value">
                                <?php echo htmlspecialchars($order['shipping_phone']); ?>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="confirm-detail-label">Address</div>
                            <div class="confirm-detail-value">
                                <?php echo htmlspecialchars($order['shipping_address']); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ORDERED ITEMS -->
            <div class="checkout-card mb-4">
                <div class="checkout-card-header">
                    <i class="bi bi-bag text-accent me-2"></i>
                    Items Ordered
                </div>
                <div class="checkout-card-body p-0">
                    <div class="checkout-items-list" style="padding:0;">
                        <?php
                        $order_subtotal = 0;
                        while ($item = mysqli_fetch_assoc($items)):
                            $line = $item['price'] * $item['quantity'];
                            $order_subtotal += $line;
                        ?>
                        <div class="checkout-item" style="padding:16px 20px;">
                            <div class="checkout-item-img">
                                <?php if ($item['image'] && file_exists('uploads/'.$item['image'])): ?>
                                    <img src="uploads/<?php echo htmlspecialchars($item['image']); ?>"
                                         alt="<?php echo htmlspecialchars($item['name']); ?>">
                                <?php else: ?>
                                    <div class="cart-img-placeholder">
                                        <i class="bi bi-image"></i>
                                    </div>
                                <?php endif; ?>
                                <span class="item-qty-badge"><?php echo $item['quantity']; ?></span>
                            </div>
                            <div class="checkout-item-details">
                                <div class="checkout-item-name">
                                    <?php echo htmlspecialchars($item['name']); ?>
                                </div>
                                <div class="checkout-item-price">
                                    Rs. <?php echo number_format($item['price']); ?> × <?php echo $item['quantity']; ?>
                                </div>
                            </div>
                            <div class="checkout-item-total">
                                Rs. <?php echo number_format($line); ?>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>

                    <!-- Totals -->
                    <div style="padding:16px 20px; border-top:1px solid var(--border);">
                        <div class="summary-line">
                            <span>Subtotal</span>
                            <span>Rs. <?php echo number_format($order_subtotal); ?></span>
                        </div>
                        <div class="summary-line">
                            <?php $s = $order['total_amount'] - $order_subtotal; ?>
                            <span>Shipping <?php echo $s==0?'<span class="free-badge">FREE</span>':''; ?></span>
                            <span><?php echo $s>0?'Rs. '.number_format($s):'—'; ?></span>
                        </div>
                        <div class="summary-total mt-2">
                            <span>Total Paid</span>
                            <span>Rs. <?php echo number_format($order['total_amount']); ?></span>
                        </div>
                    </div>

                </div>
            </div>

            <!-- WHAT'S NEXT -->
            <div class="whats-next-card mb-4">
                <h6><i class="bi bi-info-circle text-accent me-2"></i> What Happens Next?</h6>
                <div class="next-steps">
                    <div class="next-step">
                        <div class="next-step-num">1</div>
                        <div>
                            <strong>Order Confirmed</strong>
                            <p>We've received your order and are preparing it.</p>
                        </div>
                    </div>
                    <div class="next-step">
                        <div class="next-step-num">2</div>
                        <div>
                            <strong>Processing</strong>
                            <p>Your items are being packed carefully.</p>
                        </div>
                    </div>
                    <div class="next-step">
                        <div class="next-step-num">3</div>
                        <div>
                            <strong>Shipped</strong>
                            <p>Your order is on its way to your address.</p>
                        </div>
                    </div>
                    <div class="next-step">
                        <div class="next-step-num">4</div>
                        <div>
                            <strong>Delivered</strong>
                            <p>Enjoy your new StyleHub purchase!</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ACTION BUTTONS -->
            <div class="d-flex gap-3 flex-wrap justify-content-center">
                <a href="orders.php" class="btn-detail-cart">
                    <i class="bi bi-box me-2"></i> View My Orders
                </a>
                <a href="products.php" class="btn-detail-outline">
                    <i class="bi bi-grid me-2"></i> Continue Shopping
                </a>
            </div>

        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>