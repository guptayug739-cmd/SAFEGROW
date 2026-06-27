<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Profile - SafeGrow';

if (!isLoggedIn()) {
    redirect(SITE_URL . '/pages/login.php');
}

$userId = $_SESSION['user_id'];
$pdo = getDB();

// Get user details
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verifyToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $action = $_POST['action'];
        
        if ($action === 'update_profile') {
            $name = sanitize($_POST['name'] ?? '');
            
            if (empty($name)) {
                $error = 'Name is required.';
            } else {
                $stmt = $pdo->prepare("UPDATE users SET name = ? WHERE id = ?");
                $stmt->execute([$name, $userId]);
                
                $_SESSION['user_name'] = $name;
                $success = 'Profile updated successfully.';
                
                $user['name'] = $name;
            }
        }
        
        if ($action === 'enable_2fa') {
            $stmt = $pdo->prepare("UPDATE users SET is_2fa_enabled = 1 WHERE id = ?");
            $stmt->execute([$userId]);
            
            $user['is_2fa_enabled'] = 1;
            $success = '2FA enabled successfully.';
            
            logActivity($userId, '2fa_enabled', 'Two-factor authentication enabled');
        }
        
        if ($action === 'disable_2fa') {
            $stmt = $pdo->prepare("UPDATE users SET is_2fa_enabled = 0 WHERE id = ?");
            $stmt->execute([$userId]);
            
            $user['is_2fa_enabled'] = 0;
            $success = '2FA disabled successfully.';
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <div class="container">
        <div class="row">
            <div class="col-lg-6 mx-auto">
                <div class="text-center mb-4">
                    <h4>Profile Settings</h4>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= sanitize($error) ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?= sanitize($success) ?></div>
                <?php endif; ?>
                
                <!-- Profile Info -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-0">
                        <h6 class="mb-0">Personal Information</h6>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= generateToken() ?>">
                            <input type="hidden" name="action" value="update_profile">
                            
                            <div class="mb-3">
                                <label class="form-label">Name</label>
                                <input type="text" class="form-control" name="name" value="<?= sanitize($user['name']) ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" value="<?= sanitize($user['email']) ?>" disabled>
                                <small class="text-muted">Email cannot be changed</small>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Phone</label>
                                <input type="tel" class="form-control" value="<?= sanitize($user['phone']) ?>" disabled>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">KYC Status</label>
                                <?php
                                $statusColors = ['pending' => 'warning', 'submitted' => 'info', 'verified' => 'success', 'rejected' => 'danger'];
                                ?>
                                <div>
                                    <span class="badge bg-<?= $statusColors[$user['kyc_status']] ?? 'secondary' ?>">
                                        <?= ucfirst($user['kyc_status']) ?>
                                    </span>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">Update Profile</button>
                        </form>
                    </div>
                </div>
                
                <!-- Security -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-0">
                        <h6 class="mb-0">Security</h6>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-1">Two-Factor Authentication (2FA)</h6>
                                <small class="text-muted">Add an extra layer of security to your account</small>
                            </div>
                            <?php if ($user['is_2fa_enabled']): ?>
                                <form method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= generateToken() ?>">
                                    <input type="hidden" name="action" value="disable_2fa">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Disable</button>
                                </form>
                            <?php else: ?>
                                <form method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= generateToken() ?>">
                                    <input type="hidden" name="action" value="enable_2fa">
                                    <button type="submit" class="btn btn-outline-success btn-sm">Enable</button>
                                </form>
                            <?php endif; ?>
                        </div>
                        
                        <hr>
                        
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-1">Change Password</h6>
                                <small class="text-muted">Update your account password</small>
                            </div>
                            <a href="<?= SITE_URL ?>/pages/change-password.php" class="btn btn-outline-primary btn-sm">Change</a>
                        </div>
                    </div>
                </div>
                
                <!-- Account -->
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-0">
                        <h6 class="mb-0">Account</h6>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-1">Account Status</h6>
                                <?php
                                $statusColors = ['active' => 'success', 'suspended' => 'warning', 'closed' => 'danger'];
                                ?>
                                <span class="badge bg-<?= $statusColors[$user['status']] ?? 'secondary' ?>">
                                    <?= ucfirst($user['status']) ?>
                                </span>
                            </div>
                        </div>
                        
                        <hr>
                        
                        <p class="text-muted small mb-0">
                            Member since: <?= date('d M Y', strtotime($user['created_at'])) ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
