<?php
include 'includes/config.php';
$page_title = 'Register';

$error = '';
$success = '';

// If user already logged in, redirect to home
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Get and clean inputs
    $full_name = trim($_POST['full_name']);
    $email     = trim($_POST['email']);
    $password  = $_POST['password'];
    $confirm   = $_POST['confirm_password'];
    $phone     = trim($_POST['phone']);

    // Validate inputs
    if (empty($full_name) || empty($email) || empty($password) || empty($confirm)) {
        $error = 'Please fill in all required fields.';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';

    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';

    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match. Please try again.';

    } else {
        // Check if email already exists
        $email_check = mysqli_real_escape_string($conn, $email);
        $check = mysqli_query($conn, "SELECT id FROM users WHERE email = '$email_check'");

        if (mysqli_num_rows($check) > 0) {
            $error = 'This email is already registered. Please login instead.';
        } else {
            // Hash password for security
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Clean other inputs
            $name_clean  = mysqli_real_escape_string($conn, $full_name);
            $phone_clean = mysqli_real_escape_string($conn, $phone);

            // Insert new user
            $insert = mysqli_query($conn, "
                INSERT INTO users (full_name, email, password, phone, role) 
                VALUES ('$name_clean', '$email_check', '$hashed_password', '$phone_clean', 'user')
            ");

            if ($insert) {
                $success = 'Account created successfully! You can now login.';
            } else {
                $error = 'Something went wrong. Please try again.';
            }
        }
    }
}
?>
<?php include 'includes/header.php'; ?>

<div class="auth-page">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-6 col-md-8">

                <!-- Card -->
                <div class="auth-card">

                    <!-- Header -->
                    <div class="auth-card-header">
                        <div class="auth-logo">Style<span>Hub</span></div>
                        <h2 class="auth-title">Create Account</h2>
                        <p class="auth-subtitle">Join thousands of happy shoppers</p>
                    </div>

                    <!-- Alerts -->
                    <?php if ($error): ?>
                        <div class="alert alert-danger d-flex align-items-center gap-2">
                            <i class="bi bi-exclamation-circle-fill"></i> <?php echo $error; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                        <div class="alert alert-success d-flex align-items-center gap-2">
                            <i class="bi bi-check-circle-fill"></i> <?php echo $success; ?>
                            <a href="login.php" class="ms-2 fw-bold">Login Now →</a>
                        </div>
                    <?php endif; ?>

                    <!-- Register Form -->
                    <form method="POST" action="register.php" class="auth-form">

                        <div class="form-group-custom">
                            <label class="form-label-custom">Full Name <span class="text-danger">*</span></label>
                            <div class="input-icon-wrap">
                                <i class="bi bi-person input-icon"></i>
                                <input 
                                    type="text" 
                                    name="full_name" 
                                    class="form-control-custom" 
                                    placeholder="Enter your full name"
                                    value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>"
                                    required
                                >
                            </div>
                        </div>

                        <div class="form-group-custom">
                            <label class="form-label-custom">Email Address <span class="text-danger">*</span></label>
                            <div class="input-icon-wrap">
                                <i class="bi bi-envelope input-icon"></i>
                                <input 
                                    type="email" 
                                    name="email" 
                                    class="form-control-custom" 
                                    placeholder="Enter your email"
                                    value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                                    required
                                >
                            </div>
                        </div>

                        <div class="form-group-custom">
                            <label class="form-label-custom">Phone Number</label>
                            <div class="input-icon-wrap">
                                <i class="bi bi-telephone input-icon"></i>
                                <input 
                                    type="text" 
                                    name="phone" 
                                    class="form-control-custom" 
                                    placeholder="e.g. 0300-1234567"
                                    value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>"
                                >
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label class="form-label-custom">Password <span class="text-danger">*</span></label>
                                    <div class="input-icon-wrap">
                                        <i class="bi bi-lock input-icon"></i>
                                        <input 
                                            type="password" 
                                            name="password" 
                                            id="password"
                                            class="form-control-custom" 
                                            placeholder="Min. 6 characters"
                                            required
                                        >
                                        <span class="toggle-pass" onclick="togglePassword('password')">
                                            <i class="bi bi-eye" id="eye-password"></i>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label class="form-label-custom">Confirm Password <span class="text-danger">*</span></label>
                                    <div class="input-icon-wrap">
                                        <i class="bi bi-lock-fill input-icon"></i>
                                        <input 
                                            type="password" 
                                            name="confirm_password" 
                                            id="confirm_password"
                                            class="form-control-custom" 
                                            placeholder="Repeat password"
                                            required
                                        >
                                        <span class="toggle-pass" onclick="togglePassword('confirm_password')">
                                            <i class="bi bi-eye" id="eye-confirm_password"></i>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Password strength hint -->
                        <div class="pass-hint">
                            <i class="bi bi-info-circle me-1"></i>
                            Password must be at least 6 characters
                        </div>

                        <!-- Terms -->
                        <div class="form-check mt-3 mb-4">
                            <input class="form-check-input" type="checkbox" id="terms" required>
                            <label class="form-check-label small text-muted" for="terms">
                                I agree to the <a href="#" class="text-accent">Terms of Service</a> and <a href="#" class="text-accent">Privacy Policy</a>
                            </label>
                        </div>

                        <button type="submit" class="btn-auth-submit">
                            <i class="bi bi-person-plus me-2"></i> Create My Account
                        </button>

                    </form>

                    <!-- Divider -->
                    <div class="auth-divider">
                        <span>Already have an account?</span>
                    </div>

                    <a href="login.php" class="btn-auth-alt">
                        <i class="bi bi-box-arrow-in-right me-2"></i> Login to Your Account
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