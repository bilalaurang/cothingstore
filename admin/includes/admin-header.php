<?php
// Start session and check admin
if (session_status() === PHP_SESSION_NONE) session_start();

include_once __DIR__ . '/../../includes/db.php';

// Only admins allowed
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ' . (defined('SITE_URL') ? SITE_URL : 'http://localhost/clothing-store') . '/login.php');
    exit;
}

if (!defined('SITE_URL'))  define('SITE_URL',  'http://localhost/clothing-store');
if (!defined('SITE_NAME')) define('SITE_NAME', 'StyleHub');
if (!defined('CURRENCY'))  define('CURRENCY',  'Rs. ');

$current_page = basename($_SERVER['PHP_SELF']);

// Quick counts for sidebar badges
$pending_orders = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) as c FROM orders WHERE status='pending'"
))['c'];

$low_stock = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) as c FROM products WHERE stock <= 5"
))['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title.' | Admin' : 'Admin Panel | StyleHub'; ?></title>

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

    <!-- Admin CSS -->
    <link href="<?php echo SITE_URL; ?>/admin/assets/css/admin.css" rel="stylesheet">
</head>
<body class="admin-body">

<!-- ═══════════════ SIDEBAR ═══════════════ -->
<aside class="admin-sidebar" id="adminSidebar">

    <!-- Logo -->
    <div class="sidebar-logo">
        <span class="logo-text">Style<span class="logo-accent">Hub</span></span>
        <span class="admin-badge">Admin</span>
    </div>

    <!-- Navigation -->
    <nav class="sidebar-nav">

        <div class="nav-section-label">Main</div>

        <a href="<?php echo SITE_URL; ?>/admin/index.php"
           class="sidebar-link <?php echo $current_page==='index.php'?'active':''; ?>">
            <i class="bi bi-speedometer2"></i>
            <span>Dashboard</span>
        </a>

        <div class="nav-section-label">Catalog</div>

        <a href="<?php echo SITE_URL; ?>/admin/products.php"
           class="sidebar-link <?php echo $current_page==='products.php'?'active':''; ?>">
            <i class="bi bi-grid"></i>
            <span>Products</span>
            <?php if ($low_stock > 0): ?>
                <span class="sidebar-badge warning"><?php echo $low_stock; ?></span>
            <?php endif; ?>
        </a>

        <a href="<?php echo SITE_URL; ?>/admin/categories.php"
           class="sidebar-link <?php echo $current_page==='categories.php'?'active':''; ?>">
            <i class="bi bi-tags"></i>
            <span>Categories</span>
        </a>

        <div class="nav-section-label">Sales</div>

        <a href="<?php echo SITE_URL; ?>/admin/orders.php"
           class="sidebar-link <?php echo $current_page==='orders.php'?'active':''; ?>">
            <i class="bi bi-bag-check"></i>
            <span>Orders</span>
            <?php if ($pending_orders > 0): ?>
                <span class="sidebar-badge danger"><?php echo $pending_orders; ?></span>
            <?php endif; ?>
        </a>

        <div class="nav-section-label">Users</div>

        <a href="<?php echo SITE_URL; ?>/admin/users.php"
           class="sidebar-link <?php echo $current_page==='users.php'?'active':''; ?>">
            <i class="bi bi-people"></i>
            <span>Users</span>
        </a>

        <div class="nav-section-label">Site</div>

        <a href="<?php echo SITE_URL; ?>/index.php" target="_blank"
           class="sidebar-link">
            <i class="bi bi-box-arrow-up-right"></i>
            <span>View Store</span>
        </a>

        <a href="<?php echo SITE_URL; ?>/logout.php"
           class="sidebar-link text-danger-soft">
            <i class="bi bi-box-arrow-right"></i>
            <span>Logout</span>
        </a>

    </nav>

    <!-- Admin Info at Bottom -->
    <div class="sidebar-user">
        <div class="sidebar-user-avatar">
            <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
        </div>
        <div class="sidebar-user-info">
            <div class="sidebar-user-name">
                <?php echo htmlspecialchars($_SESSION['user_name']); ?>
            </div>
            <div class="sidebar-user-role">Administrator</div>
        </div>
    </div>

</aside>

<!-- ═══════════════ MAIN CONTENT AREA ═══════════════ -->
<div class="admin-main" id="adminMain">

    <!-- Top Bar -->
    <header class="admin-topbar">
        <button class="sidebar-toggle-btn" onclick="toggleSidebar()">
            <i class="bi bi-list"></i>
        </button>

        <div class="topbar-title">
            <?php echo isset($page_title) ? $page_title : 'Dashboard'; ?>
        </div>

        <div class="topbar-right">
            <a href="<?php echo SITE_URL; ?>/index.php" target="_blank"
               class="topbar-btn" title="View Store">
                <i class="bi bi-shop"></i>
            </a>

            <?php if ($pending_orders > 0): ?>
            <a href="<?php echo SITE_URL; ?>/admin/orders.php?status=pending"
               class="topbar-btn position-relative" title="Pending Orders">
                <i class="bi bi-bell"></i>
                <span class="topbar-badge"><?php echo $pending_orders; ?></span>
            </a>
            <?php endif; ?>

            <div class="topbar-admin-name">
                <i class="bi bi-person-circle me-1"></i>
                <?php echo htmlspecialchars(explode(' ', $_SESSION['user_name'])[0]); ?>
            </div>
        </div>
    </header>

    <!-- Page Content starts here -->
    <div class="admin-content"></div>