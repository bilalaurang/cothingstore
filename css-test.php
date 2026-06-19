<?php
include 'includes/config.php';
?>
<!DOCTYPE html>
<html>
<head>
    <link href="<?php echo SITE_URL; ?>/assets/css/style.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@900&family=DM+Sans:wght@400;600&display=swap" rel="stylesheet">
</head>
<body>

<div style="padding:40px;">

    <h1>CSS Test Page</h1>

    <?php if (file_exists(__DIR__ . '/assets/css/style.css')): ?>
        <p style="color:green;">✅ CSS file physically EXISTS on disk</p>
    <?php else: ?>
        <p style="color:red;">❌ CSS file NOT FOUND on disk</p>
    <?php endif; ?>

    <p>CSS URL being used:</p>
    <code><?php echo SITE_URL; ?>/assets/css/style.css</code>

    <hr>

    <h2>Bootstrap Test (should be styled):</h2>
    <button class="btn btn-danger mt-2">
        If this button is RED and rounded = Bootstrap works
    </button>

    <hr>

    <h2 class="section-title mt-3">Custom CSS Test:</h2>
    <p>If the heading above uses a <em>serif display font</em> = our CSS works</p>

    <div class="hero-badge mt-3">
        If this has a red pill shape = CSS is loading perfectly
    </div>

    <hr>

    <div class="main-navbar p-3 mt-3">
        <span class="logo-text">Style<span class="logo-accent">Hub</span></span>
        <p style="color:white;margin-top:8px;font-size:0.85rem;">
            If this box is dark navy with white StyleHub text = CSS works!
        </p>
    </div>

</div>

</body>
</html>