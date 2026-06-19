<?php
include 'includes/config.php';
$page_title = 'My Profile';

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$uid     = (int)$_SESSION['user_id'];
$success = '';
$errors  = [];

// Fetch current user data
$user = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT * FROM users WHERE id = $uid LIMIT 1"
));

// ── Handle Profile Update ───────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {

    $full_name = trim($_POST['full_name']);
    $phone     = trim($_POST['phone']);
    $address   = trim($_POST['address']);

    if (empty($full_name)) {
        $errors[] = 'Full name is required.';
    }

    if (empty($errors)) {
        $s_name    = mysqli_real_escape_string($conn, $full_name);
        $s_phone   = mysqli_real_escape_string($conn, $phone);
        $s_address = mysqli_real_escape_string($conn, $address);

        mysqli_query($conn,"
            UPDATE users
            SET full_name = '$s_name',
                phone     = '$s_phone',
                address   = '$s_address'
            WHERE id = $uid
        ");

        // Update session name
        $_SESSION['user_name'] = $full_name;

        // Refresh user data
        $user    = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT * FROM users WHERE id = $uid LIMIT 1"
        ));
        $success = 'Profile updated successfully!';
    }
}

// ── Handle Password Change ──────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {

    $current  = $_POST['current_password'];
    $new_pass = $_POST['new_password'];
    $confirm  = $_POST['confirm_password'];

    if (empty($current) || empty($new_pass) || empty($confirm)) {
        $errors[] = 'All password fields are required.';
    } elseif (!password_verify($current, $user['password'])) {
        $errors[] = 'Current password is incorrect.';
    } elseif (strlen($new_pass) < 6) {
        $errors[] = 'New password must be at least 6 characters.';
    } elseif ($new_pass !== $confirm) {
        $errors[] = 'New passwords do not match.';
    }

    if (empty($errors)) {
        $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
        mysqli_query($conn,
            "UPDATE users SET password = '$hashed' WHERE id = $uid"
        );
        $success = 'Password changed successfully!';
    }
}

// ── Stats for profile sidebar ───────────────────────────
$stats = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT
        COUNT(*)                                        AS total_orders,
        COALESCE(SUM(total_amount), 0)                 AS total_spent,
        SUM(status = 'delivered')                      AS delivered,
        SUM(status = 'pending' OR status = 'processing' OR status = 'shipped') AS active
    FROM orders WHERE user_id = $uid
"));
?>
<?php include 'includes/header.php'; ?>

<!-- PAGE HEADER -->
<div class="page-header">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-2">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item active">My Profile</li>
            </ol>
        </nav>
        <h1 class="page-header-title">
            <i class="bi bi-person-circle me-2"></i> My Account
        </h1>
    </div>
</div>

<div class="container py-5">
    <div class="row g-4 align-items-start">

        <!-- ── LEFT: Sidebar ── -->
        <div class="col-lg-3">

            <!-- Profile Card -->
            <div class="profile-sidebar-card">
                <div class="profile-avatar">
                    <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                </div>
                <div class="profile-sidebar-name">
                    <?php echo htmlspecialchars($user['full_name']); ?>
                </div>
                <div class="profile-sidebar-email">
                    <?php echo htmlspecialchars($user['email']); ?>
                </div>
                <div class="profile-sidebar-since">
                    Member since <?php echo date('M Y', strtotime($user['created_at'])); ?>
                </div>
            </div>

            <!-- Stats -->
            <div class="profile-stats-card">
                <div class="profile-stat">
                    <div class="profile-stat-num"><?php echo $stats['total_orders']; ?></div>
                    <div class="profile-stat-label">Total Orders</div>
                </div>
                <div class="profile-stat">
                    <div class="profile-stat-num"><?php echo $stats['delivered']; ?></div>
                    <div class="profile-stat-label">Delivered</div>
                </div>
                <div class="profile-stat">
                    <div class="profile-stat-num"><?php echo $stats['active']; ?></div>
                    <div class="profile-stat-label">Active</div>
                </div>
            </div>

            <!-- Quick Links -->
            <div class="profile-quick-links">
                <a href="profile.php" class="profile-quick-link active">
                    <i class="bi bi-person"></i> My Profile
                </a>
                <a href="orders.php" class="profile-quick-link">
                    <i class="bi bi-box"></i> My Orders
                </a>
                <a href="cart.php" class="profile-quick-link">
                    <i class="bi bi-bag"></i> My Cart
                </a>
                <a href="logout.php" class="profile-quick-link text-danger">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>

        </div>

        <!-- ── RIGHT: Forms ── -->
        <div class="col-lg-9">

            <!-- Alerts -->
            <?php if ($success): ?>
                <div class="alert alert-success d-flex align-items-center gap-2 mb-4">
                    <i class="bi bi-check-circle-fill"></i>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger mb-4">
                    <strong><i class="bi bi-exclamation-circle-fill me-2"></i>Error:</strong>
                    <ul class="mb-0 mt-1">
                        <?php foreach ($errors as $e): ?>
                            <li><?php echo htmlspecialchars($e); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- ── Personal Information Form ── -->
            <div class="checkout-card mb-4">
                <div class="checkout-card-header">
                    <i class="bi bi-person-fill text-accent me-2"></i>
                    Personal Information
                </div>
                <div class="checkout-card-body">
                    <form method="POST">
                        <div class="row g-3">

                            <div class="col-md-6">
                                <label class="form-label-custom">
                                    Full Name <span class="text-danger">*</span>
                                </label>
                                <div class="input-icon-wrap">
                                    <i class="bi bi-person input-icon"></i>
                                    <input type="text" name="full_name"
                                           class="form-control-custom"
                                           value="<?php echo htmlspecialchars($user['full_name']); ?>"
                                           required>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label-custom">Email Address</label>
                                <div class="input-icon-wrap">
                                    <i class="bi bi-envelope input-icon"></i>
                                    <input type="email"
                                           class="form-control-custom"
                                           value="<?php echo htmlspecialchars($user['email']); ?>"
                                           readonly
                                           style="background:#f8f5f2;cursor:not-allowed;"
                                           title="Email cannot be changed">
                                </div>
                                <small class="text-muted" style="font-size:0.75rem;">
                                    Email address cannot be changed
                                </small>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label-custom">Phone Number</label>
                                <div class="input-icon-wrap">
                                    <i class="bi bi-telephone input-icon"></i>
                                    <input type="text" name="phone"
                                           class="form-control-custom"
                                           placeholder="e.g. 0300-1234567"
                                           value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label-custom">Account Role</label>
                                <div class="input-icon-wrap">
                                    <i class="bi bi-shield input-icon"></i>
                                    <input type="text"
                                           class="form-control-custom"
                                           value="<?php echo ucfirst($user['role']); ?>"
                                           readonly
                                           style="background:#f8f5f2;">
                                </div>
                            </div>

                            <div class="col-12">
                                <label class="form-label-custom">Default Shipping Address</label>
                                <div class="input-icon-wrap">
                                    <i class="bi bi-geo-alt input-icon"></i>
                                    <textarea name="address"
                                              class="form-control-custom"
                                              rows="3"
                                              style="height:auto;resize:none;"
                                              placeholder="Your default shipping address…"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                                </div>
                            </div>

                            <div class="col-12">
                                <button type="submit" name="update_profile"
                                        class="btn-auth-submit" style="max-width:220px;">
                                    <i class="bi bi-check2 me-2"></i> Save Changes
                                </button>
                            </div>

                        </div>
                    </form>
                </div>
            </div>

            <!-- ── Change Password Form ── -->
            <div class="checkout-card">
                <div class="checkout-card-header">
                    <i class="bi bi-lock-fill text-accent me-2"></i>
                    Change Password
                </div>
                <div class="checkout-card-body">
                    <form method="POST">
                        <div class="row g-3">

                            <div class="col-12">
                                <label class="form-label-custom">Current Password</label>
                                <div class="input-icon-wrap">
                                    <i class="bi bi-lock input-icon"></i>
                                    <input type="password" name="current_password"
                                           id="cur_pass"
                                           class="form-control-custom"
                                           placeholder="Enter your current password">
                                    <span class="toggle-pass"
                                          onclick="togglePassword('cur_pass')">
                                        <i class="bi bi-eye" id="eye-cur_pass"></i>
                                    </span>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label-custom">New Password</label>
                                <div class="input-icon-wrap">
                                    <i class="bi bi-lock-fill input-icon"></i>
                                    <input type="password" name="new_password"
                                           id="new_pass"
                                           class="form-control-custom"
                                           placeholder="Min. 6 characters">
                                    <span class="toggle-pass"
                                          onclick="togglePassword('new_pass')">
                                        <i class="bi bi-eye" id="eye-new_pass"></i>
                                    </span>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label-custom">Confirm New Password</label>
                                <div class="input-icon-wrap">
                                    <i class="bi bi-lock-fill input-icon"></i>
                                    <input type="password" name="confirm_password"
                                           id="con_pass"
                                           class="form-control-custom"
                                           placeholder="Repeat new password">
                                    <span class="toggle-pass"
                                          onclick="togglePassword('con_pass')">
                                        <i class="bi bi-eye" id="eye-con_pass"></i>
                                    </span>
                                </div>
                            </div>

                            <div class="col-12">
                                <button type="submit" name="change_password"
                                        class="btn-auth-submit"
                                        style="max-width:220px;background:var(--primary);">
                                    <i class="bi bi-key me-2"></i> Change Password
                                </button>
                            </div>

                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
function togglePassword(id) {
    const f = document.getElementById(id);
    const i = document.getElementById('eye-' + id);
    if (f.type === 'password') {
        f.type = 'text';
        i.className = 'bi bi-eye-slash';
    } else {
        f.type = 'password';
        i.className = 'bi bi-eye';
    }
}
</script>

<?php include 'includes/footer.php'; ?>