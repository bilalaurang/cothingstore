<?php
include 'includes/config.php';

// Get product ID
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: products.php');
    exit;
}

// Fetch product with category
$result = mysqli_query($conn,"
    SELECT p.*, c.name as cat_name, c.slug as cat_slug
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.id = $id
    LIMIT 1
");

if (mysqli_num_rows($result) === 0) {
    header('Location: products.php');
    exit;
}

$p = mysqli_fetch_assoc($result);
$page_title = $p['name'];

// Handle add-to-cart from this page
$cart_msg = '';
$cart_err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['redirect_after_login'] = "product.php?id=$id";
        header('Location: login.php');
        exit;
    }
    $qty = max(1, (int)$_POST['quantity']);
    $uid = (int)$_SESSION['user_id'];

    // Check if already in cart
    $exists = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT id, quantity FROM cart WHERE user_id=$uid AND product_id=$id"
    ));
    if ($exists) {
        $new_qty = $exists['quantity'] + $qty;
        mysqli_query($conn,"UPDATE cart SET quantity=$new_qty WHERE id={$exists['id']}");
    } else {
        mysqli_query($conn,"INSERT INTO cart (user_id,product_id,quantity) VALUES ($uid,$id,$qty)");
    }
    $cart_msg = 'Item added to your cart!';
}

// Fetch related products (same category, different product)
$related = mysqli_query($conn,"
    SELECT p.*, c.name as cat_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.category_id = {$p['category_id']} AND p.id != $id
    LIMIT 4
");

// Discount %
$discount = $p['sale_price']
    ? round((($p['price'] - $p['sale_price']) / $p['price']) * 100)
    : 0;
?>
<?php include 'includes/header.php'; ?>

<!-- BREADCRUMB -->
<div class="page-header">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-2">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item">
                    <a href="products.php?category=<?php echo urlencode($p['cat_slug'] ?? ''); ?>">
                        <?php echo htmlspecialchars($p['cat_name'] ?? 'Products'); ?>
                    </a>
                </li>
                <li class="breadcrumb-item active"><?php echo htmlspecialchars($p['name']); ?></li>
            </ol>
        </nav>
    </div>
</div>

<div class="container py-5">

    <!-- Alert -->
    <?php if ($cart_msg): ?>
        <div class="alert alert-success d-flex align-items-center gap-2 mb-4">
            <i class="bi bi-check-circle-fill"></i> <?php echo $cart_msg; ?>
            <a href="cart.php" class="ms-2 fw-bold">View Cart →</a>
        </div>
    <?php endif; ?>

    <!-- ═══ PRODUCT DETAIL ROW ═══ -->
    <div class="row g-5 align-items-start">

        <!-- Image Column -->
        <div class="col-lg-5">
            <div class="product-detail-img-wrap">
                <?php if ($p['image'] && file_exists('uploads/'.$p['image'])): ?>
                    <img src="uploads/<?php echo htmlspecialchars($p['image']); ?>"
                         alt="<?php echo htmlspecialchars($p['name']); ?>"
                         class="product-detail-img">
                <?php else: ?>
                    <div class="product-detail-placeholder">
                        <i class="bi bi-image"></i>
                        <p>No Image Available</p>
                    </div>
                <?php endif; ?>

                <?php if ($discount > 0): ?>
                    <div class="detail-badge"><?php echo $discount; ?>% OFF</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Info Column -->
        <div class="col-lg-7">

            <!-- Category & Name -->
            <div class="detail-category">
                <a href="products.php?category=<?php echo urlencode($p['cat_slug'] ?? ''); ?>">
                    <?php echo htmlspecialchars($p['cat_name'] ?? 'Uncategorized'); ?>
                </a>
            </div>

            <h1 class="detail-title"><?php echo htmlspecialchars($p['name']); ?></h1>

            <!-- Rating (visual only for now) -->
            <div class="detail-rating mb-3">
                <i class="bi bi-star-fill"></i>
                <i class="bi bi-star-fill"></i>
                <i class="bi bi-star-fill"></i>
                <i class="bi bi-star-fill"></i>
                <i class="bi bi-star-half"></i>
                <span class="ms-2 text-muted small">(4.5 / 5.0) · 24 reviews</span>
            </div>

            <!-- Price -->
            <div class="detail-price-wrap mb-4">
                <span class="detail-price-current">
                    Rs. <?php echo number_format($p['sale_price'] ?? $p['price']); ?>
                </span>
                <?php if ($p['sale_price']): ?>
                    <span class="detail-price-original">
                        Rs. <?php echo number_format($p['price']); ?>
                    </span>
                    <span class="detail-save-badge">Save <?php echo $discount; ?>%</span>
                <?php endif; ?>
            </div>

            <!-- Description -->
            <div class="detail-description mb-4">
                <p><?php echo nl2br(htmlspecialchars($p['description'] ?? 'No description available.')); ?></p>
            </div>

            <!-- Stock Status -->
            <div class="mb-4">
                <?php if ($p['stock'] > 10): ?>
                    <span class="stock-badge in-stock">
                        <i class="bi bi-check-circle me-1"></i> In Stock (<?php echo $p['stock']; ?> available)
                    </span>
                <?php elseif ($p['stock'] > 0): ?>
                    <span class="stock-badge low-stock">
                        <i class="bi bi-exclamation-triangle me-1"></i> Only <?php echo $p['stock']; ?> left!
                    </span>
                <?php else: ?>
                    <span class="stock-badge no-stock">
                        <i class="bi bi-x-circle me-1"></i> Out of Stock
                    </span>
                <?php endif; ?>
            </div>

            <!-- Add to Cart Form -->
            <?php if ($p['stock'] > 0): ?>
            <form method="POST" class="detail-cart-form">
                <div class="qty-wrap mb-4">
                    <label class="form-label-custom">Quantity</label>
                    <div class="qty-control">
                        <button type="button" class="qty-btn" onclick="changeQty(-1)">−</button>
                        <input type="number" name="quantity" id="qtyInput"
                               value="1" min="1" max="<?php echo $p['stock']; ?>"
                               class="qty-input">
                        <button type="button" class="qty-btn" onclick="changeQty(1)">+</button>
                    </div>
                </div>

                <div class="d-flex gap-3 flex-wrap">
                    <button type="submit" name="add_to_cart" class="btn-detail-cart">
                        <i class="bi bi-bag-plus me-2"></i> Add to Cart
                    </button>
                    <a href="cart.php" class="btn-detail-outline">
                        <i class="bi bi-bag me-2"></i> View Cart
                    </a>
                </div>
            </form>
            <?php else: ?>
                <button class="btn-detail-cart" disabled style="opacity:.5;cursor:not-allowed;">
                    <i class="bi bi-x-circle me-2"></i> Out of Stock
                </button>
            <?php endif; ?>

            <!-- Delivery Info -->
            <div class="delivery-info mt-4">
                <div class="delivery-item">
                    <i class="bi bi-truck text-accent"></i>
                    <div>
                        <strong>Free Delivery</strong>
                        <span>On orders above Rs. 2000</span>
                    </div>
                </div>
                <div class="delivery-item">
                    <i class="bi bi-arrow-counterclockwise text-accent"></i>
                    <div>
                        <strong>Easy Returns</strong>
                        <span>7-day hassle-free returns</span>
                    </div>
                </div>
                <div class="delivery-item">
                    <i class="bi bi-shield-check text-accent"></i>
                    <div>
                        <strong>Genuine Product</strong>
                        <span>100% authentic quality</span>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- ═══ RELATED PRODUCTS ═══ -->
    <?php if (mysqli_num_rows($related) > 0): ?>
    <div class="mt-5 pt-4">
        <h3 class="section-title mb-1">You May Also Like</h3>
        <div class="section-divider mb-4"></div>

        <div class="row g-3">
            <?php while ($r = mysqli_fetch_assoc($related)): ?>
            <div class="col-6 col-md-3">
                <div class="product-card">
                    <div class="product-img-wrap">
                        <?php if ($r['image'] && file_exists('uploads/'.$r['image'])): ?>
                            <img src="uploads/<?php echo htmlspecialchars($r['image']); ?>"
                                 alt="<?php echo htmlspecialchars($r['name']); ?>">
                        <?php else: ?>
                            <div class="product-img-placeholder">
                                <i class="bi bi-image"></i>
                                <p>No Image</p>
                            </div>
                        <?php endif; ?>
                        <?php if ($r['sale_price']): ?>
                            <span class="product-badge">Sale</span>
                        <?php endif; ?>
                    </div>
                    <div class="product-body">
                        <div class="product-category"><?php echo htmlspecialchars($r['cat_name']); ?></div>
                        <div class="product-name"><?php echo htmlspecialchars($r['name']); ?></div>
                        <div class="product-price">
                            <span class="price-current">
                                Rs. <?php echo number_format($r['sale_price'] ?? $r['price']); ?>
                            </span>
                            <?php if ($r['sale_price']): ?>
                                <span class="price-original">Rs. <?php echo number_format($r['price']); ?></span>
                            <?php endif; ?>
                        </div>
                        <a href="product.php?id=<?php echo $r['id']; ?>"
                           class="btn-add-cart d-block text-center">
                            View Details
                        </a>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
    <?php endif; ?>

</div>

<script>
function changeQty(delta) {
    const input = document.getElementById('qtyInput');
    const max   = parseInt(input.max);
    let val = parseInt(input.value) + delta;
    if (val < 1)   val = 1;
    if (val > max) val = max;
    input.value = val;
}
</script>

<?php include 'includes/footer.php'; ?>