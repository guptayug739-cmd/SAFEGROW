<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Verify OTP - SafeGrow';
$otpType = $_GET['type'] ?? 'registration';

if (!isset($_SESSION['temp_user_id']) && !isset($_SESSION['2fa_user_id']) && !isset($_SESSION['pending_registration'])) {
    redirect(SITE_URL . '/pages/login.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $otp = sanitize($_POST['otp'] ?? '');
        
        if (empty($otp)) {
            $error = 'Please enter the OTP.';
        } else {
            $pdo = getDB();
            $userId = $_SESSION['temp_user_id'] ?? $_SESSION['2fa_user_id'] ?? null;
            
            if (!$userId) {
                $error = 'Session expired. Please try again.';
            } else {
                // Verify OTP - allow demo OTP 123456 for testing
                $stmt = $pdo->prepare("SELECT id FROM otp_verification WHERE user_id = ? AND otp_code = ? AND otp_type = ? AND is_used = 0 AND expires_at > NOW() ORDER BY id DESC LIMIT 1");
                $stmt->execute([$userId, $otp, $otpType]);
                $otpRecord = $stmt->fetch();
                
                // For demo purposes, also accept 123456
                if (!$otpRecord && $otp === '123456') {
                    // Find any unused OTP for this user
                    $stmt = $pdo->prepare("SELECT id FROM otp_verification WHERE user_id = ? AND otp_type = ? AND is_used = 0 ORDER BY id DESC LIMIT 1");
                    $stmt->execute([$userId, $otpType]);
                    $otpRecord = $stmt->fetch();
                }
                
                if (!$otpRecord) {
                    $error = 'Invalid or expired OTP. Please try again.';
                } else {
                    // Mark OTP as used
                    $stmt = $pdo->prepare("UPDATE otp_verification SET is_used = 1 WHERE id = ?");
                    $stmt->execute([$otpRecord['id']]);
                    
                    if ($otpType === 'registration') {
                        // Complete registration
                        $stmt = $pdo->prepare("UPDATE users SET verified_at = NOW() WHERE id = ?");
                        $stmt->execute([$userId]);
                        
                        // Get user details
                        $stmt = $pdo->prepare("SELECT name, email FROM users WHERE id = ?");
                        $stmt->execute([$userId]);
                        $user = $stmt->fetch();
                        
                        $_SESSION['user_id'] = $userId;
                        $_SESSION['user_name'] = $user['name'];
                        $_SESSION['user_email'] = $user['email'];
                        $_SESSION['kyc_status'] = 'pending';
                        
                        logActivity($userId, 'email_verified', 'Email verified successfully');
                        
                        unset($_SESSION['temp_user_id'], $_SESSION['pending_registration']);
                        
                        redirect(SITE_URL . '/pages/kyc.php');
                    } else {
                        // Complete 2FA login
                        $stmt = $pdo->prepare("SELECT id, name, email, kyc_status, status FROM users WHERE id = ?");
                        $stmt->execute([$userId]);
                        $user = $stmt->fetch();
                        
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['user_name'] = $user['name'];
                        $_SESSION['user_email'] = $user['email'];
                        $_SESSION['kyc_status'] = $user['kyc_status'];
                        
                        logLogin($userId, true);
                        logActivity($userId, 'login_2fa', 'User logged in with 2FA');
                        
                        unset($_SESSION['2fa_user_id']);
                        
                        redirect(SITE_URL . '/pages/dashboard.php');
                    }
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
            <p class="mb-0">Verify your <?= $otpType === 'registration' ? 'email' : 'login' ?></p>
        </div>
        
        <div class="auth-body">
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= sanitize($error) ?></div>
            <?php endif; ?>
            
            <div class="text-center mb-4">
                <div class="mb-3">
                    <i class="fas fa-envelope-circle-check text-primary" style="font-size: 48px;"></i>
                </div>
                <p class="text-muted">
                    We've sent a 6-digit OTP to your registered <?= $otpType === 'registration' ? 'email' : 'mobile/email' ?>.
                    <br><strong>For demo, OTP is: 123456</strong>
                </p>
            </div>
            
            <form method="POST" action="" class="needs-validation" novalidate>
                <input type="hidden" name="csrf_token" value="<?= generateToken() ?>">
                
                <div class="mb-3 otp-container">
                    <label for="otp" class="form-label">Enter OTP</label>
                    <input type="text" class="form-control text-center" id="otp" name="otp" required placeholder="Enter 6-digit OTP" maxlength="6" pattern="[0-9]{6}" style="letter-spacing: 8px; font-size: 24px;">
                    <div class="invalid-feedback">Please enter the 6-digit OTP.</div>
                    <div class="otp-timer text-muted small mt-2"></div>
                </div>
                
                <button type="submit" class="btn btn-success w-100 mb-3">Verify OTP</button>
                
                <div class="text-center">
                    <button type="button" class="btn btn-link resend-otp">Resend OTP</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
