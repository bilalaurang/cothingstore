<?php
$page_title = 'Dashboard';
include 'includes/admin-header.php';

// ── Key Stats ────────────────────────────────────────────
$total_orders   = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM orders"))['c'];
$total_revenue  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COALESCE(SUM(total_amount),0) c FROM orders WHERE status != 'cancelled'"))['c'];
$total_users    = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM users WHERE role='user'"))['c'];
$total_products = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM products"))['c'];
$pending_count  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM orders WHERE status='pending'"))['c'];
$delivered      = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM orders WHERE status='delivered'"))['c'];
$low_stock_count= mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM products WHERE stock <= 5"))['c'];

// ── Orders by status (for donut) ─────────────────────────
$status_data = [];
$status_res  = mysqli_query($conn,"SELECT status, COUNT(*) as cnt FROM orders GROUP BY status");
while ($r = mysqli_fetch_assoc($status_res)) {
    $status_data[$r['status']] = $r['cnt'];
}

// ── Last 7 days revenue (for line chart) ─────────────────
$revenue_labels = [];
$revenue_values = [];
for ($i = 6; $i >= 0; $i--) {
    $date  = date('Y-m-d', strtotime("-$i days"));
    $label = date('M d', strtotime("-$i days"));
    $rev   = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT COALESCE(SUM(total_amount),0) as r FROM orders
         WHERE DATE(created_at)='$date' AND status != 'cancelled'"
    ))['r'];
    $revenue_labels[] = $label;
    $revenue_values[] = (float)$rev;
}

// ── Recent 8 orders ──────────────────────────────────────
$recent_orders = mysqli_query($conn,"
    SELECT o.*, u.full_name, u.email
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    ORDER BY o.created_at DESC
    LIMIT 8
");

// ── Top 5 products by quantity sold ─────────────────────
$top_products = mysqli_query($conn,"
    SELECT p.name, p.image, SUM(oi.quantity) as sold, SUM(oi.quantity * oi.price) as revenue
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    GROUP BY p.id
    ORDER BY sold DESC
    LIMIT 5
");
?>

<!-- Page Header -->
<div class="admin-page-header">
    <div>
        <h1 class="admin-page-title">Dashboard</h1>
        <p class="admin-page-subtitle">
            Welcome back, <?php echo htmlspecialchars(explode(' ',$_SESSION['user_name'])[0]); ?>!
            Today is <?php echo date('l, d F Y'); ?>
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?php echo SITE_URL; ?>/admin/products.php?action=add"
           class="btn-admin-primary">
            <i class="bi bi-plus-lg"></i> Add Product
        </a>
        <a href="<?php echo SITE_URL; ?>/admin/orders.php"
           class="btn-admin-secondary">
            <i class="bi bi-bag-check"></i> Orders
        </a>
    </div>
</div>

<!-- ── STAT CARDS ── -->
<div class="row g-3 mb-4">

    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon blue"><i class="bi bi-bag-check"></i></div>
            <div class="stat-info">
                <div class="stat-num"><?php echo number_format($total_orders); ?></div>
                <div class="stat-label">Total Orders</div>
                <?php if ($pending_count > 0): ?>
                    <div class="stat-change down">
                        <?php echo $pending_count; ?> pending
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon green"><i class="bi bi-cash-stack"></i></div>
            <div class="stat-info">
                <div class="stat-num">
                    Rs. <?php echo number_format($total_revenue); ?>
                </div>
                <div class="stat-label">Total Revenue</div>
                <div class="stat-change up">
                    <?php echo $delivered; ?> delivered
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon purple"><i class="bi bi-people"></i></div>
            <div class="stat-info">
                <div class="stat-num"><?php echo number_format($total_users); ?></div>
                <div class="stat-label">Registered Users</div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon <?php echo $low_stock_count > 0 ? 'orange' : 'green'; ?>">
                <i class="bi bi-grid"></i>
            </div>
            <div class="stat-info">
                <div class="stat-num"><?php echo number_format($total_products); ?></div>
                <div class="stat-label">Products</div>
                <?php if ($low_stock_count > 0): ?>
                    <div class="stat-change down">
                        <?php echo $low_stock_count; ?> low stock
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>

<!-- ── CHARTS ROW ── -->
<div class="row g-3 mb-4">

    <!-- Revenue Chart -->
    <div class="col-lg-8">
        <div class="admin-card">
            <div class="admin-card-header">
                <span class="admin-card-title">
                    <i class="bi bi-graph-up text-accent me-2"></i>Revenue – Last 7 Days
                </span>
            </div>
            <div class="admin-card-body">
                <div class="chart-container">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Orders Donut -->
    <div class="col-lg-4">
        <div class="admin-card h-100">
            <div class="admin-card-header">
                <span class="admin-card-title">
                    <i class="bi bi-pie-chart text-accent me-2"></i>Orders by Status
                </span>
            </div>
            <div class="admin-card-body">
                <div class="chart-container" style="height:220px;">
                    <canvas id="statusChart"></canvas>
                </div>
                <!-- Legend -->
                <div class="d-flex flex-column gap-2 mt-3">
                    <?php
                    $status_colors = [
                        'pending'    => ['#fef3c7','#d97706'],
                        'processing' => ['#dbeafe','#1d4ed8'],
                        'shipped'    => ['#ede9fe','#7c3aed'],
                        'delivered'  => ['#dcfce7','#16a34a'],
                        'cancelled'  => ['#fee2e2','#dc2626'],
                    ];
                    foreach ($status_data as $status => $cnt):
                        [$bg, $fg] = $status_colors[$status] ?? ['#e2e8f0','#64748b'];
                    ?>
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-2">
                            <div style="width:10px;height:10px;border-radius:50%;background:<?php echo $fg; ?>"></div>
                            <span style="font-size:0.8rem;color:var(--text-muted);"><?php echo ucfirst($status); ?></span>
                        </div>
                        <span style="font-size:0.82rem;font-weight:700;"><?php echo $cnt; ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- ── BOTTOM ROW ── -->
<div class="row g-3">

    <!-- Recent Orders -->
    <div class="col-lg-7">
        <div class="admin-card">
            <div class="admin-card-header">
                <span class="admin-card-title">
                    <i class="bi bi-clock-history text-accent me-2"></i>Recent Orders
                </span>
                <a href="<?php echo SITE_URL; ?>/admin/orders.php"
                   class="btn-admin-outline" style="padding:5px 12px;font-size:0.78rem;">
                    View All
                </a>
            </div>
            <div style="overflow-x:auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php while ($order = mysqli_fetch_assoc($recent_orders)): ?>
                    <tr>
                        <td>
                            <a href="<?php echo SITE_URL; ?>/admin/orders.php?view=<?php echo $order['id']; ?>"
                               style="font-weight:700;color:var(--accent);">
                                #<?php echo str_pad($order['id'],5,'0',STR_PAD_LEFT); ?>
                            </a>
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="user-avatar-sm">
                                    <?php echo strtoupper(substr($order['full_name'] ?? 'G', 0, 1)); ?>
                                </div>
                                <div>
                                    <div style="font-size:0.85rem;font-weight:600;">
                                        <?php echo htmlspecialchars($order['shipping_name']); ?>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td style="font-weight:700;">
                            Rs. <?php echo number_format($order['total_amount']); ?>
                        </td>
                        <td>
                            <span class="status-badge status-<?php echo $order['status']; ?>">
                                <?php echo ucfirst($order['status']); ?>
                            </span>
                        </td>
                        <td style="color:var(--text-muted);font-size:0.8rem;">
                            <?php echo date('d M', strtotime($order['created_at'])); ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Top Products -->
    <div class="col-lg-5">
        <div class="admin-card">
            <div class="admin-card-header">
                <span class="admin-card-title">
                    <i class="bi bi-trophy text-accent me-2"></i>Top Selling Products
                </span>
            </div>
            <div class="admin-card-body p-0">
                <?php
                $rank = 1;
                while ($tp = mysqli_fetch_assoc($top_products)):
                ?>
                <div class="d-flex align-items-center gap-3 p-3"
                     style="border-bottom:1px solid var(--border);">
                    <div style="font-family:var(--font-display);font-size:1.1rem;
                                font-weight:800;color:var(--text-muted);
                                width:24px;flex-shrink:0;">
                        <?php echo $rank++; ?>
                    </div>
                    <div style="width:40px;height:40px;border-radius:8px;
                                overflow:hidden;background:#f1f5f9;flex-shrink:0;">
                        <?php if ($tp['image'] && file_exists('../uploads/'.$tp['image'])): ?>
                            <img src="<?php echo SITE_URL; ?>/uploads/<?php echo htmlspecialchars($tp['image']); ?>"
                                 style="width:100%;height:100%;object-fit:cover;">
                        <?php else: ?>
                            <div style="width:100%;height:100%;display:flex;
                                        align-items:center;justify-content:center;
                                        color:#cbd5e1;font-size:1rem;">
                                <i class="bi bi-image"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div style="font-size:0.88rem;font-weight:600;
                                    white-space:nowrap;overflow:hidden;
                                    text-overflow:ellipsis;">
                            <?php echo htmlspecialchars($tp['name']); ?>
                        </div>
                        <div style="font-size:0.76rem;color:var(--text-muted);">
                            <?php echo $tp['sold']; ?> sold
                        </div>
                    </div>
                    <div style="font-size:0.85rem;font-weight:700;
                                color:var(--text-dark);flex-shrink:0;">
                        Rs. <?php echo number_format($tp['revenue']); ?>
                    </div>
                </div>
                <?php endwhile; ?>

                <?php if ($total_orders == 0): ?>
                <div style="padding:30px;text-align:center;color:var(--text-muted);
                            font-size:0.88rem;">
                    No sales data yet
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>

<!-- ── Charts JS ── -->
<script>
// Revenue Line Chart
const revenueCtx = document.getElementById('revenueChart').getContext('2d');
new Chart(revenueCtx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode($revenue_labels); ?>,
        datasets: [{
            label: 'Revenue (Rs.)',
            data:  <?php echo json_encode($revenue_values); ?>,
            borderColor: '#e94560',
            backgroundColor: 'rgba(233,69,96,0.08)',
            borderWidth: 2.5,
            pointBackgroundColor: '#e94560',
            pointRadius: 5,
            pointHoverRadius: 7,
            fill: true,
            tension: 0.4,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: ctx => ' Rs. ' + ctx.parsed.y.toLocaleString()
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                grid: { color: 'rgba(0,0,0,0.04)' },
                ticks: {
                    callback: val => 'Rs. ' + val.toLocaleString(),
                    font: { size: 11 }
                }
            },
            x: {
                grid: { display: false },
                ticks: { font: { size: 11 } }
            }
        }
    }
});

// Status Donut Chart
<?php
$donut_labels = array_keys($status_data);
$donut_values = array_values($status_data);
$donut_colors = [];
$color_map    = [
    'pending'    => '#d97706',
    'processing' => '#1d4ed8',
    'shipped'    => '#7c3aed',
    'delivered'  => '#16a34a',
    'cancelled'  => '#dc2626',
];
foreach ($donut_labels as $l) {
    $donut_colors[] = $color_map[$l] ?? '#64748b';
}
?>
const statusCtx = document.getElementById('statusChart').getContext('2d');
new Chart(statusCtx, {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode(array_map('ucfirst', $donut_labels)); ?>,
        datasets: [{
            data: <?php echo json_encode($donut_values); ?>,
            backgroundColor: <?php echo json_encode($donut_colors); ?>,
            borderWidth: 0,
            hoverOffset: 6,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '65%',
        plugins: {
            legend: { display: false }
        }
    }
});
</script>

<?php include 'includes/admin-footer.php'; ?>