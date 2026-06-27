<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Withdraw - SafeGrow';

if (!isLoggedIn()) {
    redirect(SITE_URL . '/pages/login.php');
}

$userId = $_SESSION['user_id'];
$pdo = getDB();

// Get wallet and bank details
$stmt = $pdo->prepare("SELECT * FROM wallets WHERE user_id = ?");
$stmt->execute([$userId]);
$wallet = $stmt->fetch();

$stmt = $pdo->prepare("SELECT * FROM bank_details WHERE user_id = ?");
$stmt->execute([$userId]);
$bankDetails = $stmt->fetch();

// Get recent withdrawals
$stmt = $pdo->prepare("SELECT * FROM withdrawals WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->execute([$userId]);
$withdrawals = $stmt->fetchAll();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $amount = (float)($_POST['amount'] ?? 0);
        
        if ($amount <= 0) {
            $error = 'Please enter a valid amount.';
        } elseif ($amount < 100) {
            $error = 'Minimum withdrawal amount is ₹100.';
        } elseif ($amount > $wallet['balance']) {
            $error = 'Insufficient balance.';
        } elseif (!$bankDetails) {
            $error = 'Please add bank details first.';
        } else {
            // Create withdrawal request
            $referenceNumber = generateReferenceNumber('WTH');
            
            $stmt = $pdo->prepare("INSERT INTO withdrawals (user_id, amount, reference_number) VALUES (?, ?, ?)");
            $stmt->execute([$userId, $amount, $referenceNumber]);
            
            // Deduct from wallet
            $stmt = $pdo->prepare("UPDATE wallets SET balance = balance - ? WHERE user_id = ?");
            $stmt->execute([$amount, $userId]);
            
            logActivity($userId, 'withdrawal_request', "Withdrawal request for ₹$amount - Ref: $referenceNumber");
            
            $success = "Withdrawal request submitted. Reference: $referenceNumber. Processing time: " . WITHDRAWAL_DAYS . " business days.";
            
            // Refresh wallet
            $stmt = $pdo->prepare("SELECT * FROM wallets WHERE user_id = ?");
            $stmt->execute([$userId]);
            $wallet = $stmt->fetch();
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <div class="container">
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <div class="text-center mb-4">
                    <h4>Withdraw Funds</h4>
                    <p class="text-muted">Transfer your earnings to your bank account</p>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= sanitize($error) ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?= sanitize($success) ?></div>
                <?php endif; ?>
                
                <!-- Wallet Balance -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-0">
                        <h5 class="mb-0">Available Balance</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <small class="text-muted">Available for Withdrawal</small>
                                <h2 class="mb-0 text-success"><?= formatCurrency($wallet['balance'] ?? 0) ?></h2>
                            </div>
                            <div class="text-end">
                                <small class="text-muted">Total Earned</small>
                                <h5 class="mb-0"><?= formatCurrency($wallet['total_earned'] ?? 0) ?></h5>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Bank Details -->
                <?php if (!$bankDetails): ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Please add your bank details first. <a href="<?= SITE_URL ?>/pages/kyc.php">Add Bank Details</a>
                    </div>
                <?php else: ?>
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white border-0">
                            <h5 class="mb-0">Withdrawal to Bank</h5>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-info mb-3">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-university me-3 fs-4"></i>
                                    <div>
                                        <strong><?= sanitize($bankDetails['bank_name']) ?></strong>
                                        <br>
                                        <small><?= sanitize($bankDetails['account_number']) ?> (<?= sanitize($bankDetails['account_holder_name']) ?>)</small>
                                    </div>
                                    <span class="badge bg-success ms-auto">Verified</span>
                                </div>
                            </div>
                            
                            <form method="POST" class="needs-validation" novalidate>
                                <input type="hidden" name="csrf_token" value="<?= generateToken() ?>">
                                <input type="hidden" id="availableBalance" value="<?= $wallet['balance'] ?? 0 ?>">
                                
                                <div class="mb-3">
                                    <label for="amount" class="form-label">Withdrawal Amount (₹)</label>
                                    <input type="number" class="form-control form-control-lg" id="withdrawAmount" name="amount" required min="100" max="<?= $wallet['balance'] ?? 0 ?>" placeholder="Enter amount">
                                    <div class="form-text">
                                        Min: ₹100 | Max: <?= formatCurrency($wallet['balance'] ?? 0) ?>
                                        <br>
                                        <a href="#" onclick="document.getElementById('withdrawAmount').value = <?= $wallet['balance'] ?? 0 ?>; return false;">Withdraw full balance</a>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Processing Time</label>
                                    <p class="text-muted mb-0"><?= WITHDRAWAL_DAYS ?> business days</p>
                                </div>
                                
                                <button type="submit" class="btn btn-primary btn-lg w-100" id="withdrawalForm">
                                    <i class="fas fa-arrow-up me-2"></i>Request Withdrawal
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Recent Withdrawals -->
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-0">
                        <h5 class="mb-0">Recent Withdrawals</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($withdrawals)): ?>
                            <p class="text-muted text-center mb-0">No withdrawal history</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Reference</th>
                                            <th>Amount</th>
                                            <th>Status</th>
                                            <th>Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($withdrawals as $w): ?>
                                            <tr>
                                                <td><small><?= sanitize($w['reference_number']) ?></small></td>
                                                <td><?= formatCurrency($w['amount']) ?></td>
                                                <td>
                                                    <?php
                                                    $statusClass = [
                                                        'pending' => 'warning',
                                                        'processing' => 'info',
                                                        'completed' => 'success',
                                                        'rejected' => 'danger'
                                                    ];
                                                    ?>
                                                    <span class="badge bg-<?= $statusClass[$w['status']] ?? 'secondary' ?>">
                                                        <?= ucfirst($w['status']) ?>
                                                    </span>
                                                </td>
                                                <td><small><?= date('d M Y', strtotime($w['created_at'])) ?></small></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
