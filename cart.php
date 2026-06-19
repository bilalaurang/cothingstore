<?php
include 'includes/config.php';
$page_title = 'My Cart';

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_after_login'] = 'cart.php';
    header('Location: login.php');
    exit;
}

$uid = (int)$_SESSION['user_id'];
$msg = '';
$err = '';

// ── Handle Actions ──────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    $action = $_POST['action'];

    // ADD to cart
    if ($action === 'add' && isset($_POST['product_id'])) {
        $pid = (int)$_POST['product_id'];
        $qty = isset($_POST['quantity']) ? max(1,(int)$_POST['quantity']) : 1;

        $prod = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT id, stock FROM products WHERE id = $pid LIMIT 1"
        ));

        if (!$prod) {
            $err = 'Product not found.';
        } elseif ($prod['stock'] < 1) {
            $err = 'This product is out of stock.';
        } else {
            $exists = mysqli_fetch_assoc(mysqli_query($conn,
                "SELECT id, quantity FROM cart
                 WHERE user_id=$uid AND product_id=$pid"
            ));
            if ($exists) {
                $new_qty = min($exists['quantity'] + $qty, $prod['stock']);
                mysqli_query($conn,
                    "UPDATE cart SET quantity=$new_qty
                     WHERE id={$exists['id']}"
                );
            } else {
                mysqli_query($conn,
                    "INSERT INTO cart (user_id, product_id, quantity)
                     VALUES ($uid, $pid, $qty)"
                );
            }
            $msg = 'Item added to cart!';
        }
    }

    // UPDATE quantity
    if ($action === 'update' && isset($_POST['cart_id'], $_POST['quantity'])) {
        $cart_id = (int)$_POST['cart_id'];
        $qty     = max(1,(int)$_POST['quantity']);

        $stock_row = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT p.stock FROM cart c
             JOIN products p ON c.product_id = p.id
             WHERE c.id=$cart_id AND c.user_id=$uid"
        ));
        if ($stock_row) {
            $qty = min($qty, $stock_row['stock']);
            mysqli_query($conn,
                "UPDATE cart SET quantity=$qty
                 WHERE id=$cart_id AND user_id=$uid"
            );
            $msg = 'Cart updated.';
        }
    }

    // REMOVE item
    if ($action === 'remove' && isset($_POST['cart_id'])) {
        $cart_id = (int)$_POST['cart_id'];
        mysqli_query($conn,
            "DELETE FROM cart WHERE id=$cart_id AND user_id=$uid"
        );
        $msg = 'Item removed from cart.';
    }

    // CLEAR cart
    if ($action === 'clear') {
        mysqli_query($conn, "DELETE FROM cart WHERE user_id=$uid");
        $msg = 'Cart cleared.';
    }

    $_SESSION['cart_msg'] = $msg;
    $_SESSION['cart_err'] = $err;
    header('Location: cart.php');
    exit;
}

// Flash messages
if (isset($_SESSION['cart_msg'])) {
    $msg = $_SESSION['cart_msg'];
    unset($_SESSION['cart_msg']);
}
if (isset($_SESSION['cart_err'])) {
    $err = $_SESSION['cart_err'];
    unset($_SESSION['cart_err']);
}

// ── Fetch cart items ─────────────────────────────────────
$cart_result = mysqli_query($conn,"
    SELECT c.id as cart_id, c.quantity,
           p.id as product_id, p.name, p.price, p.sale_price,
           p.image, p.stock,
           cat.name as cat_name
    FROM cart c
    JOIN products p ON c.product_id = p.id
    LEFT JOIN categories cat ON p.category_id = cat.id
    WHERE c.user_id = $uid
    ORDER BY c.id DESC
");

// ── Calculate totals ─────────────────────────────────────
$subtotal    = 0;
$total_items = 0;
$cart_rows   = [];

while ($row = mysqli_fetch_assoc($cart_result)) {
    $row['unit_price'] = $row['sale_price'] ?? $row['price'];
    $row['line_total'] = $row['unit_price'] * $row['quantity'];
    $subtotal         += $row['line_total'];
    $total_items      += $row['quantity'];
    $cart_rows[]       = $row;
}

$shipping    = ($subtotal > 0 && $subtotal < 2000) ? 200 : 0;
$grand_total = $subtotal + $shipping;

// Upload path
$upload_dir = __DIR__ . '/uploads/';
?>
<?php include 'includes/header.php'; ?>

<!-- PAGE HEADER -->
<div class="page-header">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-2">
                <li class="breadcrumb-item">
                    <a href="<?php echo SITE_URL; ?>/index.php">Home</a>
                </li>
                <li class="breadcrumb-item active">My Cart</li>
            </ol>
        </nav>
        <h1 class="page-header-title">
            <i class="bi bi-bag me-2"></i> Shopping Cart
        </h1>
        <p class="page-header-sub">
            <?php echo $total_items; ?> item<?php echo $total_items != 1 ? 's' : ''; ?> in your cart
        </p>
    </div>
</div>

<div class="container py-5">

    <!-- Flash Messages -->
    <?php if ($msg): ?>
        <div class="alert alert-success d-flex align-items-center gap-2 mb-4">
            <i class="bi bi-check-circle-fill"></i>
            <?php echo htmlspecialchars($msg); ?>
        </div>
    <?php endif; ?>
    <?php if ($err): ?>
        <div class="alert alert-danger d-flex align-items-center gap-2 mb-4">
            <i class="bi bi-exclamation-circle-fill"></i>
            <?php echo htmlspecialchars($err); ?>
        </div>
    <?php endif; ?>

    <?php if (empty($cart_rows)): ?>
    <!-- ═══ EMPTY CART ═══ -->
    <div class="empty-cart-wrap text-center py-5">
        <div style="font-size:5rem;color:#ddd;margin-bottom:20px;">
            <i class="bi bi-bag-x"></i>
        </div>
        <h3 style="font-family:var(--font-display);font-size:1.7rem;
                   color:var(--text-dark);margin-bottom:10px;">
            Your Cart is Empty
        </h3>
        <p style="color:var(--text-muted);font-size:0.95rem;
                  line-height:1.8;margin-bottom:24px;">
            Looks like you haven't added anything yet.<br>
            Start shopping and find something you love!
        </p>
        <a href="<?php echo SITE_URL; ?>/products.php"
           class="btn-hero-primary">
            <i class="bi bi-grid me-2"></i> Browse Products
        </a>
    </div>

    <?php else: ?>
    <!-- ═══ CART CONTENT ═══ -->
    <div class="row g-4 align-items-start">

        <!-- LEFT: Cart Items -->
        <div class="col-lg-8">

            <!-- Cart Header Bar -->
            <div class="cart-header-bar">
                <span>
                    <strong><?php echo count($cart_rows); ?></strong>
                    Product<?php echo count($cart_rows) != 1 ? 's' : ''; ?>
                    in your cart
                </span>
                <form method="POST" style="margin:0;">
                    <input type="hidden" name="action" value="clear">
                    <button type="submit"
                            class="btn-clear-cart"
                            onclick="return confirm('Clear your entire cart?')">
                        <i class="bi bi-trash me-1"></i> Clear Cart
                    </button>
                </form>
            </div>

            <!-- Cart Items List -->
            <div class="cart-items-list">
                <?php foreach ($cart_rows as $item): ?>
                <div class="cart-item">

                    <!-- Product Image -->
                    <div class="cart-item-img">
                        <?php
                        $img_path = $upload_dir . ($item['image'] ?? '');
                        if (!empty($item['image']) && file_exists($img_path)):
                        ?>
                            <img src="<?php echo SITE_URL; ?>/uploads/<?php echo htmlspecialchars($item['image']); ?>"
                                 alt="<?php echo htmlspecialchars($item['name']); ?>">
                        <?php else: ?>
                            <div class="cart-img-placeholder">
                                <i class="bi bi-image"></i>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Product Info -->
                    <div class="cart-item-info">
                        <div class="cart-item-cat">
                            <?php echo htmlspecialchars($item['cat_name'] ?? ''); ?>
                        </div>
                        <div class="cart-item-name">
                            <a href="<?php echo SITE_URL; ?>/product.php?id=<?php echo $item['product_id']; ?>">
                                <?php echo htmlspecialchars($item['name']); ?>
                            </a>
                        </div>
                        <div class="cart-item-unit-price">
                            Rs. <?php echo number_format($item['unit_price']); ?> each
                        </div>
                        <?php if ($item['stock'] <= 5): ?>
                            <div class="stock-warning">
                                <i class="bi bi-exclamation-triangle me-1"></i>
                                Only <?php echo $item['stock']; ?> left
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Quantity Control -->
                    <div class="cart-item-qty">
                        <form method="POST" class="qty-update-form">
                            <input type="hidden" name="action"  value="update">
                            <input type="hidden" name="cart_id" value="<?php echo $item['cart_id']; ?>">
                            <div class="qty-control">
                                <button type="button" class="qty-btn"
                                        onclick="cartQty(this, -1, <?php echo $item['stock']; ?>)">
                                    −
                                </button>
                                <input type="number"
                                       name="quantity"
                                       value="<?php echo $item['quantity']; ?>"
                                       min="1"
                                       max="<?php echo $item['stock']; ?>"
                                       class="qty-input cart-qty-input"
                                       onchange="this.closest('form').submit()">
                                <button type="button" class="qty-btn"
                                        onclick="cartQty(this, 1, <?php echo $item['stock']; ?>)">
                                    +
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Line Total -->
                    <div class="cart-item-total">
                        Rs. <?php echo number_format($item['line_total']); ?>
                    </div>

                    <!-- Remove Button -->
                    <div class="cart-item-remove">
                        <form method="POST" style="margin:0;">
                            <input type="hidden" name="action"  value="remove">
                            <input type="hidden" name="cart_id" value="<?php echo $item['cart_id']; ?>">
                            <button type="submit" class="btn-remove-item"
                                    title="Remove item">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </form>
                    </div>

                </div>
                <?php endforeach; ?>
            </div>

            <!-- Continue Shopping -->
            <div class="mt-3">
                <a href="<?php echo SITE_URL; ?>/products.php"
                   class="btn-continue-shopping">
                    <i class="bi bi-arrow-left me-2"></i>
                    Continue Shopping
                </a>
            </div>

        </div>

        <!-- RIGHT: Order Summary -->
        <div class="col-lg-4">
            <div class="order-summary-card">

                <h5 class="summary-title">
                    <i class="bi bi-receipt me-2"></i>
                    Order Summary
                </h5>

                <!-- Summary Lines -->
                <div class="summary-lines">
                    <div class="summary-line">
                        <span>
                            Subtotal
                            (<?php echo $total_items; ?> item<?php echo $total_items != 1 ? 's' : ''; ?>)
                        </span>
                        <span>Rs. <?php echo number_format($subtotal); ?></span>
                    </div>
                    <div class="summary-line">
                        <span>
                            Shipping
                            <?php if ($shipping === 0 && $subtotal > 0): ?>
                                <span class="free-badge">FREE</span>
                            <?php endif; ?>
                        </span>
                        <span>
                            <?php echo $shipping > 0
                                ? 'Rs. ' . number_format($shipping)
                                : '—'; ?>
                        </span>
                    </div>
                    <?php if ($shipping > 0): ?>
                    <div class="free-shipping-note">
                        <i class="bi bi-truck me-1"></i>
                        Add Rs. <?php echo number_format(2000 - $subtotal); ?>
                        more for free shipping
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Grand Total -->
                <div class="summary-total">
                    <span>Total</span>
                    <span>Rs. <?php echo number_format($grand_total); ?></span>
                </div>

                <!-- Promo Code -->
                <div class="promo-input-wrap">
                    <input type="text"
                           class="form-control"
                           placeholder="Promo code (e.g. WELCOME20)"
                           id="promoInput">
                    <button class="btn btn-outline-secondary btn-sm"
                            onclick="applyPromo()">
                        Apply
                    </button>
                </div>

                <!-- ══ PAYMENT METHOD SELECTION ══ -->
                <div class="cart-payment-section">
                    <div class="cart-payment-title">
                        <i class="bi bi-credit-card-fill me-2 text-accent"></i>
                        Select Payment Method
                    </div>

                    <div class="cart-payment-options">

                        <label class="cart-pay-option selected" id="pay-cod">
                            <input type="radio" name="cart_payment"
                                   value="Cash on Delivery"
                                   checked
                                   onchange="selectCartPayment(this,'pay-cod')">
                            <span class="cart-pay-icon">💵</span>
                            <span class="cart-pay-label">Cash on Delivery</span>
                            <i class="bi bi-check-circle-fill cart-pay-check"></i>
                        </label>

                        <label class="cart-pay-option" id="pay-jazz">
                            <input type="radio" name="cart_payment"
                                   value="JazzCash"
                                   onchange="selectCartPayment(this,'pay-jazz')">
                            <span class="cart-pay-icon">📱</span>
                            <span class="cart-pay-label">JazzCash</span>
                            <i class="bi bi-check-circle-fill cart-pay-check"></i>
                        </label>

                        <label class="cart-pay-option" id="pay-easy">
                            <input type="radio" name="cart_payment"
                                   value="EasyPaisa"
                                   onchange="selectCartPayment(this,'pay-easy')">
                            <span class="cart-pay-icon">💳</span>
                            <span class="cart-pay-label">EasyPaisa</span>
                            <i class="bi bi-check-circle-fill cart-pay-check"></i>
                        </label>

                    </div>
                </div>

                <!-- Checkout Button -->
                <a href="<?php echo SITE_URL; ?>/checkout.php"
                   class="btn-checkout-now"
                   id="checkoutBtn">
                    <i class="bi bi-lock me-2"></i>
                    Proceed to Checkout
                </a>

                <!-- Security Info -->
                <div class="security-note mt-3">
                    <i class="bi bi-shield-check text-accent"></i>
                    <span>
                        Secure &amp; encrypted checkout.
                        Your data is safe.
                    </span>
                </div>

            </div>
        </div>

    </div>
    <?php endif; ?>

</div>

<script>
// Quantity +/- on cart page
function cartQty(btn, delta, maxStock) {
    const form  = btn.closest('.qty-update-form');
    const input = form.querySelector('.cart-qty-input');
    let val = parseInt(input.value) + delta;
    if (val < 1)        val = 1;
    if (val > maxStock) val = maxStock;
    input.value = val;
    form.submit();
}

// Payment option selector in cart
function selectCartPayment(radio, labelId) {
    // Remove selected from all
    document.querySelectorAll('.cart-pay-option').forEach(el => {
        el.classList.remove('selected');
    });
    // Add selected to clicked
    document.getElementById(labelId).classList.add('selected');
}

// Promo code (UI only for now)
function applyPromo() {
    const code = document.getElementById('promoInput').value.trim();
    if (code === '') {
        alert('Please enter a promo code.');
        return;
    }
    if (code.toUpperCase() === 'WELCOME20') {
        alert('Promo code WELCOME20 applied! 20% discount will be applied at checkout.');
    } else {
        alert('Invalid promo code. Please try again.');
    }
}
</script>

<?php include 'includes/footer.php'; ?>