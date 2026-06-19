<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Safe include of db and config
if (!defined('SITE_URL')) {
    include_once __DIR__ . '/db.php';
    define('SITE_URL',  'http://localhost/clothing-store');
    define('SITE_NAME', 'StyleHub');
    define('CURRENCY',  'Rs. ');
}

// Count cart items for badge
$cart_count = 0;
if (isset($_SESSION['user_id']) && isset($conn)) {
    $uid    = (int)$_SESSION['user_id'];
    $cart_q = mysqli_query($conn,
        "SELECT SUM(quantity) as total FROM cart WHERE user_id = $uid"
    );
    if ($cart_q) {
        $cart_row   = mysqli_fetch_assoc($cart_q);
        $cart_count = $cart_row['total'] ? (int)$cart_row['total'] : 0;
    }
}

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' | StyleHub' : 'StyleHub – Online Clothing Store'; ?></title>

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Our Custom CSS -->
    <link href="<?php echo SITE_URL; ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>

<!-- TOP BAR -->
<div class="top-bar">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center">
            <span>
                <i class="bi bi-truck"></i>
                Free delivery on orders over Rs. 2000
            </span>
            <span class="d-none d-md-block">
                <i class="bi bi-telephone"></i> +92 300 1234567
                &nbsp;|&nbsp;
                <i class="bi bi-envelope"></i> hello@stylehub.pk
            </span>
        </div>
    </div>
</div>

<!-- MAIN NAVBAR -->
<nav class="navbar navbar-expand-lg main-navbar sticky-top">
    <div class="container">

        <!-- Logo -->
        <a class="navbar-brand" href="<?php echo SITE_URL; ?>/index.php">
            <span class="logo-text">
                Style<span class="logo-accent">Hub</span>
            </span>
        </a>

        <!-- Mobile Toggle Button -->
        <button class="navbar-toggler border-0" type="button"
                data-bs-toggle="collapse" data-bs-target="#navMenu">
            <i class="bi bi-list text-white fs-4"></i>
        </button>

        <!-- Nav Links -->
        <div class="collapse navbar-collapse" id="navMenu">
            <ul class="navbar-nav mx-auto gap-1">

                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page === 'index.php' ? 'active' : ''; ?>"
                       href="<?php echo SITE_URL; ?>/index.php">
                        Home
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page === 'products.php' ? 'active' : ''; ?>"
                       href="<?php echo SITE_URL; ?>/products.php">
                        All Products
                    </a>
                </li>

                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#"
                       data-bs-toggle="dropdown">
                        Categories
                    </a>
                    <ul class="dropdown-menu">
                        <li>
                            <a class="dropdown-item"
                               href="<?php echo SITE_URL; ?>/products.php?category=men">
                                <i class="bi bi-person me-2"></i>Men
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item"
                               href="<?php echo SITE_URL; ?>/products.php?category=women">
                                <i class="bi bi-person-dress me-2"></i>Women
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item"
                               href="<?php echo SITE_URL; ?>/products.php?category=kids">
                                <i class="bi bi-stars me-2"></i>Kids
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item"
                               href="<?php echo SITE_URL; ?>/products.php?category=accessories">
                                <i class="bi bi-bag me-2"></i>Accessories
                            </a>
                        </li>
                    </ul>
                </li>

            </ul>

            <!-- Search Bar -->
            <form class="d-flex search-form me-3"
                  action="<?php echo SITE_URL; ?>/products.php"
                  method="GET">
                <div class="input-group">
                    <input class="form-control search-input"
                           type="search"
                           name="search"
                           placeholder="Search products..."
                           value="<?php echo isset($_GET['search'])
                               ? htmlspecialchars($_GET['search']) : ''; ?>">
                    <button class="btn btn-search" type="submit">
                        <i class="bi bi-search"></i>
                    </button>
                </div>
            </form>

            <!-- Right Side Icons -->
            <div class="nav-icons d-flex align-items-center gap-3">

                <!-- Cart Icon -->
                <a href="<?php echo SITE_URL; ?>/cart.php"
                   class="nav-icon-link">
                    <div class="position-relative">
                        <i class="bi bi-bag fs-5"></i>
                        <?php if ($cart_count > 0): ?>
                            <span class="cart-badge">
                                <?php echo $cart_count; ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </a>

                <!-- User Menu -->
                <?php if (isset($_SESSION['user_id'])): ?>
                    <div class="dropdown">
                        <a href="#" class="nav-icon-link dropdown-toggle"
                           data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle fs-5"></i>
                            <span class="d-none d-lg-inline ms-1">
                                <?php echo htmlspecialchars(
                                    explode(' ', $_SESSION['user_name'])[0]
                                ); ?>
                            </span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <a class="dropdown-item"
                                   href="<?php echo SITE_URL; ?>/profile.php">
                                    <i class="bi bi-person me-2"></i>My Profile
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item"
                                   href="<?php echo SITE_URL; ?>/orders.php">
                                    <i class="bi bi-box me-2"></i>My Orders
                                </a>
                            </li>
                            <?php if (isset($_SESSION['user_role']) &&
                                $_SESSION['user_role'] === 'admin'): ?>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item text-danger"
                                       href="<?php echo SITE_URL; ?>/admin/index.php">
                                        <i class="bi bi-speedometer2 me-2"></i>
                                        Admin Panel
                                    </a>
                                </li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item"
                                   href="<?php echo SITE_URL; ?>/logout.php">
                                    <i class="bi bi-box-arrow-right me-2"></i>
                                    Logout
                                </a>
                            </li>
                        </ul>
                    </div>

                <?php else: ?>

                    <a href="<?php echo SITE_URL; ?>/login.php"
                       class="btn btn-outline-light btn-sm rounded-pill px-3">
                        Login
                    </a>
                    <a href="<?php echo SITE_URL; ?>/register.php"
                       class="btn btn-accent btn-sm rounded-pill px-3">
                        Register
                    </a>

                <?php endif; ?>

            </div>
        </div>
    </div>
</nav>