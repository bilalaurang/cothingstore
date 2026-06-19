<?php
include 'includes/config.php';
$page_title = 'All Products';

// ── Build filters from URL ──────────────────────────────
$search   = isset($_GET['search'])   ? trim($_GET['search'])   : '';
$category = isset($_GET['category']) ? trim($_GET['category']) : '';
$sort     = isset($_GET['sort'])     ? trim($_GET['sort'])     : 'newest';
$min_price= isset($_GET['min_price'])? (int)$_GET['min_price'] : 0;
$max_price= isset($_GET['max_price'])? (int)$_GET['max_price'] : 99999;

// ── Pagination ──────────────────────────────────────────
$per_page    = 9;
$page_num    = isset($_GET['page']) ? max(1,(int)$_GET['page']) : 1;
$offset      = ($page_num - 1) * $per_page;

// ── Build WHERE clause ──────────────────────────────────
$where = "WHERE p.price BETWEEN $min_price AND $max_price";

if ($search !== '') {
    $s = mysqli_real_escape_string($conn, $search);
    $where .= " AND (p.name LIKE '%$s%' OR p.description LIKE '%$s%')";
}

if ($category !== '') {
    $c = mysqli_real_escape_string($conn, $category);
    $where .= " AND c.slug = '$c'";
}

// ── Sort clause ─────────────────────────────────────────
$order = match($sort) {
    'price_low'  => 'ORDER BY COALESCE(p.sale_price,p.price) ASC',
    'price_high' => 'ORDER BY COALESCE(p.sale_price,p.price) DESC',
    'name_az'    => 'ORDER BY p.name ASC',
    default      => 'ORDER BY p.created_at DESC',
};

// ── Count total for pagination ──────────────────────────
$count_result = mysqli_query($conn,"
    SELECT COUNT(*) as total 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    $where
");
$total_products = mysqli_fetch_assoc($count_result)['total'];
$total_pages    = ceil($total_products / $per_page);

// ── Fetch products ──────────────────────────────────────
$products = mysqli_query($conn,"
    SELECT p.*, c.name as cat_name, c.slug as cat_slug
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    $where
    $order
    LIMIT $per_page OFFSET $offset
");

// ── Fetch all categories for sidebar ───────────────────
$all_cats = mysqli_query($conn,"
    SELECT c.*, COUNT(p.id) as cnt
    FROM categories c
    LEFT JOIN products p ON c.id = p.category_id
    GROUP BY c.id
    ORDER BY c.name ASC
");

// ── Price range for slider ──────────────────────────────
$price_range = mysqli_fetch_assoc(mysqli_query($conn,"SELECT MIN(price) as mn, MAX(price) as mx FROM products"));
$price_min   = (int)($price_range['mn'] ?? 0);
$price_max   = (int)($price_range['mx'] ?? 10000);

// ── Helper: build URL keeping all filters ──────────────
function buildUrl($overrides = []) {
    $params = [];
    foreach (['search','category','sort','min_price','max_price'] as $k) {
        if (isset($_GET[$k]) && $_GET[$k] !== '') $params[$k] = $_GET[$k];
    }
    foreach ($overrides as $k => $v) {
        if ($v === '') unset($params[$k]);
        else $params[$k] = $v;
    }
    unset($params['page']);
    $qs = http_build_query($params);
    return 'products.php' . ($qs ? '?'.$qs : '');
}
?>
<?php include 'includes/header.php'; ?>

<!-- PAGE HEADER -->
<div class="page-header">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-2">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item active">
                    <?php echo $category ? ucfirst($category) : 'All Products'; ?>
                </li>
            </ol>
        </nav>
        <h1 class="page-header-title">
            <?php if ($search): ?>
                Search: "<em><?php echo htmlspecialchars($search); ?></em>"
            <?php elseif ($category): ?>
                <?php echo ucfirst(htmlspecialchars($category)); ?>'s Collection
            <?php else: ?>
                All Products
            <?php endif; ?>
        </h1>
        <p class="page-header-sub">
            <?php echo $total_products; ?> product<?php echo $total_products != 1 ? 's' : ''; ?> found
        </p>
    </div>
</div>

<div class="container py-5">
    <div class="row g-4">

        <!-- ═══════════════ SIDEBAR ═══════════════ -->
        <div class="col-lg-3">
            <div class="filter-sidebar">

                <!-- Search -->
                <div class="filter-block">
                    <h6 class="filter-heading">Search</h6>
                    <form method="GET" action="products.php">
                        <?php if ($category): ?>
                            <input type="hidden" name="category" value="<?php echo htmlspecialchars($category); ?>">
                        <?php endif; ?>
                        <div class="input-group">
                            <input type="text" name="search" class="form-control" 
                                   placeholder="Search products…"
                                   value="<?php echo htmlspecialchars($search); ?>">
                            <button class="btn btn-dark" type="submit">
                                <i class="bi bi-search"></i>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Categories -->
                <div class="filter-block">
                    <h6 class="filter-heading">Categories</h6>
                    <ul class="filter-cat-list">
                        <li>
                            <a href="<?php echo buildUrl(['category'=>'']); ?>"
                               class="filter-cat-link <?php echo $category===''?'active':''; ?>">
                                <span>All Products</span>
                                <span class="cat-count"><?php echo $total_products; ?></span>
                            </a>
                        </li>
                        <?php while ($cat = mysqli_fetch_assoc($all_cats)): ?>
                        <li>
                            <a href="<?php echo buildUrl(['category'=>$cat['slug']]); ?>"
                               class="filter-cat-link <?php echo $category===$cat['slug']?'active':''; ?>">
                                <span><?php echo htmlspecialchars($cat['name']); ?></span>
                                <span class="cat-count"><?php echo $cat['cnt']; ?></span>
                            </a>
                        </li>
                        <?php endwhile; ?>
                    </ul>
                </div>

                <!-- Price Filter -->
                <div class="filter-block">
                    <h6 class="filter-heading">Price Range</h6>
                    <form method="GET" action="products.php" id="priceForm">
                        <?php if ($search):   ?><input type="hidden" name="search"   value="<?php echo htmlspecialchars($search); ?>"><?php endif; ?>
                        <?php if ($category): ?><input type="hidden" name="category" value="<?php echo htmlspecialchars($category); ?>"><?php endif; ?>
                        <?php if ($sort):     ?><input type="hidden" name="sort"     value="<?php echo htmlspecialchars($sort); ?>"><?php endif; ?>

                        <div class="price-display mb-2">
                            <span>Rs. <span id="minVal"><?php echo $min_price ?: $price_min; ?></span></span>
                            <span>Rs. <span id="maxVal"><?php echo ($max_price < 99999) ? $max_price : $price_max; ?></span></span>
                        </div>

                        <input type="range" class="price-slider" id="minSlider"
                               name="min_price" min="<?php echo $price_min; ?>"
                               max="<?php echo $price_max; ?>"
                               value="<?php echo $min_price ?: $price_min; ?>"
                               oninput="updatePrice()">

                        <input type="range" class="price-slider mt-2" id="maxSlider"
                               name="max_price" min="<?php echo $price_min; ?>"
                               max="<?php echo $price_max; ?>"
                               value="<?php echo ($max_price < 99999) ? $max_price : $price_max; ?>"
                               oninput="updatePrice()">

                        <button type="submit" class="btn btn-dark btn-sm w-100 mt-3">
                            Apply Price Filter
                        </button>
                    </form>
                </div>

                <!-- Clear All Filters -->
                <?php if ($search || $category || $sort !== 'newest' || $min_price || $max_price < 99999): ?>
                <div class="filter-block">
                    <a href="products.php" class="btn btn-outline-danger btn-sm w-100">
                        <i class="bi bi-x-circle me-1"></i> Clear All Filters
                    </a>
                </div>
                <?php endif; ?>

            </div>
        </div>

        <!-- ═══════════════ PRODUCTS GRID ═══════════════ -->
        <div class="col-lg-9">

            <!-- Sort Bar -->
            <div class="sort-bar d-flex justify-content-between align-items-center mb-4">
                <span class="sort-count">
                    Showing <strong><?php echo min($offset+1,$total_products); ?>–<?php echo min($offset+$per_page,$total_products); ?></strong>
                    of <strong><?php echo $total_products; ?></strong> products
                </span>
                <div class="d-flex align-items-center gap-2">
                    <label class="sort-label">Sort by:</label>
                    <select class="form-select form-select-sm sort-select" onchange="applySort(this.value)">
                        <option value="newest"     <?php echo $sort==='newest'    ?'selected':''; ?>>Newest First</option>
                        <option value="price_low"  <?php echo $sort==='price_low' ?'selected':''; ?>>Price: Low to High</option>
                        <option value="price_high" <?php echo $sort==='price_high'?'selected':''; ?>>Price: High to Low</option>
                        <option value="name_az"    <?php echo $sort==='name_az'   ?'selected':''; ?>>Name: A to Z</option>
                    </select>
                </div>
            </div>

            <!-- No results -->
            <?php if ($total_products === 0): ?>
                <div class="empty-state">
                    <i class="bi bi-search empty-icon"></i>
                    <h4>No Products Found</h4>
                    <p>Try adjusting your search or filter criteria.</p>
                    <a href="products.php" class="btn btn-dark mt-2">View All Products</a>
                </div>

            <?php else: ?>

            <!-- Products Grid -->
            <div class="row g-3">
                <?php while ($p = mysqli_fetch_assoc($products)): ?>
                <div class="col-6 col-md-4">
                    <div class="product-card">

                        <!-- Image -->
                        <div class="product-img-wrap">
                            <?php if ($p['image'] && file_exists('uploads/'.$p['image'])): ?>
                                <img src="uploads/<?php echo htmlspecialchars($p['image']); ?>"
                                     alt="<?php echo htmlspecialchars($p['name']); ?>">
                            <?php else: ?>
                                <div class="product-img-placeholder">
                                    <i class="bi bi-image"></i>
                                    <p>No Image</p>
                                </div>
                            <?php endif; ?>

                            <?php if ($p['sale_price']): ?>
                                <?php
                                $discount = round((($p['price'] - $p['sale_price']) / $p['price']) * 100);
                                ?>
                                <span class="product-badge"><?php echo $discount; ?>% OFF</span>
                            <?php endif; ?>

                            <div class="product-actions">
                                <a href="product.php?id=<?php echo $p['id']; ?>"
                                   class="action-btn" title="View Details">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </div>
                        </div>

                        <!-- Body -->
                        <div class="product-body">
                            <div class="product-category">
                                <?php echo htmlspecialchars($p['cat_name'] ?? 'Uncategorized'); ?>
                            </div>
                            <div class="product-name">
                                <?php echo htmlspecialchars($p['name']); ?>
                            </div>

                            <!-- Stock indicator -->
                            <?php if ($p['stock'] <= 5 && $p['stock'] > 0): ?>
                                <div class="stock-warning">
                                    <i class="bi bi-exclamation-triangle me-1"></i>
                                    Only <?php echo $p['stock']; ?> left!
                                </div>
                            <?php elseif ($p['stock'] == 0): ?>
                                <div class="stock-out">
                                    <i class="bi bi-x-circle me-1"></i> Out of Stock
                                </div>
                            <?php endif; ?>

                            <div class="product-price">
                                <span class="price-current">
                                    Rs. <?php echo number_format($p['sale_price'] ?? $p['price']); ?>
                                </span>
                                <?php if ($p['sale_price']): ?>
                                    <span class="price-original">
                                        Rs. <?php echo number_format($p['price']); ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <?php if ($p['stock'] > 0): ?>
                                <?php if (isset($_SESSION['user_id'])): ?>
                                    <form method="POST" action="cart.php">
                                        <input type="hidden" name="product_id" value="<?php echo $p['id']; ?>">
                                        <input type="hidden" name="action" value="add">
                                        <button type="submit" class="btn-add-cart"
                                                onclick="showCartFeedback(this)">
                                            <i class="bi bi-bag-plus me-1"></i> Add to Cart
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <a href="login.php" class="btn-add-cart d-block text-center">
                                        <i class="bi bi-bag-plus me-1"></i> Add to Cart
                                    </a>
                                <?php endif; ?>
                            <?php else: ?>
                                <button class="btn-add-cart" disabled
                                        style="opacity:.5;cursor:not-allowed;">
                                    Out of Stock
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <nav class="mt-5">
                <ul class="pagination pagination-custom justify-content-center">

                    <li class="page-item <?php echo $page_num<=1?'disabled':''; ?>">
                        <a class="page-link" href="<?php echo buildUrl(['page'=>$page_num-1]); ?>">
                            <i class="bi bi-chevron-left"></i>
                        </a>
                    </li>

                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?php echo $i==$page_num?'active':''; ?>">
                        <a class="page-link" href="<?php echo buildUrl(['page'=>$i]); ?>">
                            <?php echo $i; ?>
                        </a>
                    </li>
                    <?php endfor; ?>

                    <li class="page-item <?php echo $page_num>=$total_pages?'disabled':''; ?>">
                        <a class="page-link" href="<?php echo buildUrl(['page'=>$page_num+1]); ?>">
                            <i class="bi bi-chevron-right"></i>
                        </a>
                    </li>

                </ul>
            </nav>
            <?php endif; ?>

            <?php endif; ?>
        </div>
        <!-- end products col -->

    </div>
</div>

<script>
// Sort dropdown → redirect
function applySort(value) {
    const url = new URL(window.location.href);
    url.searchParams.set('sort', value);
    url.searchParams.delete('page');
    window.location.href = url.toString();
}

// Price range sliders
function updatePrice() {
    let min = parseInt(document.getElementById('minSlider').value);
    let max = parseInt(document.getElementById('maxSlider').value);
    if (min > max) { let t=min; min=max; max=t; }
    document.getElementById('minVal').textContent = min.toLocaleString();
    document.getElementById('maxVal').textContent = max.toLocaleString();
}
</script>

<?php include 'includes/footer.php'; ?>