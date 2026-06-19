<?php
$page_title = 'Sales Reports';
include 'includes/admin-header.php';

// ── Overall Stats ────────────────────────────────────────
$total_revenue   = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COALESCE(SUM(total_amount),0) r
     FROM orders WHERE status != 'cancelled'"
))['r'];

$total_orders    = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) c FROM orders"
))['c'];

$delivered_orders= mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) c FROM orders WHERE status='delivered'"
))['c'];

$cancelled_orders= mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) c FROM orders WHERE status='cancelled'"
))['c'];

$total_customers = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) c FROM users WHERE role='user'"
))['c'];

$avg_order       = $total_orders > 0
    ? round($total_revenue / $total_orders)
    : 0;

// ── Monthly Revenue (last 6 months) ─────────────────────
$monthly_labels  = [];
$monthly_values  = [];
for ($i = 5; $i >= 0; $i--) {
    $month  = date('Y-m', strtotime("-$i months"));
    $label  = date('M Y', strtotime("-$i months"));
    $rev    = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT COALESCE(SUM(total_amount),0) r
         FROM orders
         WHERE DATE_FORMAT(created_at,'%Y-%m')='$month'
           AND status != 'cancelled'"
    ))['r'];
    $monthly_labels[] = $label;
    $monthly_values[] = (float)$rev;
}

// ── Revenue by Category ──────────────────────────────────
$cat_revenue = mysqli_query($conn,"
    SELECT c.name,
           SUM(oi.quantity * oi.price) as revenue,
           SUM(oi.quantity)            as units
    FROM order_items oi
    JOIN products p  ON oi.product_id  = p.id
    JOIN categories c ON p.category_id = c.id
    GROUP BY c.id
    ORDER BY revenue DESC
");

// ── Top 10 Products ──────────────────────────────────────
$top_products = mysqli_query($conn,"
    SELECT p.name, p.price,
           SUM(oi.quantity)            as units_sold,
           SUM(oi.quantity * oi.price) as revenue
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    GROUP BY p.id
    ORDER BY revenue DESC
    LIMIT 10
");

// ── Recent 30 days vs previous 30 days ──────────────────
$this_month = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COALESCE(SUM(total_amount),0) r, COUNT(*) c
     FROM orders
     WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
       AND status != 'cancelled'"
));
$last_month = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COALESCE(SUM(total_amount),0) r, COUNT(*) c
     FROM orders
     WHERE created_at BETWEEN
           DATE_SUB(NOW(), INTERVAL 60 DAY)
           AND DATE_SUB(NOW(), INTERVAL 30 DAY)
       AND status != 'cancelled'"
));

$rev_change = $last_month['r'] > 0
    ? round((($this_month['r'] - $last_month['r']) / $last_month['r']) * 100)
    : 100;
?>

<div class="admin-page-header">
    <div>
        <h1 class="admin-page-title">Sales Reports</h1>
        <p class="admin-page-subtitle">
            Overview of your store performance
        </p>
    </div>
    <div style="font-size:0.82rem;color:var(--text-muted);
                background:#fff;padding:8px 16px;border-radius:8px;
                border:1px solid var(--border);">
        <i class="bi bi-calendar3 me-1"></i>
        Report generated: <?php echo date('d M Y, h:i A'); ?>
    </div>
</div>

<!-- ── SUMMARY STAT CARDS ── -->
<div class="row g-3 mb-4">

    <div class="col-6 col-xl-2">
        <div class="stat-card">
            <div class="stat-icon green">
                <i class="bi bi-cash-stack"></i>
            </div>
            <div class="stat-info">
                <div class="stat-num" style="font-size:1.2rem;">
                    Rs.<?php echo number_format($total_revenue); ?>
                </div>
                <div class="stat-label">Total Revenue</div>
                <div class="stat-change <?php echo $rev_change>=0?'up':'down'; ?>">
                    <?php echo $rev_change >= 0 ? '↑' : '↓'; ?>
                    <?php echo abs($rev_change); ?>% vs last month
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-2">
        <div class="stat-card">
            <div class="stat-icon blue">
                <i class="bi bi-bag-check"></i>
            </div>
            <div class="stat-info">
                <div class="stat-num"><?php echo $total_orders; ?></div>
                <div class="stat-label">Total Orders</div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-2">
        <div class="stat-card">
            <div class="stat-icon green">
                <i class="bi bi-check-circle"></i>
            </div>
            <div class="stat-info">
                <div class="stat-num"><?php echo $delivered_orders; ?></div>
                <div class="stat-label">Delivered</div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-2">
        <div class="stat-card">
            <div class="stat-icon red">
                <i class="bi bi-x-circle"></i>
            </div>
            <div class="stat-info">
                <div class="stat-num"><?php echo $cancelled_orders; ?></div>
                <div class="stat-label">Cancelled</div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-2">
        <div class="stat-card">
            <div class="stat-icon purple">
                <i class="bi bi-people"></i>
            </div>
            <div class="stat-info">
                <div class="stat-num"><?php echo $total_customers; ?></div>
                <div class="stat-label">Customers</div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-2">
        <div class="stat-card">
            <div class="stat-icon orange">
                <i class="bi bi-receipt"></i>
            </div>
            <div class="stat-info">
                <div class="stat-num" style="font-size:1.2rem;">
                    Rs.<?php echo number_format($avg_order); ?>
                </div>
                <div class="stat-label">Avg. Order</div>
            </div>
        </div>
    </div>

</div>

<!-- ── MONTHLY CHART ── -->
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="admin-card">
            <div class="admin-card-header">
                <span class="admin-card-title">
                    <i class="bi bi-bar-chart text-accent me-2"></i>
                    Monthly Revenue – Last 6 Months
                </span>
            </div>
            <div class="admin-card-body">
                <div class="chart-container">
                    <canvas id="monthlyChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- This Month vs Last Month -->
    <div class="col-lg-4">
        <div class="admin-card h-100">
            <div class="admin-card-header">
                <span class="admin-card-title">
                    <i class="bi bi-graph-up text-accent me-2"></i>
                    Period Comparison
                </span>
            </div>
            <div class="admin-card-body">

                <div class="compare-block mb-3">
                    <div class="compare-label">Last 30 Days Revenue</div>
                    <div class="compare-value">
                        Rs. <?php echo number_format($this_month['r']); ?>
                    </div>
                    <div class="compare-orders">
                        <?php echo $this_month['c']; ?> orders
                    </div>
                </div>

                <div class="compare-divider"></div>

                <div class="compare-block mt-3 mb-3">
                    <div class="compare-label">Previous 30 Days Revenue</div>
                    <div class="compare-value"
                         style="color:var(--text-muted);">
                        Rs. <?php echo number_format($last_month['r']); ?>
                    </div>
                    <div class="compare-orders">
                        <?php echo $last_month['c']; ?> orders
                    </div>
                </div>

                <div class="compare-change
                    <?php echo $rev_change >= 0 ? 'positive' : 'negative'; ?>">
                    <i class="bi bi-arrow-<?php echo $rev_change>=0?'up':'down'; ?>-circle-fill me-2"></i>
                    <?php echo abs($rev_change); ?>%
                    <?php echo $rev_change >= 0 ? 'increase' : 'decrease'; ?>
                    vs previous period
                </div>

            </div>
        </div>
    </div>
</div>

<!-- ── CATEGORY + TOP PRODUCTS ── -->
<div class="row g-3">

    <!-- Revenue by Category -->
    <div class="col-lg-5">
        <div class="admin-card">
            <div class="admin-card-header">
                <span class="admin-card-title">
                    <i class="bi bi-tags text-accent me-2"></i>
                    Revenue by Category
                </span>
            </div>
            <div class="admin-card-body p-0">
                <?php
                $cat_rows = [];
                $cat_total = 0;
                while ($cr = mysqli_fetch_assoc($cat_revenue)) {
                    $cat_rows[] = $cr;
                    $cat_total += $cr['revenue'];
                }

                if (empty($cat_rows)):
                ?>
                <div style="padding:30px;text-align:center;
                            color:var(--text-muted);">
                    No sales data yet
                </div>
                <?php else: ?>

                <?php foreach ($cat_rows as $cr):
                    $pct = $cat_total > 0
                        ? round(($cr['revenue'] / $cat_total) * 100)
                        : 0;
                ?>
                <div style="padding:14px 20px;
                            border-bottom:1px solid var(--border);">
                    <div class="d-flex justify-content-between
                                align-items-center mb-1">
                        <div style="font-weight:600;font-size:0.88rem;">
                            <?php echo htmlspecialchars($cr['name']); ?>
                        </div>
                        <div style="font-size:0.88rem;font-weight:700;">
                            Rs. <?php echo number_format($cr['revenue']); ?>
                            <span style="font-size:0.75rem;
                                         color:var(--text-muted);
                                         font-weight:400;">
                                (<?php echo $pct; ?>%)
                            </span>
                        </div>
                    </div>
                    <div class="report-progress-bar">
                        <div class="report-progress-fill"
                             style="width:<?php echo $pct; ?>%"></div>
                    </div>
                    <div style="font-size:0.75rem;color:var(--text-muted);
                                margin-top:3px;">
                        <?php echo $cr['units']; ?> units sold
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Top Products Table -->
    <div class="col-lg-7">
        <div class="admin-card">
            <div class="admin-card-header">
                <span class="admin-card-title">
                    <i class="bi bi-trophy text-accent me-2"></i>
                    Top 10 Products by Revenue
                </span>
            </div>
            <div style="overflow-x:auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Product</th>
                            <th>Unit Price</th>
                            <th>Units Sold</th>
                            <th>Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    $rank = 1;
                    $found = false;
                    while ($tp = mysqli_fetch_assoc($top_products)):
                        $found = true;
                    ?>
                    <tr>
                        <td style="font-family:var(--font-display);
                                   font-weight:800;color:var(--text-muted);">
                            <?php echo $rank++; ?>
                        </td>
                        <td style="font-weight:600;font-size:0.88rem;">
                            <?php echo htmlspecialchars($tp['name']); ?>
                        </td>
                        <td style="font-size:0.85rem;">
                            Rs. <?php echo number_format($tp['price']); ?>
                        </td>
                        <td style="font-weight:700;text-align:center;">
                            <?php echo $tp['units_sold']; ?>
                        </td>
                        <td style="font-weight:700;color:var(--accent);">
                            Rs. <?php echo number_format($tp['revenue']); ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php if (!$found): ?>
                    <tr>
                        <td colspan="5"
                            style="text-align:center;padding:30px;
                                   color:var(--text-muted);">
                            No sales data yet
                        </td>
                    </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<script>
// Monthly Revenue Bar Chart
const ctx = document.getElementById('monthlyChart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($monthly_labels); ?>,
        datasets: [{
            label: 'Revenue (Rs.)',
            data:  <?php echo json_encode($monthly_values); ?>,
            backgroundColor: 'rgba(233,69,96,0.85)',
            borderRadius: 8,
            borderSkipped: false,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: ctx =>
                        ' Rs. ' + ctx.parsed.y.toLocaleString()
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                grid: { color: 'rgba(0,0,0,0.04)' },
                ticks: {
                    callback: v => 'Rs.' + v.toLocaleString(),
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
</script>

<?php include 'includes/admin-footer.php'; ?>