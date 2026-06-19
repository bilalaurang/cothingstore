<?php
include 'includes/config.php';
$page_title = 'Login';

$error = '';

// If already logged in, redirect
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// Handle login form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    // Basic validation
    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password.';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';

    } else {
        // Find user by email
        $email_clean = mysqli_real_escape_string($conn, $email);
        $result = mysqli_query($conn, "SELECT * FROM users WHERE email = '$email_clean' LIMIT 1");

        if (mysqli_num_rows($result) === 1) {
            $user = mysqli_fetch_assoc($result);

            // Verify password
            if (password_verify($password, $user['password'])) {
                // Set session variables
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['user_email']= $user['email'];
                $_SESSION['user_role'] = $user['role'];

                // Redirect based on role
                if ($user['role'] === 'admin') {
                    header('Location: admin/index.php');
                } else {
                    // Redirect to previous page or home
                    $redirect = isset($_SESSION['redirect_after_login']) ? $_SESSION['redirect_after_login'] : 'index.php';
                    unset($_SESSION['redirect_after_login']);
                    header('Location: ' . $redirect);
                }
                exit;

            } else {
                $error = 'Incorrect password. Please try again.';
            }
        } else {
            $error = 'No account found with this email. Please register first.';
        }
    }
}
?>
<?php include 'includes/header.php'; ?>

<div class="auth-page">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-5 col-md-7">

                <div class="auth-card">

                    <!-- Header -->
                    <div class="auth-card-header">
                        <div class="auth-logo">Style<span>Hub</span></div>
                        <h2 class="auth-title">Welcome Back</h2>
                        <p class="auth-subtitle">Login to your account to continue shopping</p>
                    </div>

                    <!-- Error Alert -->
                    <?php if ($error): ?>
                        <div class="alert alert-danger d-flex align-items-center gap-2">
                            <i class="bi bi-exclamation-circle-fill"></i> <?php echo $error; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Show success if redirected from register -->
                    <?php if (isset($_GET['registered'])): ?>
                        <div class="alert alert-success d-flex align-items-center gap-2">
                            <i class="bi bi-check-circle-fill"></i> Account created! Please login below.
                        </div>
                    <?php endif; ?>

                    <!-- Login Form -->
                    <form method="POST" action="login.php" class="auth-form">

                        <div class="form-group-custom">
                            <label class="form-label-custom">Email Address</label>
                            <div class="input-icon-wrap">
                                <i class="bi bi-envelope input-icon"></i>
                                <input 
                                    type="email" 
                                    name="email" 
                                    class="form-control-custom" 
                                    placeholder="Enter your email"
                                    value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                                    required
                                    autofocus
                                >
                            </div>
                        </div>

                        <div class="form-group-custom">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label-custom mb-0">Password</label>
                            </div>
                            <div class="input-icon-wrap">
                                <i class="bi bi-lock input-icon"></i>
                                <input 
                                    type="password" 
                                    name="password" 
                                    id="login_password"
                                    class="form-control-custom" 
                                    placeholder="Enter your password"
                                    required
                                >
                                <span class="toggle-pass" onclick="togglePassword('login_password')">
                                    <i class="bi bi-eye" id="eye-login_password"></i>
                                </span>
                            </div>
                        </div>

                        <!-- Remember me -->
                        <div class="d-flex justify-content-between align-items-center mb-4 mt-1">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="remember" id="remember">
                                <label class="form-check-label small text-muted" for="remember">Remember me</label>
                            </div>
                        </div>

                        <button type="submit" class="btn-auth-submit">
                            <i class="bi bi-box-arrow-in-right me-2"></i> Login Now
                        </button>

                    </form>

                    <!-- Demo Credentials Box -->
                    <div class="demo-box mt-4">
                        <p class="demo-title"><i class="bi bi-info-circle me-1"></i> Demo Credentials</p>
                        <div class="demo-row">
                            <span>Admin:</span>
                            <code>admin@clothingstore.com</code>
                            <code>password</code>
                        </div>
                    </div>

                    <!-- Divider -->
                    <div class="auth-divider">
                        <span>Don't have an account?</span>
                    </div>

                    <a href="register.php" class="btn-auth-alt">
                        <i class="bi bi-person-plus me-2"></i> Create a New Account
                    </a>

                </div>
            </div>
        </div>
    </div>
</div>

<script>
function togglePassword(fieldId) {
    const field = document.getElementById(fieldId);
    const icon  = document.getElementById('eye-' + fieldId);
    if (field.type === 'password') {
        field.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        field.type = 'password';
        icon.className = 'bi bi-eye';
    }
}
</script>

<?php include 'includes/footer.php'; ?>