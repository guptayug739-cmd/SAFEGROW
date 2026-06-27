<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Register - SafeGrow';

if (isLoggedIn()) {
    redirect(SITE_URL . '/pages/dashboard.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $name = sanitize($_POST['name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        if (empty($name) || empty($email) || empty($phone) || empty($password)) {
            $error = 'All fields are required.';
        } elseif ($password !== $confirmPassword) {
            $error = 'Passwords do not match.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email address.';
        } else {
            $pdo = getDB();
            
            // Check if email or phone exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR phone = ?");
            $stmt->execute([$email, $phone]);
            
            if ($stmt->fetch()) {
                $error = 'Email or phone number already registered.';
            } else {
                // Create user
                $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password_hash) VALUES (?, ?, ?, ?)");
                $stmt->execute([$name, $email, $phone, hashPassword($password)]);
                
                $userId = $pdo->lastInsertId();
                
                // Create wallet
                $stmt = $pdo->prepare("INSERT INTO wallets (user_id) VALUES (?)");
                $stmt->execute([$userId]);
                
                // Generate and send OTP - using fixed OTP for demo
                $otp = '123456';
                $stmt = $pdo->prepare("INSERT INTO otp_verification (user_id, otp_code, otp_type, expires_at) VALUES (?, ?, 'registration', DATE_ADD(NOW(), INTERVAL 10 MINUTE))");
                $stmt->execute([$userId, $otp]);
                
                // In production, send OTP via SMS/Email
                // For demo, show OTP
                $_SESSION['temp_user_id'] = $userId;
                $_SESSION['pending_registration'] = true;
                
                logActivity($userId, 'registration', 'User registered successfully');
                
                redirect(SITE_URL . '/pages/verify-otp.php?type=registration');
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="auth-container">
    <div class="auth-card">
        <div class="auth-header">
            <h2><i class="fas fa-shield-halved me-2"></i>SafeGrow</h2>
            <p class="mb-0">Create your account</p>
        </div>
        
        <div class="auth-body">
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= sanitize($error) ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?= sanitize($success) ?></div>
            <?php endif; ?>
            
            <form method="POST" action="" class="needs-validation" novalidate>
                <input type="hidden" name="csrf_token" value="<?= generateToken() ?>">
                
                <div class="mb-3">
                    <label for="name" class="form-label">Full Name</label>
                    <input type="text" class="form-control" id="name" name="name" required placeholder="Enter your full name">
                    <div class="invalid-feedback">Please enter your name.</div>
                </div>
                
                <div class="mb-3">
                    <label for="email" class="form-label">Email Address</label>
                    <input type="email" class="form-control" id="email" name="email" required placeholder="Enter your email">
                    <div class="invalid-feedback">Please enter a valid email.</div>
                </div>
                
                <div class="mb-3">
                    <label for="phone" class="form-label">Mobile Number</label>
                    <input type="tel" class="form-control" id="phone" name="phone" required placeholder="Enter 10-digit mobile number" pattern="[0-9]{10}">
                    <div class="invalid-feedback">Please enter a valid 10-digit mobile number.</div>
                </div>
                
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="password" name="password" required placeholder="Create a password" minlength="8">
                    <div class="invalid-feedback">Password must be at least 8 characters.</div>
                    <div id="passwordStrength" class="form-text"></div>
                </div>
                
                <div class="mb-3">
                    <label for="confirm_password" class="form-label">Confirm Password</label>
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required placeholder="Confirm your password">
                    <div class="invalid-feedback">Passwords must match.</div>
                </div>
                
                <div class="mb-3 form-check">
                    <input type="checkbox" class="form-check-input" id="terms" required>
                    <label class="form-check-label" for="terms">
                        I agree to the <a href="<?= SITE_URL ?>/pages/terms.php" target="_blank">Terms & Conditions</a> and <a href="<?= SITE_URL ?>/pages/privacy.php" target="_blank">Privacy Policy</a>
                    </label>
                </div>
                
                <button type="submit" class="btn btn-success w-100 mb-3">Create Account</button>
                
                <p class="text-center mb-0">
                    Already have an account? <a href="<?= SITE_URL ?>/pages/login.php">Login here</a>
                </p>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
