<?php
$page_title = 'Manage Orders';
include 'includes/admin-header.php';

$msg = '';
$err = '';

// ── Define upload path ───────────────────────────────────
$upload_dir      = dirname(__DIR__) . '/uploads/';
$upload_url_base = SITE_URL . '/uploads/';

// ── UPDATE ORDER STATUS ──────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $order_id  = (int)$_POST['order_id'];
    $newstatus = mysqli_real_escape_string($conn, $_POST['status']);
    $allowed   = ['pending','processing','shipped','delivered','cancelled'];

    if (in_array($newstatus, $allowed)) {
        mysqli_query($conn,
            "UPDATE orders SET status='$newstatus' WHERE id=$order_id"
        );
        $msg = "Order #" . str_pad($order_id,5,'0',STR_PAD_LEFT) .
               " updated to " . ucfirst($newstatus) . ".";
    }
}

// ── VIEW SINGLE ORDER ────────────────────────────────────
$view_order = null;
$view_items = null;
if (isset($_GET['view'])) {
    $view_id    = (int)$_GET['view'];
    $view_order = mysqli_fetch_assoc(mysqli_query($conn,"
        SELECT o.*, u.full_name, u.email, u.phone as user_phone
        FROM orders o
        LEFT JOIN users u ON o.user_id = u.id
        WHERE o.id = $view_id
        LIMIT 1
    "));
    if ($view_order) {
        $view_items = mysqli_query($conn,"
            SELECT oi.*, p.name, p.image
            FROM order_items oi
            JOIN products p ON oi.product_id = p.id
            WHERE oi.order_id = $view_id
        ");
    }
}

// ── FILTERS ──────────────────────────────────────────────
$filter_status = isset($_GET['status']) ? trim($_GET['status']) : '';
$search        = isset($_GET['search']) ? trim($_GET['search']) : '';

$where = "WHERE 1=1";
if ($filter_status !== '') {
    $fs     = mysqli_real_escape_string($conn, $filter_status);
    $where .= " AND o.status = '$fs'";
}
if ($search !== '') {
    $s      = mysqli_real_escape_string($conn, $search);
    $where .= " AND (o.id LIKE '%$s%'
                  OR o.shipping_name LIKE '%$s%'
                  OR u.email LIKE '%$s%')";
}

// ── Fetch orders ─────────────────────────────────────────
$orders = mysqli_query($conn,"
    SELECT o.*, u.full_name, u.email,
           COUNT(oi.id) as item_count
    FROM orders o
    LEFT JOIN users u        ON o.user_id  = u.id
    LEFT JOIN order_items oi ON o.id       = oi.order_id
    $where
    GROUP BY o.id
    ORDER BY o.created_at DESC
");

// ── Status counts for tabs ────────────────────────────────
$status_counts = [];
$sc = mysqli_query($conn,
    "SELECT status, COUNT(*) cnt FROM orders GROUP BY status"
);
while ($r = mysqli_fetch_assoc($sc)) {
    $status_counts[$r['status']] = $r['cnt'];
}
$total_all = array_sum($status_counts);

// ── Check if payment_status column exists ────────────────
$has_payment_col = false;
$col_check = mysqli_query($conn,
    "SHOW COLUMNS FROM orders LIKE 'payment_status'"
);
if ($col_check && mysqli_num_rows($col_check) > 0) {
    $has_payment_col = true;
}
?>

<!-- Page Header -->
<div class="admin-page-header">
    <div>
        <h1 class="admin-page-title">Orders</h1>
        <p class="admin-page-subtitle">
            <?php echo $total_all; ?> total order<?php echo $total_all != 1 ? 's' : ''; ?>
        </p>
    </div>
    <!-- Quick Stats -->
    <div class="d-flex gap-2 flex-wrap">
        <?php
        $pending_cnt   = $status_counts['pending']    ?? 0;
        $delivered_cnt = $status_counts['delivered']  ?? 0;
        ?>
        <?php if ($pending_cnt > 0): ?>
        <div style="background:#fef3c7;color:#d97706;padding:8px 16px;
                    border-radius:8px;font-size:0.82rem;font-weight:700;
                    border:1px solid #fde68a;">
            <i class="bi bi-clock me-1"></i>
            <?php echo $pending_cnt; ?> Pending
        </div>
        <?php endif; ?>
        <div style="background:#dcfce7;color:#16a34a;padding:8px 16px;
                    border-radius:8px;font-size:0.82rem;font-weight:700;
                    border:1px solid #bbf7d0;">
            <i class="bi bi-check-circle me-1"></i>
            <?php echo $delivered_cnt; ?> Delivered
        </div>
    </div>
</div>

<!-- Alerts -->
<?php if ($msg): ?>
    <div class="admin-alert success mb-4">
        <i class="bi bi-check-circle-fill"></i>
        <?php echo htmlspecialchars($msg); ?>
    </div>
<?php endif; ?>
<?php if ($err): ?>
    <div class="admin-alert danger mb-4">
        <i class="bi bi-exclamation-circle-fill"></i>
        <?php echo htmlspecialchars($err); ?>
    </div>
<?php endif; ?>

<!-- Status Filter Tabs -->
<div class="order-filter-tabs mb-4">
    <a href="orders.php"
       class="filter-tab <?php echo $filter_status === '' ? 'active' : ''; ?>">
        All
        <span class="tab-count"><?php echo $total_all; ?></span>
    </a>
    <?php
    $tab_list = [
        'pending'    => '🕐',
        'processing' => '⚙️',
        'shipped'    => '🚚',
        'delivered'  => '✅',
        'cancelled'  => '❌',
    ];
    foreach ($tab_list as $ts => $icon):
        $cnt = $status_counts[$ts] ?? 0;
    ?>
    <a href="orders.php?status=<?php echo $ts; ?>"
       class="filter-tab <?php echo $filter_status === $ts ? 'active' : ''; ?>">
        <?php echo $icon; ?> <?php echo ucfirst($ts); ?>
        <?php if ($cnt > 0): ?>
            <span class="tab-count"><?php echo $cnt; ?></span>
        <?php endif; ?>
    </a>
    <?php endforeach; ?>
</div>

<div class="row g-4">

    <!-- ══════════════ ORDER DETAIL PANEL ══════════════ -->
    <?php if ($view_order): ?>
    <div class="col-lg-4">
        <div class="admin-card">
            <div class="admin-card-header">
                <span class="admin-card-title">
                    <i class="bi bi-receipt text-accent me-2"></i>
                    Order #<?php echo str_pad($view_order['id'],5,'0',STR_PAD_LEFT); ?>
                </span>
                <a href="orders.php<?php echo $filter_status ? '?status='.$filter_status : ''; ?>"
                   class="btn-admin-outline"
                   style="padding:4px 10px;font-size:0.75rem;">
                    <i class="bi bi-x-lg"></i> Close
                </a>
            </div>
            <div class="admin-card-body">

                <!-- Status Badge -->
                <div class="text-center mb-4">
                    <span class="status-badge status-<?php echo $view_order['status']; ?>"
                          style="font-size:0.9rem;padding:8px 20px;">
                        <?php
                        $s_icons = [
                            'pending'    => 'bi-clock',
                            'processing' => 'bi-gear',
                            'shipped'    => 'bi-truck',
                            'delivered'  => 'bi-check-circle',
                            'cancelled'  => 'bi-x-circle',
                        ];
                        $s_icon = $s_icons[$view_order['status']] ?? 'bi-circle';
                        ?>
                        <i class="bi <?php echo $s_icon; ?> me-1"></i>
                        <?php echo ucfirst($view_order['status']); ?>
                    </span>

                    <?php if ($has_payment_col): ?>
                    <div class="mt-2">
                        <?php if ($view_order['payment_status'] === 'paid'): ?>
                            <span class="status-badge status-delivered"
                                  style="font-size:0.78rem;">
                                <i class="bi bi-patch-check-fill me-1"></i>
                                Payment Confirmed
                            </span>
                        <?php elseif ($view_order['payment_status'] === 'failed'): ?>
                            <span class="status-badge status-cancelled"
                                  style="font-size:0.78rem;">
                                <i class="bi bi-x-circle me-1"></i>
                                Payment Failed
                            </span>
                        <?php else: ?>
                            <span class="status-badge status-pending"
                                  style="font-size:0.78rem;">
                                <i class="bi bi-hourglass me-1"></i>
                                Payment Pending
                            </span>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Update Status Form -->
                <form method="POST" class="mb-4"
                      style="background:#f8fafc;border-radius:10px;padding:14px;
                             border:1px solid var(--border);">
                    <input type="hidden" name="order_id"
                           value="<?php echo $view_order['id']; ?>">
                    <label class="admin-form-label mb-2">
                        <i class="bi bi-pencil-square me-1 text-accent"></i>
                        Update Order Status
                    </label>
                    <div class="d-flex gap-2">
                        <select name="status" class="admin-form-control">
                            <?php
                            $all_statuses = [
                                'pending','processing',
                                'shipped','delivered','cancelled'
                            ];
                            foreach ($all_statuses as $st):
                            ?>
                            <option value="<?php echo $st; ?>"
                                <?php echo $view_order['status'] === $st
                                    ? 'selected' : ''; ?>>
                                <?php echo ucfirst($st); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" name="update_status"
                                class="btn-admin-primary"
                                style="white-space:nowrap;padding:8px 16px;">
                            <i class="bi bi-check2 me-1"></i> Save
                        </button>
                    </div>
                </form>

                <!-- Order Info Grid -->
                <div style="display:grid;grid-template-columns:1fr 1fr;
                            gap:10px;margin-bottom:16px;">
                    <div style="background:#f8fafc;border-radius:8px;
                                padding:10px 12px;border:1px solid var(--border);">
                        <div style="font-size:0.7rem;text-transform:uppercase;
                                    letter-spacing:0.6px;color:var(--text-muted);
                                    font-weight:700;margin-bottom:3px;">
                            Order Date
                        </div>
                        <div style="font-size:0.85rem;font-weight:600;">
                            <?php echo date('d M Y',
                                strtotime($view_order['created_at'])); ?>
                        </div>
                        <div style="font-size:0.75rem;color:var(--text-muted);">
                            <?php echo date('h:i A',
                                strtotime($view_order['created_at'])); ?>
                        </div>
                    </div>
                    <div style="background:#f8fafc;border-radius:8px;
                                padding:10px 12px;border:1px solid var(--border);">
                        <div style="font-size:0.7rem;text-transform:uppercase;
                                    letter-spacing:0.6px;color:var(--text-muted);
                                    font-weight:700;margin-bottom:3px;">
                            Payment
                        </div>
                        <div style="font-size:0.85rem;font-weight:600;">
                            <?php echo htmlspecialchars(
                                $view_order['payment_method']
                            ); ?>
                        </div>
                        <?php if ($has_payment_col &&
                            !empty($view_order['transaction_id'])): ?>
                        <div style="font-size:0.7rem;color:var(--text-muted);
                                    word-break:break-all;">
                            <?php echo htmlspecialchars(
                                $view_order['transaction_id']
                            ); ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Customer Info -->
                <div class="mb-3"
                     style="background:#f8fafc;border-radius:8px;
                            padding:12px;border:1px solid var(--border);">
                    <div style="font-size:0.72rem;text-transform:uppercase;
                                letter-spacing:0.6px;color:var(--text-muted);
                                font-weight:700;margin-bottom:8px;">
                        <i class="bi bi-person me-1 text-accent"></i>
                        Customer
                    </div>
                    <div style="font-weight:600;font-size:0.9rem;">
                        <?php echo htmlspecialchars(
                            $view_order['full_name'] ?? 'Guest'
                        ); ?>
                    </div>
                    <div style="font-size:0.8rem;color:var(--text-muted);">
                        <?php echo htmlspecialchars($view_order['email'] ?? ''); ?>
                    </div>
                </div>

                <!-- Shipping Info -->
                <div class="mb-3"
                     style="background:#f8fafc;border-radius:8px;
                            padding:12px;border:1px solid var(--border);">
                    <div style="font-size:0.72rem;text-transform:uppercase;
                                letter-spacing:0.6px;color:var(--text-muted);
                                font-weight:700;margin-bottom:8px;">
                        <i class="bi bi-geo-alt me-1 text-accent"></i>
                        Shipping Address
                    </div>
                    <div style="font-size:0.88rem;line-height:1.6;">
                        <strong>
                            <?php echo htmlspecialchars(
                                $view_order['shipping_name']
                            ); ?>
                        </strong><br>
                        <i class="bi bi-telephone me-1"
                           style="color:var(--text-muted);font-size:0.8rem;"></i>
                        <?php echo htmlspecialchars(
                            $view_order['shipping_phone']
                        ); ?><br>
                        <i class="bi bi-house me-1"
                           style="color:var(--text-muted);font-size:0.8rem;"></i>
                        <?php echo htmlspecialchars(
                            $view_order['shipping_address']
                        ); ?>
                    </div>
                </div>

                <!-- Items Ordered -->
                <div style="font-size:0.72rem;text-transform:uppercase;
                            letter-spacing:0.6px;color:var(--text-muted);
                            font-weight:700;margin-bottom:8px;">
                    <i class="bi bi-bag me-1 text-accent"></i>
                    Items Ordered
                </div>

                <?php
                $order_sub = 0;
                while ($item = mysqli_fetch_assoc($view_items)):
                    $line       = $item['price'] * $item['quantity'];
                    $order_sub += $line;
                ?>
                <div class="d-flex align-items-center gap-2 mb-2"
                     style="padding:8px 10px;background:#f8fafc;
                            border-radius:8px;
                            border:1px solid var(--border);">

                    <!-- Product Image -->
                    <div style="width:40px;height:40px;border-radius:6px;
                                overflow:hidden;background:#e2e8f0;
                                flex-shrink:0;">
                        <?php
                        $img_path = $upload_dir . ($item['image'] ?? '');
                        if (!empty($item['image']) && file_exists($img_path)):
                        ?>
                            <img src="<?php echo $upload_url_base . htmlspecialchars($item['image']); ?>"
                                 style="width:100%;height:100%;object-fit:cover;">
                        <?php else: ?>
                            <div style="width:100%;height:100%;
                                        display:flex;align-items:center;
                                        justify-content:center;
                                        color:#94a3b8;font-size:0.9rem;">
                                <i class="bi bi-image"></i>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Product Name & Price -->
                    <div style="flex:1;min-width:0;">
                        <div style="font-size:0.82rem;font-weight:600;
                                    white-space:nowrap;overflow:hidden;
                                    text-overflow:ellipsis;">
                            <?php echo htmlspecialchars($item['name']); ?>
                        </div>
                        <div style="font-size:0.75rem;color:var(--text-muted);">
                            Rs. <?php echo number_format($item['price']); ?>
                            × <?php echo $item['quantity']; ?>
                        </div>
                    </div>

                    <!-- Line Total -->
                    <div style="font-size:0.85rem;font-weight:700;
                                flex-shrink:0;color:var(--text-dark);">
                        Rs. <?php echo number_format($line); ?>
                    </div>

                </div>
                <?php endwhile; ?>

                <!-- Order Total -->
                <div style="background:var(--primary);border-radius:10px;
                            padding:14px 16px;margin-top:12px;">
                    <div class="d-flex justify-content-between align-items-center">
                        <span style="color:rgba(255,255,255,0.7);
                                     font-size:0.85rem;font-weight:600;">
                            Order Total
                        </span>
                        <span style="font-family:var(--font-display);
                                     font-size:1.2rem;font-weight:800;
                                     color:#fff;">
                            Rs. <?php echo number_format(
                                $view_order['total_amount']
                            ); ?>
                        </span>
                    </div>
                </div>

            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- ══════════════ ORDERS TABLE ══════════════ -->
    <div class="col-lg-<?php echo $view_order ? '8' : '12'; ?>">
        <div class="admin-card">
            <div class="admin-card-header">
                <span class="admin-card-title">
                    <i class="bi bi-bag-check text-accent me-2"></i>
                    Orders
                    <span style="font-weight:400;font-size:0.82rem;
                                 color:var(--text-muted);">
                        (<?php echo mysqli_num_rows($orders); ?>)
                    </span>
                </span>

                <!-- Search Form -->
                <form method="GET" class="admin-search-bar">
                    <?php if ($filter_status): ?>
                        <input type="hidden" name="status"
                               value="<?php echo htmlspecialchars($filter_status); ?>">
                    <?php endif; ?>
                    <input type="text" name="search"
                           class="admin-search-input"
                           placeholder="Search ID, name, email…"
                           value="<?php echo htmlspecialchars($search); ?>">
                    <button class="btn-admin-secondary"
                            type="submit"
                            style="padding:8px 14px;">
                        <i class="bi bi-search me-1"></i> Search
                    </button>
                    <?php if ($search): ?>
                        <a href="orders.php<?php echo $filter_status
                            ? '?status='.$filter_status : ''; ?>"
                           class="btn-admin-outline"
                           style="padding:8px 12px;">
                            Clear
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <div style="overflow-x:auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Items</th>
                            <th>Total</th>
                            <th>Payment</th>
                            <?php if ($has_payment_col): ?>
                            <th>Pay Status</th>
                            <?php endif; ?>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>

                    <?php if (mysqli_num_rows($orders) === 0): ?>
                        <tr>
                            <td colspan="<?php echo $has_payment_col ? '9' : '8'; ?>"
                                style="text-align:center;padding:50px;
                                       color:var(--text-muted);">
                                <i class="bi bi-inbox"
                                   style="font-size:2rem;display:block;
                                          margin-bottom:10px;opacity:0.3;"></i>
                                No orders found.
                            </td>
                        </tr>
                    <?php endif; ?>

                    <?php while ($order = mysqli_fetch_assoc($orders)): ?>
                    <tr class="<?php echo isset($_GET['view']) &&
                        $_GET['view'] == $order['id']
                        ? 'highlighted-row' : ''; ?>">

                        <!-- Order ID -->
                        <td>
                            <span style="font-weight:700;
                                         color:var(--accent);
                                         font-family:var(--font-display);">
                                #<?php echo str_pad(
                                    $order['id'],5,'0',STR_PAD_LEFT
                                ); ?>
                            </span>
                        </td>

                        <!-- Customer -->
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="user-avatar-sm">
                                    <?php echo strtoupper(substr(
                                        $order['full_name'] ?? 'G', 0, 1
                                    )); ?>
                                </div>
                                <div>
                                    <div style="font-size:0.85rem;
                                                font-weight:600;
                                                line-height:1.2;">
                                        <?php echo htmlspecialchars(
                                            $order['shipping_name']
                                        ); ?>
                                    </div>
                                    <div style="font-size:0.75rem;
                                                color:var(--text-muted);">
                                        <?php echo htmlspecialchars(
                                            $order['email'] ?? ''
                                        ); ?>
                                    </div>
                                </div>
                            </div>
                        </td>

                        <!-- Items -->
                        <td style="font-size:0.85rem;text-align:center;">
                            <span style="background:#f1f5f9;padding:3px 10px;
                                         border-radius:50px;font-weight:600;">
                                <?php echo $order['item_count']; ?>
                            </span>
                        </td>

                        <!-- Total -->
                        <td>
                            <span style="font-weight:700;font-size:0.9rem;">
                                Rs. <?php echo number_format(
                                    $order['total_amount']
                                ); ?>
                            </span>
                        </td>

                        <!-- Payment Method -->
                        <td style="font-size:0.82rem;">
                            <?php
                            $pm_icons = [
                                'Cash on Delivery' => '💵',
                                'JazzCash'         => '📱',
                                'EasyPaisa'        => '💳',
                            ];
                            $pm_icon = $pm_icons[$order['payment_method']] ?? '💰';
                            echo $pm_icon . ' ' . htmlspecialchars(
                                $order['payment_method']
                            );
                            ?>
                        </td>

                        <!-- Payment Status -->
                        <?php if ($has_payment_col): ?>
                        <td>
                            <?php
                            $ps = $order['payment_status'] ?? 'pending';
                            if ($ps === 'paid'):
                            ?>
                                <span class="status-badge status-delivered">
                                    <i class="bi bi-check2 me-1"></i>Paid
                                </span>
                            <?php elseif ($ps === 'failed'): ?>
                                <span class="status-badge status-cancelled">
                                    <i class="bi bi-x me-1"></i>Failed
                                </span>
                            <?php else: ?>
                                <span class="status-badge status-pending">
                                    <i class="bi bi-hourglass me-1"></i>Pending
                                </span>
                            <?php endif; ?>
                        </td>
                        <?php endif; ?>

                        <!-- Order Status -->
                        <td>
                            <span class="status-badge
                                status-<?php echo $order['status']; ?>">
                                <?php
                                $o_icons = [
                                    'pending'    => 'bi-clock',
                                    'processing' => 'bi-gear',
                                    'shipped'    => 'bi-truck',
                                    'delivered'  => 'bi-check-circle',
                                    'cancelled'  => 'bi-x-circle',
                                ];
                                $o_icon = $o_icons[$order['status']] ?? 'bi-circle';
                                ?>
                                <i class="bi <?php echo $o_icon; ?> me-1"></i>
                                <?php echo ucfirst($order['status']); ?>
                            </span>
                        </td>

                        <!-- Date -->
                        <td style="font-size:0.8rem;color:var(--text-muted);">
                            <?php echo date('d M Y',
                                strtotime($order['created_at'])); ?>
                            <br>
                            <span style="font-size:0.72rem;">
                                <?php echo date('h:i A',
                                    strtotime($order['created_at'])); ?>
                            </span>
                        </td>

                        <!-- Action -->
                        <td>
                            <a href="orders.php?view=<?php echo $order['id']; ?><?php echo $filter_status ? '&status='.$filter_status : ''; ?>"
                               class="btn-admin-outline"
                               style="padding:5px 12px;font-size:0.78rem;">
                                <i class="bi bi-eye me-1"></i> View
                            </a>
                        </td>

                    </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

        </div>
    </div>

</div>

<?php include 'includes/admin-footer.php'; ?>