<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Login - SafeGrow';

if (isLoggedIn()) {
    redirect(SITE_URL . '/pages/dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (empty($email) || empty($password)) {
            $error = 'Email and password are required.';
        } else {
            $pdo = getDB();
            
            $stmt = $pdo->prepare("SELECT id, name, email, password_hash, is_2fa_enabled, kyc_status, status FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if (!$user || !verifyPassword($password, $user['password_hash'])) {
                $error = 'Invalid email or password.';
                logActivity(null, 'login_failed', "Failed login attempt for email: $email");
            } elseif ($user['status'] === 'suspended') {
                $error = 'Your account has been suspended. Please contact support.';
            } elseif ($user['status'] === 'closed') {
                $error = 'Your account has been closed.';
            } else {
                // Check if 2FA is enabled
                if ($user['is_2fa_enabled']) {
                    // Generate 2FA OTP - using fixed OTP for demo
                    $otp = '123456';
                    $stmt = $pdo->prepare("INSERT INTO otp_verification (user_id, otp_code, otp_type, expires_at) VALUES (?, ?, 'login', DATE_ADD(NOW(), INTERVAL 10 MINUTE))");
                    $stmt->execute([$user['id'], $otp]);
                    
                    $_SESSION['2fa_user_id'] = $user['id'];
                    redirect(SITE_URL . '/pages/verify-otp.php?type=login');
                } else {
                    // Direct login
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['kyc_status'] = $user['kyc_status'];
                    
                    logLogin($user['id'], true);
                    logActivity($user['id'], 'login', 'User logged in successfully');
                    
                    redirect(SITE_URL . '/pages/dashboard.php');
                }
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
            <p class="mb-0">Welcome back! Login to your account</p>
        </div>
        
        <div class="auth-body">
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= sanitize($error) ?></div>
            <?php endif; ?>
            
            <form method="POST" action="" class="needs-validation" novalidate>
                <input type="hidden" name="csrf_token" value="<?= generateToken() ?>">
                
                <div class="mb-3">
                    <label for="email" class="form-label">Email Address</label>
                    <input type="email" class="form-control" id="email" name="email" required placeholder="Enter your email">
                    <div class="invalid-feedback">Please enter your email.</div>
                </div>
                
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="password" name="password" required placeholder="Enter your password">
                    <div class="invalid-feedback">Please enter your password.</div>
                </div>
                
                <div class="mb-3 d-flex justify-content-between">
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="remember">
                        <label class="form-check-label" for="remember">Remember me</label>
                    </div>
                    <a href="<?= SITE_URL ?>/pages/forgot-password.php">Forgot password?</a>
                </div>
                
                <button type="submit" class="btn btn-success w-100 mb-3">Login</button>
                
                <p class="text-center mb-0">
                    Don't have an account? <a href="<?= SITE_URL ?>/pages/register.php">Register here</a>
                </p>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
