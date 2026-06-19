<?php
$page_title = 'Manage Users';
include 'includes/admin-header.php';

$msg = '';
$err = '';

// ── DELETE USER ──────────────────────────────────────────
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];

    // Cannot delete yourself
    if ($del_id === (int)$_SESSION['user_id']) {
        $err = 'You cannot delete your own account.';
    } else {
        mysqli_query($conn,"DELETE FROM users WHERE id=$del_id");
        $msg = 'User deleted successfully.';
    }
}

// ── TOGGLE ROLE ──────────────────────────────────────────
if (isset($_GET['toggle_role'])) {
    $tog_id = (int)$_GET['toggle_role'];

    if ($tog_id === (int)$_SESSION['user_id']) {
        $err = 'You cannot change your own role.';
    } else {
        $cur = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT role FROM users WHERE id=$tog_id LIMIT 1"
        ));
        if ($cur) {
            $new_role = $cur['role'] === 'admin' ? 'user' : 'admin';
            mysqli_query($conn,
                "UPDATE users SET role='$new_role' WHERE id=$tog_id"
            );
            $msg = 'User role updated to ' . ucfirst($new_role) . '.';
        }
    }
}

// ── VIEW / EDIT USER ─────────────────────────────────────
$view_user       = null;
$user_orders     = null;
$user_order_count= 0;
$user_spent      = 0;

if (isset($_GET['view'])) {
    $view_id   = (int)$_GET['view'];
    $view_user = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT * FROM users WHERE id=$view_id LIMIT 1"
    ));
    if ($view_user) {
        $user_orders = mysqli_query($conn,"
            SELECT * FROM orders
            WHERE user_id = $view_id
            ORDER BY created_at DESC
            LIMIT 5
        ");
        $stats = mysqli_fetch_assoc(mysqli_query($conn,"
            SELECT COUNT(*) as cnt,
                   COALESCE(SUM(total_amount),0) as spent
            FROM orders WHERE user_id=$view_id
        "));
        $user_order_count = $stats['cnt'];
        $user_spent       = $stats['spent'];
    }
}

// ── SEARCH & FILTER ──────────────────────────────────────
$search      = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_role = isset($_GET['role'])   ? trim($_GET['role'])   : '';

$where = "WHERE 1=1";
if ($search !== '') {
    $s = mysqli_real_escape_string($conn, $search);
    $where .= " AND (u.full_name LIKE '%$s%'
                  OR u.email    LIKE '%$s%'
                  OR u.phone    LIKE '%$s%')";
}
if ($filter_role !== '') {
    $r = mysqli_real_escape_string($conn, $filter_role);
    $where .= " AND u.role = '$r'";
}

// ── Fetch users ──────────────────────────────────────────
$users = mysqli_query($conn,"
    SELECT u.*,
           COUNT(o.id)                    AS order_count,
           COALESCE(SUM(o.total_amount),0) AS total_spent
    FROM users u
    LEFT JOIN orders o ON u.id = o.user_id
    $where
    GROUP BY u.id
    ORDER BY u.created_at DESC
");

// Counts
$total_users = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) c FROM users WHERE role='user'"
))['c'];
$total_admins = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) c FROM users WHERE role='admin'"
))['c'];
?>

<div class="admin-page-header">
    <div>
        <h1 class="admin-page-title">Users</h1>
        <p class="admin-page-subtitle">
            <?php echo $total_users + $total_admins; ?> registered accounts
            · <?php echo $total_admins; ?> admin<?php echo $total_admins!=1?'s':''; ?>
            · <?php echo $total_users; ?> customer<?php echo $total_users!=1?'s':''; ?>
        </p>
    </div>
</div>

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

<div class="row g-4">

    <!-- ── USER DETAIL PANEL ── -->
    <?php if ($view_user): ?>
    <div class="col-lg-4">
        <div class="admin-card">
            <div class="admin-card-header">
                <span class="admin-card-title">
                    <i class="bi bi-person-circle text-accent me-2"></i>
                    User Profile
                </span>
                <a href="users.php" class="btn-admin-outline"
                   style="padding:4px 10px;font-size:0.75rem;">
                    Close
                </a>
            </div>
            <div class="admin-card-body">

                <!-- Avatar + Name -->
                <div class="text-center mb-4">
                    <div class="user-detail-avatar">
                        <?php echo strtoupper(substr($view_user['full_name'],0,1)); ?>
                    </div>
                    <h5 class="mt-3 mb-1" style="font-family:var(--font-display);
                                                  font-weight:700;">
                        <?php echo htmlspecialchars($view_user['full_name']); ?>
                    </h5>
                    <span class="status-badge <?php echo $view_user['role']==='admin'?'status-processing':'status-delivered'; ?>">
                        <i class="bi bi-<?php echo $view_user['role']==='admin'?'shield-check':'person'; ?> me-1"></i>
                        <?php echo ucfirst($view_user['role']); ?>
                    </span>
                </div>

                <!-- Stats Row -->
                <div class="user-stat-row mb-4">
                    <div class="user-stat-box">
                        <div class="user-stat-num">
                            <?php echo $user_order_count; ?>
                        </div>
                        <div class="user-stat-label">Orders</div>
                    </div>
                    <div class="user-stat-box">
                        <div class="user-stat-num">
                            Rs.<?php echo number_format($user_spent); ?>
                        </div>
                        <div class="user-stat-label">Total Spent</div>
                    </div>
                </div>

                <!-- Contact Info -->
                <div class="user-info-list mb-4">
                    <div class="user-info-item">
                        <i class="bi bi-envelope"></i>
                        <span><?php echo htmlspecialchars($view_user['email']); ?></span>
                    </div>
                    <?php if ($view_user['phone']): ?>
                    <div class="user-info-item">
                        <i class="bi bi-telephone"></i>
                        <span><?php echo htmlspecialchars($view_user['phone']); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($view_user['address']): ?>
                    <div class="user-info-item">
                        <i class="bi bi-geo-alt"></i>
                        <span><?php echo htmlspecialchars($view_user['address']); ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="user-info-item">
                        <i class="bi bi-calendar3"></i>
                        <span>
                            Joined <?php echo date('d M Y',
                                strtotime($view_user['created_at'])); ?>
                        </span>
                    </div>
                </div>

                <!-- Recent Orders -->
                <?php if (mysqli_num_rows($user_orders) > 0): ?>
                <div class="admin-form-label mb-2">Recent Orders</div>
                <?php while ($uo = mysqli_fetch_assoc($user_orders)): ?>
                <div class="d-flex justify-content-between align-items-center
                            mb-2 p-2"
                     style="background:#f8fafc;border-radius:8px;
                            font-size:0.82rem;">
                    <div>
                        <span style="font-weight:700;color:var(--accent);">
                            #<?php echo str_pad($uo['id'],5,'0',STR_PAD_LEFT); ?>
                        </span>
                        <span style="color:var(--text-muted);margin-left:6px;">
                            <?php echo date('d M Y',
                                strtotime($uo['created_at'])); ?>
                        </span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span style="font-weight:700;">
                            Rs. <?php echo number_format($uo['total_amount']); ?>
                        </span>
                        <span class="status-badge status-<?php echo $uo['status']; ?>">
                            <?php echo ucfirst($uo['status']); ?>
                        </span>
                    </div>
                </div>
                <?php endwhile; ?>
                <?php endif; ?>

                <!-- Actions -->
                <div class="d-flex gap-2 mt-4 flex-wrap">
                    <?php if ($view_user['id'] != $_SESSION['user_id']): ?>
                    <a href="users.php?toggle_role=<?php echo $view_user['id']; ?>&view=<?php echo $view_user['id']; ?>"
                       class="btn-admin-outline flex-fill text-center"
                       onclick="return confirm('Change this user\'s role?')">
                        <i class="bi bi-arrow-repeat me-1"></i>
                        Make <?php echo $view_user['role']==='admin'?'User':'Admin'; ?>
                    </a>
                    <a href="users.php?delete=<?php echo $view_user['id']; ?>"
                       class="btn-admin-danger"
                       onclick="return confirm('Permanently delete this user and all their data?')">
                        <i class="bi bi-trash"></i>
                    </a>
                    <?php else: ?>
                    <div class="admin-alert warning w-100"
                         style="font-size:0.8rem;padding:8px 12px;margin:0;">
                        <i class="bi bi-info-circle me-1"></i>
                        This is your own account.
                    </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- ── USERS TABLE ── -->
    <div class="col-lg-<?php echo $view_user ? '8' : '12'; ?>">
        <div class="admin-card">
            <div class="admin-card-header">
                <span class="admin-card-title">
                    <i class="bi bi-people text-accent me-2"></i>
                    All Users
                    <span style="font-weight:400;font-size:0.82rem;
                                 color:var(--text-muted);">
                        (<?php echo mysqli_num_rows($users); ?>)
                    </span>
                </span>

                <!-- Search + Role Filter -->
                <form method="GET" class="admin-search-bar">
                    <input type="text" name="search"
                           class="admin-search-input"
                           placeholder="Search name, email, phone…"
                           value="<?php echo htmlspecialchars($search); ?>">
                    <select name="role" class="admin-form-control"
                            style="width:auto;padding:8px 12px;
                                   font-size:0.85rem;"
                            onchange="this.form.submit()">
                        <option value="">All Roles</option>
                        <option value="user"
                            <?php echo $filter_role==='user'?'selected':''; ?>>
                            Customers
                        </option>
                        <option value="admin"
                            <?php echo $filter_role==='admin'?'selected':''; ?>>
                            Admins
                        </option>
                    </select>
                    <button class="btn-admin-secondary" type="submit"
                            style="padding:8px 14px;">
                        Search
                    </button>
                    <?php if ($search || $filter_role): ?>
                        <a href="users.php" class="btn-admin-outline"
                           style="padding:8px 12px;">Clear</a>
                    <?php endif; ?>
                </form>
            </div>

            <div style="overflow-x:auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Role</th>
                            <th>Orders</th>
                            <th>Spent</th>
                            <th>Joined</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (mysqli_num_rows($users) === 0): ?>
                        <tr>
                            <td colspan="8"
                                style="text-align:center;padding:40px;
                                       color:var(--text-muted);">
                                No users found.
                            </td>
                        </tr>
                    <?php endif; ?>

                    <?php while ($u = mysqli_fetch_assoc($users)): ?>
                    <tr class="<?php echo isset($_GET['view']) &&
                        $_GET['view'] == $u['id'] ? 'highlighted-row' : ''; ?>">

                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="user-avatar-sm"
                                     style="<?php echo $u['role']==='admin'
                                        ? 'background:#1d4ed8;' : ''; ?>">
                                    <?php echo strtoupper(
                                        substr($u['full_name'],0,1)
                                    ); ?>
                                </div>
                                <div style="font-size:0.88rem;font-weight:600;">
                                    <?php echo htmlspecialchars($u['full_name']); ?>
                                    <?php if ($u['id'] == $_SESSION['user_id']): ?>
                                        <span style="font-size:0.7rem;
                                                     color:var(--accent);
                                                     font-weight:700;">
                                            (You)
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>

                        <td style="font-size:0.82rem;color:var(--text-muted);">
                            <?php echo htmlspecialchars($u['email']); ?>
                        </td>

                        <td style="font-size:0.82rem;">
                            <?php echo htmlspecialchars($u['phone'] ?? '—'); ?>
                        </td>

                        <td>
                            <span class="status-badge
                                <?php echo $u['role']==='admin'
                                    ? 'status-processing' : 'status-delivered'; ?>">
                                <?php echo ucfirst($u['role']); ?>
                            </span>
                        </td>

                        <td style="font-weight:700;text-align:center;">
                            <?php echo $u['order_count']; ?>
                        </td>

                        <td style="font-weight:700;font-size:0.85rem;">
                            Rs. <?php echo number_format($u['total_spent']); ?>
                        </td>

                        <td style="font-size:0.78rem;color:var(--text-muted);">
                            <?php echo date('d M Y',
                                strtotime($u['created_at'])); ?>
                        </td>

                        <td>
                            <a href="users.php?view=<?php echo $u['id']; ?>"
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