<?php
$page_title = 'Manage Categories';
include 'includes/admin-header.php';

$msg = '';
$err = '';

// ── DELETE ───────────────────────────────────────────────
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    // Check if category has products
    $has = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT COUNT(*) c FROM products WHERE category_id=$del_id"
    ))['c'];
    if ($has > 0) {
        $err = "Cannot delete: this category has $has product(s). Reassign them first.";
    } else {
        mysqli_query($conn,"DELETE FROM categories WHERE id=$del_id");
        $msg = 'Category deleted.';
    }
}

// ── FETCH for editing ────────────────────────────────────
$edit_cat = null;
if (isset($_GET['edit'])) {
    $edit_cat = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT * FROM categories WHERE id=".(int)$_GET['edit']." LIMIT 1"
    ));
}

// ── SAVE (add or update) ─────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_category'])) {
    $cat_id      = (int)($_POST['cat_id'] ?? 0);
    $name        = trim($_POST['name']        ?? '');
    $slug        = trim($_POST['slug']        ?? '');
    $description = trim($_POST['description'] ?? '');

    if (empty($name)) {
        $err = 'Category name is required.';
    } elseif (empty($slug)) {
        $err = 'Slug is required.';
    } else {
        $s_name = mysqli_real_escape_string($conn, $name);
        $s_slug = mysqli_real_escape_string($conn, strtolower($slug));
        $s_desc = mysqli_real_escape_string($conn, $description);

        // Check slug uniqueness (excluding self when editing)
        $slug_check = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT id FROM categories WHERE slug='$s_slug' AND id != $cat_id"
        ));

        if ($slug_check) {
            $err = 'This slug is already used. Please choose a different one.';
        } elseif ($cat_id > 0) {
            mysqli_query($conn,"
                UPDATE categories
                SET name='$s_name', slug='$s_slug', description='$s_desc'
                WHERE id=$cat_id
            ");
            $msg = 'Category updated!';
        } else {
            mysqli_query($conn,"
                INSERT INTO categories (name, slug, description)
                VALUES ('$s_name','$s_slug','$s_desc')
            ");
            $msg = 'Category added!';
        }
        $edit_cat = null;
    }
}

// ── Fetch all categories ─────────────────────────────────
$categories = mysqli_query($conn,"
    SELECT c.*, COUNT(p.id) as product_count
    FROM categories c
    LEFT JOIN products p ON c.id = p.category_id
    GROUP BY c.id
    ORDER BY c.name ASC
");
?>

<div class="admin-page-header">
    <div>
        <h1 class="admin-page-title">Categories</h1>
        <p class="admin-page-subtitle">Manage product categories</p>
    </div>
    <a href="categories.php?action=add" class="btn-admin-primary">
        <i class="bi bi-plus-lg"></i> Add Category
    </a>
</div>

<?php if ($msg): ?>
    <div class="admin-alert success mb-4">
        <i class="bi bi-check-circle-fill"></i> <?php echo htmlspecialchars($msg); ?>
    </div>
<?php endif; ?>
<?php if ($err): ?>
    <div class="admin-alert danger mb-4">
        <i class="bi bi-exclamation-circle-fill"></i> <?php echo htmlspecialchars($err); ?>
    </div>
<?php endif; ?>

<div class="row g-4">

    <!-- Form -->
    <?php if (isset($_GET['action']) || $edit_cat): ?>
    <div class="col-lg-4">
        <div class="admin-card">
            <div class="admin-card-header">
                <span class="admin-card-title">
                    <i class="bi bi-<?php echo $edit_cat?'pencil':'plus-circle'; ?> text-accent me-2"></i>
                    <?php echo $edit_cat ? 'Edit Category' : 'Add Category'; ?>
                </span>
                <a href="categories.php" class="btn-admin-outline"
                   style="padding:4px 10px;font-size:0.75rem;">Cancel</a>
            </div>
            <div class="admin-card-body">
                <form method="POST">
                    <input type="hidden" name="cat_id"
                           value="<?php echo $edit_cat['id'] ?? 0; ?>">

                    <div class="mb-3">
                        <label class="admin-form-label">
                            Category Name <span class="text-danger">*</span>
                        </label>
                        <input type="text" name="name"
                               class="admin-form-control"
                               placeholder="e.g. Men"
                               value="<?php echo htmlspecialchars($edit_cat['name'] ?? ''); ?>"
                               oninput="autoSlug(this.value)"
                               required>
                    </div>

                    <div class="mb-3">
                        <label class="admin-form-label">
                            Slug <span class="text-danger">*</span>
                            <small class="text-muted">(URL-friendly, lowercase)</small>
                        </label>
                        <input type="text" name="slug" id="slugField"
                               class="admin-form-control"
                               placeholder="e.g. men"
                               value="<?php echo htmlspecialchars($edit_cat['slug'] ?? ''); ?>"
                               required>
                        <small class="text-muted">
                            Used in URLs like: /products.php?category=<strong>men</strong>
                        </small>
                    </div>

                    <div class="mb-4">
                        <label class="admin-form-label">Description</label>
                        <textarea name="description"
                                  class="admin-form-control"
                                  rows="3"
                                  style="resize:vertical;"
                                  placeholder="Short description…"><?php echo htmlspecialchars($edit_cat['description'] ?? ''); ?></textarea>
                    </div>

                    <button type="submit" name="save_category"
                            class="btn-admin-primary w-100">
                        <i class="bi bi-check2 me-1"></i>
                        <?php echo $edit_cat ? 'Update Category' : 'Add Category'; ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Table -->
    <div class="col-lg-<?php echo (isset($_GET['action']) || $edit_cat) ? '8' : '12'; ?>">
        <div class="admin-card">
            <div class="admin-card-header">
                <span class="admin-card-title">
                    <i class="bi bi-tags text-accent me-2"></i>
                    All Categories
                </span>
            </div>
            <div style="overflow-x:auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Slug</th>
                            <th>Description</th>
                            <th>Products</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (mysqli_num_rows($categories) === 0): ?>
                        <tr>
                            <td colspan="6"
                                style="text-align:center;padding:40px;
                                       color:var(--text-muted);">
                                No categories yet.
                                <a href="categories.php?action=add">Add one</a>
                            </td>
                        </tr>
                    <?php endif; ?>

                    <?php while ($cat = mysqli_fetch_assoc($categories)): ?>
                    <tr>
                        <td style="color:var(--text-muted);font-size:0.82rem;">
                            #<?php echo $cat['id']; ?>
                        </td>
                        <td style="font-weight:700;">
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </td>
                        <td>
                            <code style="background:#f1f5f9;padding:3px 8px;
                                         border-radius:5px;font-size:0.8rem;">
                                <?php echo htmlspecialchars($cat['slug']); ?>
                            </code>
                        </td>
                        <td style="font-size:0.85rem;color:var(--text-muted);
                                   max-width:200px;">
                            <?php echo htmlspecialchars(
                                substr($cat['description'] ?? '', 0, 60)
                            ); ?>
                            <?php echo strlen($cat['description'] ?? '') > 60 ? '…' : ''; ?>
                        </td>
                        <td>
                            <span style="font-weight:700;">
                                <?php echo $cat['product_count']; ?>
                            </span>
                            <span style="font-size:0.78rem;color:var(--text-muted);">
                                products
                            </span>
                        </td>
                        <td>
                            <div class="d-flex gap-2">
                                <a href="categories.php?edit=<?php echo $cat['id']; ?>"
                                   class="btn-admin-outline"
                                   style="padding:5px 10px;font-size:0.78rem;">
                                    <i class="bi bi-pencil"></i> Edit
                                </a>
                                <a href="<?php echo SITE_URL; ?>/products.php?category=<?php echo $cat['slug']; ?>"
                                   target="_blank"
                                   class="btn-admin-success"
                                   style="padding:5px 10px;font-size:0.78rem;">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <?php if ($cat['product_count'] == 0): ?>
                                <a href="categories.php?delete=<?php echo $cat['id']; ?>"
                                   class="btn-admin-danger"
                                   style="padding:5px 10px;font-size:0.78rem;"
                                   onclick="return confirm('Delete this category?')">
                                    <i class="bi bi-trash"></i>
                                </a>
                                <?php else: ?>
                                <span class="btn-admin-danger"
                                      style="padding:5px 10px;font-size:0.78rem;
                                             opacity:0.4;cursor:not-allowed;"
                                      title="Has products — cannot delete">
                                    <i class="bi bi-trash"></i>
                                </span>
                                <?php endif; ?>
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
// Auto-generate slug from name
function autoSlug(name) {
    const slugField = document.getElementById('slugField');
    if (slugField) {
        slugField.value = name
            .toLowerCase()
            .replace(/[^a-z0-9\s-]/g, '')
            .trim()
            .replace(/\s+/g, '-');
    }
}
</script>

<?php include 'includes/admin-footer.php'; ?>