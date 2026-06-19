<?php
$page_title = 'Manage Products';
include 'includes/admin-header.php';

$msg = '';
$err = '';

// ── Define upload path correctly ─────────────────────────
$upload_dir      = dirname(__DIR__) . '/uploads/';
$upload_url_base = SITE_URL . '/uploads/';

// Make sure uploads folder exists
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// ── DELETE ───────────────────────────────────────────────
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    $prod   = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT image FROM products WHERE id=$del_id"
    ));
    if ($prod) {
        if ($prod['image'] && file_exists($upload_dir . $prod['image'])) {
            unlink($upload_dir . $prod['image']);
        }
        mysqli_query($conn,"DELETE FROM products WHERE id=$del_id");
        $msg = 'Product deleted successfully.';
    }
}

// ── FETCH product for editing ────────────────────────────
$edit_product = null;
if (isset($_GET['edit'])) {
    $edit_id      = (int)$_GET['edit'];
    $edit_product = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT * FROM products WHERE id=$edit_id LIMIT 1"
    ));
}

// ── ADD or UPDATE ────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_product'])) {

    $prod_id     = (int)($_POST['prod_id']      ?? 0);
    $name        = trim($_POST['name']           ?? '');
    $category_id = (int)($_POST['category_id']  ?? 0);
    $description = trim($_POST['description']   ?? '');
    $price       = (float)($_POST['price']      ?? 0);
    $sale_price  = trim($_POST['sale_price']    ?? '');
    $stock       = (int)($_POST['stock']        ?? 0);
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;

    // Validate
    if (empty($name)) {
        $err = 'Product name is required.';
    } elseif ($price <= 0) {
        $err = 'Price must be greater than 0.';
    } else {

        // Handle image upload
        $image_name = $_POST['existing_image'] ?? '';

        if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
            $allowed = ['jpg','jpeg','png','webp','gif'];
            $ext     = strtolower(pathinfo(
                $_FILES['image']['name'],
                PATHINFO_EXTENSION
            ));

            if (!in_array($ext, $allowed)) {
                $err = 'Only JPG, PNG, WEBP images allowed.';
            } elseif ($_FILES['image']['size'] > 3 * 1024 * 1024) {
                $err = 'Image must be under 3MB.';
            } else {
                // Delete old image if replacing
                if ($image_name && file_exists($upload_dir . $image_name)) {
                    unlink($upload_dir . $image_name);
                }

                // Create unique filename
                $image_name = time() . '_' . uniqid() . '.' . $ext;
                $dest       = $upload_dir . $image_name;

                if (!move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                    $err        = 'Image upload failed. Please try again.';
                    $image_name = $_POST['existing_image'] ?? '';
                }
            }
        }

        if (empty($err)) {
            $s_name  = mysqli_real_escape_string($conn, $name);
            $s_desc  = mysqli_real_escape_string($conn, $description);
            $s_img   = mysqli_real_escape_string($conn, $image_name);
            $s_sale  = ($sale_price !== '' && (float)$sale_price > 0)
                       ? (float)$sale_price
                       : 'NULL';

            if ($prod_id > 0) {
                // UPDATE existing product
                mysqli_query($conn,"
                    UPDATE products SET
                        name        = '$s_name',
                        category_id = $category_id,
                        description = '$s_desc',
                        price       = $price,
                        sale_price  = $s_sale,
                        stock       = $stock,
                        image       = '$s_img',
                        is_featured = $is_featured
                    WHERE id = $prod_id
                ");
                $msg = 'Product updated successfully!';
            } else {
                // INSERT new product
                mysqli_query($conn,"
                    INSERT INTO products
                        (name, category_id, description, price,
                         sale_price, stock, image, is_featured)
                    VALUES
                        ('$s_name', $category_id, '$s_desc', $price,
                         $s_sale, $stock, '$s_img', $is_featured)
                ");
                $msg = 'Product added successfully!';
            }

            $edit_product = null;
            header('Location: products.php?success=' . urlencode($msg));
            exit;
        }
    }
}

// Pick up success flash
if (isset($_GET['success'])) {
    $msg = $_GET['success'];
}

// ── Fetch all categories for dropdown ────────────────────
$categories = mysqli_query($conn,
    "SELECT * FROM categories ORDER BY name"
);

// ── Search & fetch products ───────────────────────────────
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$where  = '';
if ($search !== '') {
    $s     = mysqli_real_escape_string($conn, $search);
    $where = "WHERE p.name LIKE '%$s%'";
}

$products = mysqli_query($conn,"
    SELECT p.*, c.name as cat_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    $where
    ORDER BY p.created_at DESC
");
?>

<!-- Page Header -->
<div class="admin-page-header">
    <div>
        <h1 class="admin-page-title">Products</h1>
        <p class="admin-page-subtitle">
            Manage your store's product catalog
        </p>
    </div>
    <a href="products.php?action=add" class="btn-admin-primary">
        <i class="bi bi-plus-lg"></i> Add New Product
    </a>
</div>

<!-- Alerts -->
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

    <!-- ── ADD / EDIT FORM ── -->
    <?php if ((isset($_GET['action']) && $_GET['action'] === 'add') || $edit_product): ?>
    <div class="col-lg-4">
        <div class="admin-card">
            <div class="admin-card-header">
                <span class="admin-card-title">
                    <i class="bi bi-<?php echo $edit_product ? 'pencil' : 'plus-circle'; ?> text-accent me-2"></i>
                    <?php echo $edit_product ? 'Edit Product' : 'Add New Product'; ?>
                </span>
                <a href="products.php"
                   class="btn-admin-outline"
                   style="padding:4px 10px;font-size:0.75rem;">
                    Cancel
                </a>
            </div>
            <div class="admin-card-body">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="prod_id"
                           value="<?php echo $edit_product['id'] ?? 0; ?>">
                    <input type="hidden" name="existing_image"
                           value="<?php echo htmlspecialchars($edit_product['image'] ?? ''); ?>">

                    <!-- Name -->
                    <div class="mb-3">
                        <label class="admin-form-label">
                            Product Name <span class="text-danger">*</span>
                        </label>
                        <input type="text" name="name"
                               class="admin-form-control"
                               placeholder="e.g. Classic White Shirt"
                               value="<?php echo htmlspecialchars($edit_product['name'] ?? ''); ?>"
                               required>
                    </div>

                    <!-- Category -->
                    <div class="mb-3">
                        <label class="admin-form-label">Category</label>
                        <select name="category_id" class="admin-form-control">
                            <option value="0">-- Select Category --</option>
                            <?php
                            mysqli_data_seek($categories, 0);
                            while ($cat = mysqli_fetch_assoc($categories)):
                            ?>
                            <option value="<?php echo $cat['id']; ?>"
                                <?php echo (isset($edit_product['category_id']) &&
                                    $edit_product['category_id'] == $cat['id'])
                                    ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <!-- Description -->
                    <div class="mb-3">
                        <label class="admin-form-label">Description</label>
                        <textarea name="description"
                                  class="admin-form-control"
                                  rows="3"
                                  style="resize:vertical;"
                                  placeholder="Product description…"><?php echo htmlspecialchars($edit_product['description'] ?? ''); ?></textarea>
                    </div>

                    <!-- Price Row -->
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="admin-form-label">
                                Price (Rs.) <span class="text-danger">*</span>
                            </label>
                            <input type="number" name="price"
                                   class="admin-form-control"
                                   placeholder="0.00"
                                   step="0.01" min="0"
                                   value="<?php echo $edit_product['price'] ?? ''; ?>"
                                   required>
                        </div>
                        <div class="col-6">
                            <label class="admin-form-label">Sale Price (Rs.)</label>
                            <input type="number" name="sale_price"
                                   class="admin-form-control"
                                   placeholder="Optional"
                                   step="0.01" min="0"
                                   value="<?php echo $edit_product['sale_price'] ?? ''; ?>">
                        </div>
                    </div>

                    <!-- Stock -->
                    <div class="mb-3">
                        <label class="admin-form-label">Stock Quantity</label>
                        <input type="number" name="stock"
                               class="admin-form-control"
                               placeholder="0" min="0"
                               value="<?php echo $edit_product['stock'] ?? 0; ?>">
                    </div>

                    <!-- Image Upload -->
                    <div class="mb-3">
                        <label class="admin-form-label">Product Image</label>

                        <?php if (!empty($edit_product['image']) &&
                            file_exists($upload_dir . $edit_product['image'])): ?>
                            <div class="mb-2">
                                <img src="<?php echo $upload_url_base . htmlspecialchars($edit_product['image']); ?>"
                                     style="width:100%;height:140px;
                                            object-fit:cover;border-radius:8px;
                                            border:1px solid var(--border);">
                                <small class="text-muted d-block mt-1">
                                    Current image. Upload new to replace.
                                </small>
                            </div>
                        <?php endif; ?>

                        <input type="file" name="image"
                               class="admin-form-control"
                               accept="image/jpeg,image/png,image/webp,image/gif"
                               onchange="previewImage(this)">

                        <!-- Preview -->
                        <img id="imgPreview"
                             style="display:none;width:100%;height:140px;
                                    object-fit:cover;border-radius:8px;
                                    margin-top:8px;
                                    border:1px solid var(--border);">

                        <small class="text-muted d-block mt-1">
                            JPG, PNG, WEBP · Max 3MB
                        </small>
                    </div>

                    <!-- Upload path info box -->
                    <div class="mb-3"
                         style="background:#f0fdf4;border:1px solid #bbf7d0;
                                border-radius:8px;padding:10px 12px;
                                font-size:0.78rem;color:#166534;">
                        <i class="bi bi-folder-check me-1"></i>
                        Images saved to:
                        <code style="font-size:0.72rem;">
                            <?php echo $upload_dir; ?>
                        </code>
                    </div>

                    <!-- Featured -->
                    <div class="mb-4">
                        <div class="form-check">
                            <input class="form-check-input"
                                   type="checkbox"
                                   name="is_featured"
                                   id="is_featured"
                                   <?php echo ($edit_product['is_featured'] ?? 0)
                                       ? 'checked' : ''; ?>>
                            <label class="form-check-label"
                                   for="is_featured"
                                   style="font-size:0.88rem;font-weight:500;">
                                Show on Homepage (Featured)
                            </label>
                        </div>
                    </div>

                    <button type="submit" name="save_product"
                            class="btn-admin-primary w-100">
                        <i class="bi bi-check2 me-1"></i>
                        <?php echo $edit_product
                            ? 'Update Product'
                            : 'Add Product'; ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- ── PRODUCTS TABLE ── -->
    <div class="col-lg-<?php echo (isset($_GET['action']) || $edit_product)
        ? '8' : '12'; ?>">
        <div class="admin-card">
            <div class="admin-card-header">
                <span class="admin-card-title">
                    <i class="bi bi-grid text-accent me-2"></i>
                    All Products
                    <span style="font-weight:400;font-size:0.82rem;
                                 color:var(--text-muted);">
                        (<?php echo mysqli_num_rows($products); ?>)
                    </span>
                </span>
                <!-- Search -->
                <form method="GET" class="admin-search-bar">
                    <input type="text" name="search"
                           class="admin-search-input"
                           placeholder="Search products…"
                           value="<?php echo htmlspecialchars($search); ?>">
                    <button class="btn-admin-secondary"
                            type="submit"
                            style="padding:8px 14px;">
                        Search
                    </button>
                    <?php if ($search): ?>
                        <a href="products.php"
                           class="btn-admin-outline"
                           style="padding:8px 12px;">
                            Clear
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <div style="overflow-x:auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Featured</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (mysqli_num_rows($products) === 0): ?>
                        <tr>
                            <td colspan="7"
                                style="text-align:center;padding:40px;
                                       color:var(--text-muted);">
                                No products found.
                                <a href="products.php?action=add">
                                    Add your first product
                                </a>
                            </td>
                        </tr>
                    <?php endif; ?>

                    <?php while ($p = mysqli_fetch_assoc($products)): ?>
                    <tr>
                        <td>
                            <?php if (!empty($p['image']) &&
                                file_exists($upload_dir . $p['image'])): ?>
                                <img src="<?php echo $upload_url_base . htmlspecialchars($p['image']); ?>"
                                     class="product-thumb">
                            <?php else: ?>
                                <div class="product-thumb-placeholder">
                                    <i class="bi bi-image"></i>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="font-weight:600;font-size:0.9rem;">
                                <?php echo htmlspecialchars($p['name']); ?>
                            </div>
                            <div style="font-size:0.75rem;color:var(--text-muted);">
                                ID #<?php echo $p['id']; ?>
                            </div>
                        </td>
                        <td style="font-size:0.85rem;">
                            <?php echo htmlspecialchars($p['cat_name'] ?? '—'); ?>
                        </td>
                        <td>
                            <div style="font-weight:700;font-size:0.88rem;">
                                Rs. <?php echo number_format(
                                    $p['sale_price'] ?? $p['price']
                                ); ?>
                            </div>
                            <?php if ($p['sale_price']): ?>
                                <div style="font-size:0.75rem;
                                            color:var(--text-muted);
                                            text-decoration:line-through;">
                                    Rs. <?php echo number_format($p['price']); ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($p['stock'] > 10): ?>
                                <span class="stock-badge-good">
                                    <?php echo $p['stock']; ?>
                                </span>
                            <?php elseif ($p['stock'] > 0): ?>
                                <span class="stock-badge-low">
                                    ⚠ <?php echo $p['stock']; ?>
                                </span>
                            <?php else: ?>
                                <span class="stock-badge-out">Out</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($p['is_featured']): ?>
                                <span style="color:#16a34a;font-size:1rem;">
                                    <i class="bi bi-star-fill"></i>
                                </span>
                            <?php else: ?>
                                <span style="color:#cbd5e1;font-size:1rem;">
                                    <i class="bi bi-star"></i>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="d-flex gap-2 flex-wrap">
                                <a href="products.php?edit=<?php echo $p['id']; ?>"
                                   class="btn-admin-outline"
                                   style="padding:5px 10px;font-size:0.78rem;">
                                    <i class="bi bi-pencil"></i> Edit
                                </a>
                                <a href="<?php echo SITE_URL; ?>/product.php?id=<?php echo $p['id']; ?>"
                                   target="_blank"
                                   class="btn-admin-success"
                                   style="padding:5px 10px;font-size:0.78rem;">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a href="products.php?delete=<?php echo $p['id']; ?>"
                                   class="btn-admin-danger"
                                   style="padding:5px 10px;font-size:0.78rem;"
                                   onclick="return confirm('Delete this product?')">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

        </div>
    </div>

</div>

<script>
function previewImage(input) {
    const preview = document.getElementById('imgPreview');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            preview.src     = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php include 'includes/admin-footer.php'; ?>