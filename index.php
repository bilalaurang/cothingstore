<?php
include 'includes/config.php';
$page_title = 'Home';

// Fetch featured products
$featured = mysqli_query($conn, "
    SELECT p.*, c.name as cat_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.is_featured = 1 
    ORDER BY p.created_at DESC 
    LIMIT 6
");

// Fetch categories with product count
$categories = mysqli_query($conn, "
    SELECT c.*, COUNT(p.id) as product_count 
    FROM categories c 
    LEFT JOIN products p ON c.id = p.category_id 
    GROUP BY c.id
");
?>
<?php include 'includes/header.php'; ?>

<!-- ======================== HERO SECTION ======================== -->
<section class="hero-section">
    <div class="container position-relative">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <div class="hero-badge"><i class="bi bi-stars me-1"></i> New Season Collection</div>
                <h1 class="hero-title">
                    Wear Your
                    <span class="highlight">Confidence</span>
                </h1>
                <p class="hero-subtitle">Discover the latest trends in fashion. Quality clothing for men, women and kids — delivered across Pakistan.</p>
                <div class="hero-btns">
                    <a href="products.php" class="btn-hero-primary">
                        Shop Now <i class="bi bi-arrow-right ms-2"></i>
                    </a>
                    <a href="products.php?category=women" class="btn-hero-outline">
                        Women's Collection
                    </a>
                </div>
                <div class="hero-stats">
                    <div>
                        <div class="hero-stat-num">500+</div>
                        <div class="hero-stat-label">Products</div>
                    </div>
                    <div>
                        <div class="hero-stat-num">10K+</div>
                        <div class="hero-stat-label">Happy Customers</div>
                    </div>
                    <div>
                        <div class="hero-stat-num">4.9★</div>
                        <div class="hero-stat-label">Avg. Rating</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="hero-image-side">
                    <div class="hero-img-placeholder">
                        <i class="bi bi-bag-heart"></i>
                        <p>Style Collection</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ======================== FEATURES STRIP ======================== -->
<section class="features-strip">
    <div class="container">
        <div class="row g-3">
            <div class="col-6 col-md-3">
                <div class="feature-item">
                    <i class="bi bi-truck feature-icon"></i>
                    <div>
                        <div class="feature-title">Free Delivery</div>
                        <div class="feature-desc">On orders over Rs. 2000</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="feature-item">
                    <i class="bi bi-arrow-counterclockwise feature-icon"></i>
                    <div>
                        <div class="feature-title">Easy Returns</div>
                        <div class="feature-desc">7-day return policy</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="feature-item">
                    <i class="bi bi-shield-check feature-icon"></i>
                    <div>
                        <div class="feature-title">Secure Payment</div>
                        <div class="feature-desc">100% safe checkout</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="feature-item">
                    <i class="bi bi-headset feature-icon"></i>
                    <div>
                        <div class="feature-title">24/7 Support</div>
                        <div class="feature-desc">Always here for you</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ======================== CATEGORIES ======================== -->
<section class="py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <h2 class="section-title">Shop by Category</h2>
                <div class="section-divider"></div>
            </div>
            <a href="products.php" class="text-accent fw-600 small">View All →</a>
        </div>

        <?php
        $cat_icons = ['men' => 'bi-person', 'women' => 'bi-person-dress', 'kids' => 'bi-stars', 'accessories' => 'bi-bag'];
        $cat_colors = ['men' => '#3b82f6', 'women' => '#ec4899', 'kids' => '#f59e0b', 'accessories' => '#10b981'];
        ?>

        <div class="row g-3">
            <?php
            mysqli_data_seek($categories, 0);
            while ($cat = mysqli_fetch_assoc($categories)):
                $icon = $cat_icons[$cat['slug']] ?? 'bi-tag';
                $color = $cat_colors[$cat['slug']] ?? '#666';
            ?>
            <div class="col-6 col-md-3">
                <a href="products.php?category=<?php echo $cat['slug']; ?>" class="text-decoration-none">
                    <div class="category-card">
                        <span class="category-icon" style="color:<?php echo $color; ?>">
                            <i class="bi <?php echo $icon; ?>"></i>
                        </span>
                        <h6><?php echo htmlspecialchars($cat['name']); ?></h6>
                        <small><?php echo $cat['product_count']; ?> Products</small>
                    </div>
                </a>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</section>

<!-- ======================== FEATURED PRODUCTS ======================== -->
<section class="py-5 bg-white">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <h2 class="section-title">Featured Products</h2>
                <p class="section-subtitle">Handpicked favourites just for you</p>
                <div class="section-divider"></div>
            </div>
            <a href="products.php" class="text-accent fw-600 small">View All →</a>
        </div>

        <div class="row g-3">
            <?php while ($product = mysqli_fetch_assoc($featured)): ?>
            <div class="col-6 col-md-4 col-lg-4">
                <div class="product-card">
                    <!-- Product Image -->
                    <div class="product-img-wrap">
                        <?php if ($product['image'] && file_exists('uploads/'.$product['image'])): ?>
                            <img src="uploads/<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                        <?php else: ?>
                            <div class="product-img-placeholder">
                                <i class="bi bi-image"></i>
                                <p>No Image</p>
                            </div>
                        <?php endif; ?>

                        <?php if ($product['sale_price']): ?>
                            <span class="product-badge">Sale</span>
                        <?php endif; ?>

                        <div class="product-actions">
                            <a href="product.php?id=<?php echo $product['id']; ?>" class="action-btn" title="View Details">
                                <i class="bi bi-eye"></i>
                            </a>
                        </div>
                    </div>

                    <!-- Product Info -->
                    <div class="product-body">
                        <div class="product-category"><?php echo htmlspecialchars($product['cat_name'] ?? 'Uncategorized'); ?></div>
                        <div class="product-name"><?php echo htmlspecialchars($product['name']); ?></div>

                        <div class="product-price">
                            <span class="price-current">
                                Rs. <?php echo number_format($product['sale_price'] ?? $product['price']); ?>
                            </span>
                            <?php if ($product['sale_price']): ?>
                                <span class="price-original">Rs. <?php echo number_format($product['price']); ?></span>
                            <?php endif; ?>
                        </div>

                        <?php if (isset($_SESSION['user_id'])): ?>
                            <form method="POST" action="cart.php">
                                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                <input type="hidden" name="action" value="add">
                                <button type="submit" class="btn-add-cart" onclick="showCartFeedback(this)">
                                    <i class="bi bi-bag-plus me-1"></i> Add to Cart
                                </button>
                            </form>
                        <?php else: ?>
                            <a href="login.php" class="btn-add-cart d-block text-center">
                                <i class="bi bi-bag-plus me-1"></i> Add to Cart
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</section>

<!-- ======================== PROMO BANNER ======================== -->
<section class="py-5">
    <div class="container">
        <div class="promo-banner">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <div class="hero-badge mb-3"><i class="bi bi-lightning-charge me-1"></i> Limited Offer</div>
                    <h2 style="font-family:var(--font-display); font-size:2rem; font-weight:900; margin-bottom:10px;">
                        Get 20% Off Your First Order
                    </h2>
                    <p style="font-size:1rem; opacity:0.85; margin-bottom:0;">
                        Sign up now and use code <strong>WELCOME20</strong> at checkout. Offer valid for new customers only.
                    </p>
                </div>
                <div class="col-md-4 text-md-end mt-3 mt-md-0">
                    <a href="register.php" class="btn btn-light fw-700 px-4 py-3 rounded-pill" style="font-weight:700; color:var(--accent);">
                        Create Account <i class="bi bi-arrow-right ms-2"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>