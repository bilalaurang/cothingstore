<?php
include 'includes/config.php';
$page_title = 'My Orders';

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$uid = (int)$_SESSION['user_id'];

// Filter by status
$filter = isset($_GET['status']) ? trim($_GET['status']) : '';

$where = "WHERE o.user_id = $uid";
if ($filter !== '') {
    $f = mysqli_real_escape_string($conn, $filter);
    $where .= " AND o.status = '$f'";
}

// Fetch orders newest first
$orders = mysqli_query($conn,"
    SELECT o.*,
           COUNT(oi.id)       AS item_count,
           SUM(oi.quantity)   AS total_qty
    FROM orders o
    LEFT JOIN order_items oi ON o.id = oi.order_id
    $where
    GROUP BY o.id
    ORDER BY o.created_at DESC
");

// Count by status for tab badges
$counts = [];
$count_res = mysqli_query($conn,
    "SELECT status, COUNT(*) as cnt FROM orders WHERE user_id=$uid GROUP BY status"
);
while ($r = mysqli_fetch_assoc($count_res)) {
    $counts[$r['status']] = $r['cnt'];
}
$total_count = array_sum($counts);
?>
<?php include 'includes/header.php'; ?>

<!-- PAGE HEADER -->
<div class="page-header">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-2">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item active">My Orders</li>
            </ol>
        </nav>
        <h1 class="page-header-title">
            <i class="bi bi-box me-2"></i> My Orders
        </h1>
        <p class="page-header-sub">
            <?php echo $total_count; ?> order<?php echo $total_count != 1 ? 's' : ''; ?> placed
        </p>
    </div>
</div>

<div class="container py-5">
    <div class="row g-4 align-items-start">

        <!-- ── LEFT: Sidebar ── -->
        <div class="col-lg-3">
            <div class="profile-quick-links">
                <a href="profile.php" class="profile-quick-link">
                    <i class="bi bi-person"></i> My Profile
                </a>
                <a href="orders.php" class="profile-quick-link active">
                    <i class="bi bi-box"></i> My Orders
                </a>
                <a href="cart.php" class="profile-quick-link">
                    <i class="bi bi-bag"></i> My Cart
                </a>
                <a href="logout.php" class="profile-quick-link text-danger">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>

            <!-- Status Filter -->
            <div class="filter-block mt-3">
                <h6 class="filter-heading">Filter by Status</h6>
                <ul class="filter-cat-list">
                    <li>
                        <a href="orders.php"
                           class="filter-cat-link <?php echo $filter===''?'active':''; ?>">
                            <span>All Orders</span>
                            <span class="cat-count"><?php echo $total_count; ?></span>
                        </a>
                    </li>
                    <?php
                    $statuses = [
                        'pending'    => ['🕐', 'Pending'],
                        'processing' => ['⚙️', 'Processing'],
                        'shipped'    => ['🚚', 'Shipped'],
                        'delivered'  => ['✅', 'Delivered'],
                        'cancelled'  => ['❌', 'Cancelled'],
                    ];
                    foreach ($statuses as $slug => [$icon, $label]):
                        $cnt = $counts[$slug] ?? 0;
                        if ($cnt === 0) continue;
                    ?>
                    <li>
                        <a href="orders.php?status=<?php echo $slug; ?>"
                           class="filter-cat-link <?php echo $filter===$slug?'active':''; ?>">
                            <span><?php echo $icon; ?> <?php echo $label; ?></span>
                            <span class="cat-count"><?php echo $cnt; ?></span>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>

        </div>

        <!-- ── RIGHT: Orders List ── -->
        <div class="col-lg-9">

            <?php if (mysqli_num_rows($orders) === 0): ?>

            <!-- Empty State -->
            <div class="empty-state">
                <i class="bi bi-box empty-icon"></i>
                <h4>No Orders Found</h4>
                <p>
                    <?php if ($filter): ?>
                        No <?php echo $filter; ?> orders yet.
                        <a href="orders.php">View all orders</a>
                    <?php else: ?>
                        You haven't placed any orders yet.
                    <?php endif; ?>
                </p>
                <a href="products.php" class="btn btn-dark mt-3">
                    Start Shopping
                </a>
            </div>

            <?php else: ?>

            <!-- Orders List -->
            <?php while ($order = mysqli_fetch_assoc($orders)): ?>

            <div class="order-card mb-4">

                <!-- Order Card Header -->
                <div class="order-card-header">
                    <div class="order-card-id">
                        <i class="bi bi-receipt me-2"></i>
                        Order #<?php echo str_pad($order['id'], 5, '0', STR_PAD_LEFT); ?>
                    </div>
                    <div class="d-flex align-items-center gap-3 flex-wrap">
                        <span class="order-date">
                            <i class="bi bi-calendar3 me-1"></i>
                            <?php echo date('d M Y', strtotime($order['created_at'])); ?>
                        </span>
                        <span class="status-badge status-<?php echo $order['status']; ?>">
                            <?php
                            $icons = [
                                'pending'    => 'bi-clock',
                                'processing' => 'bi-gear',
                                'shipped'    => 'bi-truck',
                                'delivered'  => 'bi-check-circle',
                                'cancelled'  => 'bi-x-circle',
                            ];
                            $icon = $icons[$order['status']] ?? 'bi-circle';
                            ?>
                            <i class="bi <?php echo $icon; ?> me-1"></i>
                            <?php echo ucfirst($order['status']); ?>
                        </span>
                    </div>
                </div>

                <!-- Order Card Body -->
                <div class="order-card-body">
                    <div class="row g-3 align-items-center">

                        <!-- Order Items Preview -->
                        <div class="col-md-6">
                            <div class="order-items-preview">
                                <?php
                                $preview_items = mysqli_query($conn,"
                                    SELECT oi.quantity, p.name, p.image
                                    FROM order_items oi
                                    JOIN products p ON oi.product_id = p.id
                                    WHERE oi.order_id = {$order['id']}
                                    LIMIT 3
                                ");
                                while ($pi = mysqli_fetch_assoc($preview_items)):
                                ?>
                                <div class="order-preview-item">
                                    <div class="order-preview-img">
                                        <?php if ($pi['image'] && file_exists('uploads/'.$pi['image'])): ?>
                                            <img src="uploads/<?php echo htmlspecialchars($pi['image']); ?>"
                                                 alt="<?php echo htmlspecialchars($pi['name']); ?>">
                                        <?php else: ?>
                                            <div class="cart-img-placeholder" style="font-size:1.2rem;">
                                                <i class="bi bi-image"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php endwhile; ?>

                                <?php if ($order['item_count'] > 3): ?>
                                    <div class="order-more-items">
                                        +<?php echo $order['item_count'] - 3; ?> more
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="order-summary-text mt-2">
                                <?php echo $order['total_qty']; ?> item<?php echo $order['total_qty']!=1?'s':''; ?>
                                · <?php echo $order['item_count']; ?> product<?php echo $order['item_count']!=1?'s':''; ?>
                            </div>
                        </div>

                        <!-- Order Info -->
                        <div class="col-md-3">
                            <div class="order-info-block">
                                <div class="order-info-label">Payment</div>
                                <div class="order-info-value">
                                    <?php echo htmlspecialchars($order['payment_method']); ?>
                                </div>
                            </div>
                            <div class="order-info-block mt-2">
                                <div class="order-info-label">Ship to</div>
                                <div class="order-info-value">
                                    <?php
                                    $addr_parts = explode(',', $order['shipping_address']);
                                    echo htmlspecialchars(end($addr_parts));
                                    ?>
                                </div>
                            </div>
                        </div>

                        <!-- Total + Actions -->
                        <div class="col-md-3 text-md-end">
                            <div class="order-total-amount">
                                Rs. <?php echo number_format($order['total_amount']); ?>
                            </div>
                            <a href="order-detail.php?id=<?php echo $order['id']; ?>"
                               class="btn-view-order mt-2">
                                View Details
                                <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>

                    </div>
                </div>

                <!-- Progress Bar for active orders -->
                <?php if (in_array($order['status'], ['pending','processing','shipped'])): ?>
                <div class="order-progress">
                    <?php
                    $steps    = ['pending','processing','shipped','delivered'];
                    $cur_step = array_search($order['status'], $steps);
                    ?>
                    <?php foreach ($steps as $i => $step): ?>
                    <div class="progress-step <?php echo $i <= $cur_step ? 'done' : ''; ?>
                                              <?php echo $i === $cur_step ? 'current' : ''; ?>">
                        <div class="progress-dot"></div>
                        <div class="progress-label"><?php echo ucfirst($step); ?></div>
                    </div>
                    <?php if ($i < count($steps)-1): ?>
                    <div class="progress-line <?php echo $i < $cur_step ? 'done' : ''; ?>"></div>
                    <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

            </div>

            <?php endwhile; ?>

            <?php endif; ?>

        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>