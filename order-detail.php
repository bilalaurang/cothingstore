<?php
include 'includes/config.php';
$page_title = 'Order Detail';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$uid      = (int)$_SESSION['user_id'];
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($order_id <= 0) {
    header('Location: orders.php');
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

// Fetch order items
$items = mysqli_query($conn,"
    SELECT oi.*, p.name, p.image, c.name as cat_name
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE oi.order_id = $order_id
");

$subtotal = 0;
$item_rows = [];
while ($row = mysqli_fetch_assoc($items)) {
    $row['line_total'] = $row['price'] * $row['quantity'];
    $subtotal += $row['line_total'];
    $item_rows[] = $row;
}
$shipping = $order['total_amount'] - $subtotal;
?>
<?php include 'includes/header.php'; ?>

<div class="page-header">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-2">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item"><a href="orders.php">My Orders</a></li>
                <li class="breadcrumb-item active">
                    Order #<?php echo str_pad($order['id'],5,'0',STR_PAD_LEFT); ?>
                </li>
            </ol>
        </nav>
        <h1 class="page-header-title">
            Order #<?php echo str_pad($order['id'],5,'0',STR_PAD_LEFT); ?>
        </h1>
        <p class="page-header-sub">
            Placed on <?php echo date('d M Y, h:i A', strtotime($order['created_at'])); ?>
        </p>
    </div>
</div>

<div class="container py-5">
    <div class="row g-4">

        <!-- LEFT -->
        <div class="col-lg-8">

            <!-- Items -->
            <div class="checkout-card mb-4">
                <div class="checkout-card-header">
                    <i class="bi bi-bag text-accent me-2"></i> Items in this Order
                </div>
                <div class="checkout-card-body p-0">
                    <?php foreach ($item_rows as $item): ?>
                    <div class="cart-item" style="padding:16px 20px;">
                        <div class="cart-item-img">
                            <?php if ($item['image'] && file_exists('uploads/'.$item['image'])): ?>
                                <img src="uploads/<?php echo htmlspecialchars($item['image']); ?>"
                                     alt="<?php echo htmlspecialchars($item['name']); ?>">
                            <?php else: ?>
                                <div class="cart-img-placeholder">
                                    <i class="bi bi-image"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="cart-item-info">
                            <div class="cart-item-cat">
                                <?php echo htmlspecialchars($item['cat_name'] ?? ''); ?>
                            </div>
                            <div class="cart-item-name">
                                <?php echo htmlspecialchars($item['name']); ?>
                            </div>
                            <div class="cart-item-unit-price">
                                Rs. <?php echo number_format($item['price']); ?> × <?php echo $item['quantity']; ?>
                            </div>
                        </div>
                        <div class="cart-item-total">
                            Rs. <?php echo number_format($item['line_total']); ?>
                        </div>
                    </div>
                    <?php endforeach; ?>

                    <!-- Totals -->
                    <div style="padding:16px 20px;border-top:1px solid var(--border);">
                        <div class="summary-line">
                            <span>Subtotal</span>
                            <span>Rs. <?php echo number_format($subtotal); ?></span>
                        </div>
                        <div class="summary-line">
                            <span>Shipping <?php echo $shipping==0?'<span class="free-badge">FREE</span>':''; ?></span>
                            <span><?php echo $shipping>0?'Rs. '.number_format($shipping):'—'; ?></span>
                        </div>
                        <div class="summary-total mt-2">
                            <span>Total</span>
                            <span>Rs. <?php echo number_format($order['total_amount']); ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Order Progress -->
            <?php if ($order['status'] !== 'cancelled'): ?>
            <div class="checkout-card mb-4">
                <div class="checkout-card-header">
                    <i class="bi bi-truck text-accent me-2"></i> Order Progress
                </div>
                <div class="checkout-card-body">
                    <?php
                    $steps    = ['pending','processing','shipped','delivered'];
                    $cur_step = array_search($order['status'], $steps);
                    if ($cur_step === false) $cur_step = -1;
                    ?>
                    <div class="order-progress" style="padding:10px 0;">
                        <?php foreach ($steps as $i => $step): ?>
                        <div class="progress-step <?php echo $i <= $cur_step?'done':''; ?>
                                                  <?php echo $i === $cur_step?'current':''; ?>">
                            <div class="progress-dot"></div>
                            <div class="progress-label"><?php echo ucfirst($step); ?></div>
                        </div>
                        <?php if ($i < count($steps)-1): ?>
                        <div class="progress-line <?php echo $i < $cur_step?'done':''; ?>"></div>
                        <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

        </div>

        <!-- RIGHT -->
        <div class="col-lg-4">

            <!-- Status -->
            <div class="checkout-card mb-4">
                <div class="checkout-card-header">
                    <i class="bi bi-info-circle text-accent me-2"></i> Order Status
                </div>
                <div class="checkout-card-body text-center">
                    <span class="status-badge status-<?php echo $order['status']; ?>"
                          style="font-size:0.95rem;padding:10px 24px;">
                        <?php echo ucfirst($order['status']); ?>
                    </span>
                    <p class="mt-3 mb-0 text-muted" style="font-size:0.85rem;">
                        Last updated: <?php echo date('d M Y', strtotime($order['created_at'])); ?>
                    </p>
                </div>
            </div>

            <!-- Shipping Info -->
            <div class="checkout-card mb-4">
                <div class="checkout-card-header">
                    <i class="bi bi-geo-alt text-accent me-2"></i> Shipping Info
                </div>
                <div class="checkout-card-body">
                    <div class="confirm-detail-label">Recipient</div>
                    <div class="confirm-detail-value mb-2">
                        <?php echo htmlspecialchars($order['shipping_name']); ?>
                    </div>
                    <div class="confirm-detail-label">Phone</div>
                    <div class="confirm-detail-value mb-2">
                        <?php echo htmlspecialchars($order['shipping_phone']); ?>
                    </div>
                    <div class="confirm-detail-label">Address</div>
                    <div class="confirm-detail-value">
                        <?php echo htmlspecialchars($order['shipping_address']); ?>
                    </div>
                </div>
            </div>

            <!-- Payment Info -->
            <div class="checkout-card mb-4">
                <div class="checkout-card-header">
                    <i class="bi bi-credit-card text-accent me-2"></i> Payment
                </div>
                <div class="checkout-card-body">
                    <div class="confirm-detail-label">Method</div>
                    <div class="confirm-detail-value">
                        <?php echo htmlspecialchars($order['payment_method']); ?>
                    </div>
                </div>
            </div>

            <a href="orders.php" class="btn-detail-outline d-block text-center">
                <i class="bi bi-arrow-left me-2"></i> Back to My Orders
            </a>

        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>