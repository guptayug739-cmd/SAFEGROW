<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'KYC Verification - Admin';

if (!isAdminLoggedIn()) {
    redirect(SITE_URL . '/admin/login.php');
}

$adminId = $_SESSION['admin_id'];
$pdo = getDB();

$error = '';
$success = '';

// Handle KYC actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verifyToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $userId = (int)($_POST['user_id'] ?? 0);
        $action = $_POST['action'];
        
        if (!$userId) {
            $error = 'Invalid user.';
        } else {
            if ($action === 'verify') {
                $pdo->beginTransaction();
                
                // Update user KYC status
                $stmt = $pdo->prepare("UPDATE users SET kyc_status = 'verified', verified_at = NOW() WHERE id = ?");
                $stmt->execute([$userId]);
                
                // Update all KYC documents
                $stmt = $pdo->prepare("UPDATE kyc_documents SET status = 'verified', verified_by = ?, verified_at = NOW() WHERE user_id = ?");
                $stmt->execute([$adminId, $userId]);
                
                $pdo->commit();
                
                logActivity($userId, 'kyc_verified', 'KYC verified by admin');
                $success = 'KYC verified successfully.';
            } elseif ($action === 'reject') {
                $reason = sanitize($_POST['rejection_reason'] ?? '');
                
                // Update user KYC status
                $stmt = $pdo->prepare("UPDATE users SET kyc_status = 'rejected' WHERE id = ?");
                $stmt->execute([$userId]);
                
                // Update KYC documents
                $stmt = $pdo->prepare("UPDATE kyc_documents SET status = 'rejected', rejection_reason = ?, verified_by = ?, verified_at = NOW() WHERE user_id = ?");
                $stmt->execute([$reason, $adminId, $userId]);
                
                logActivity($userId, 'kyc_rejected', "KYC rejected. Reason: $reason");
                $success = 'KYC rejected.';
            }
        }
    }
}

// Get pending KYC users
$pendingKYC = $pdo->query("
    SELECT u.id, u.name, u.email, u.phone, u.kyc_status, u.kyc_submitted_at,
           (SELECT GROUP_CONCAT(document_type) FROM kyc_documents WHERE user_id = u.id) as docs
    FROM users u 
    WHERE u.kyc_status = 'submitted' 
    ORDER BY u.kyc_submitted_at DESC
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
define('NO_NAV', true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary-color: #1e3a5f; }
        body { font-family: 'Inter', sans-serif; background: #f5f7fa; }
        .sidebar { background: var(--primary-color); min-height: 100vh; color: white; }
        .sidebar a { color: rgba(255,255,255,0.8); text-decoration: none; padding: 12px 20px; display: block; }
        .sidebar a:hover, .sidebar a.active { background: rgba(255,255,255,0.1); color: white; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-2 sidebar p-0">
                <div class="p-3 text-center border-bottom border-secondary">
                    <h5 class="mb-0"><i class="fas fa-shield-halved me-2"></i>SafeGrow</h5>
                    <small>Admin Panel</small>
                </div>
                <nav class="nav flex-column">
                    <a href="<?= SITE_URL ?>/admin/dashboard.php"><i class="fas fa-home me-2"></i>Dashboard</a>
                    <a href="<?= SITE_URL ?>/admin/users.php"><i class="fas fa-users me-2"></i>Users</a>
                    <a href="<?= SITE_URL ?>/admin/investments.php"><i class="fas fa-chart-line me-2"></i>Investments</a>
                    <a href="<?= SITE_URL ?>/admin/kyc.php" class="active"><i class="fas fa-id-card me-2"></i>KYC Verification</a>
                    <a href="<?= SITE_URL ?>/admin/payouts.php"><i class="fas fa-calendar-check me-2"></i>Payouts</a>
                    <a href="<?= SITE_URL ?>/admin/withdrawals.php"><i class="fas fa-arrow-up me-2"></i>Withdrawals</a>
                    <a href="<?= SITE_URL ?>/admin/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
                </nav>
            </div>
            
            <div class="col-md-10 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4>KYC Verification</h4>
                    <a href="<?= SITE_URL ?>/admin/dashboard.php" class="btn btn-outline-secondary btn-sm">Back to Dashboard</a>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= sanitize($error) ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?= sanitize($success) ?></div>
                <?php endif; ?>
                
                <?php if (empty($pendingKYC)): ?>
                    <div class="card border-0 shadow-sm">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-check-circle text-success" style="font-size: 64px;"></i>
                            <h5 class="mt-3">No Pending KYC</h5>
                            <p class="text-muted">All KYC verifications are complete.</p>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($pendingKYC as $user): ?>
                            <div class="col-md-6 mb-4">
                                <div class="card border-0 shadow-sm">
                                    <div class="card-header bg-white border-0">
                                        <h6 class="mb-0"><?= sanitize($user['name']) ?></h6>
                                        <small class="text-muted"><?= sanitize($user['email']) ?></small>
                                    </div>
                                    <div class="card-body">
                                        <p class="mb-1"><strong>Phone:</strong> <?= sanitize($user['phone']) ?></p>
                                        <p class="mb-1"><strong>Documents:</strong> <?= sanitize($user['docs'] ?? 'None') ?></p>
                                        <p class="mb-0"><strong>Submitted:</strong> <?= date('d M Y, h:i A', strtotime($user['kyc_submitted_at'])) ?></p>
                                        
                                        <?php
                                        // Get document details
                                        $stmt = $pdo->prepare("SELECT * FROM kyc_documents WHERE user_id = ?");
                                        $stmt->execute([$user['id']]);
                                        $docs = $stmt->fetchAll();
                                        ?>
                                        
                                        <?php if (!empty($docs)): ?>
                                            <hr>
                                            <p class="mb-2"><strong>Document Details:</strong></p>
                                            <?php foreach ($docs as $doc): ?>
                                                <div class="d-flex justify-content-between align-items-center mb-2">
                                                    <span><?= ucfirst($doc['document_type']) ?>: <?= sanitize($doc['document_number']) ?></span>
                                                    <span class="badge bg-<?= $doc['status'] === 'verified' ? 'success' : 'warning' ?>">
                                                        <?= ucfirst($doc['status']) ?>
                                                    </span>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="card-footer bg-white border-0">
                                        <form method="POST" class="d-flex gap-2">
                                            <input type="hidden" name="csrf_token" value="<?= generateToken() ?>">
                                            <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                            <button type="submit" name="action" value="verify" class="btn btn-success btn-sm flex-grow-1" onclick="return confirm('Verify this KYC?')">
                                                <i class="fas fa-check me-1"></i>Verify
                                            </button>
                                            <button type="button" class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#rejectModal<?= $user['id'] ?>">
                                                <i class="fas fa-times me-1"></i>Reject
                                            </button>
                                        </form>
                                    </div>
                                </div>
                                
                                <!-- Reject Modal -->
                                <div class="modal fade" id="rejectModal<?= $user['id'] ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form method="POST">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Reject KYC</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <input type="hidden" name="csrf_token" value="<?= generateToken() ?>">
                                                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                    <input type="hidden" name="action" value="reject">
                                                    <div class="mb-3">
                                                        <label class="form-label">Rejection Reason</label>
                                                        <textarea class="form-control" name="rejection_reason" rows="3" required placeholder="Enter reason for rejection"></textarea>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-danger">Reject KYC</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
