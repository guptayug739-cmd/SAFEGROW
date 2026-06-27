<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Wallet - SafeGrow';

if (!isLoggedIn()) {
    redirect(SITE_URL . '/pages/login.php');
}

$userId = $_SESSION['user_id'];
$pdo = getDB();

// Get wallet details
$stmt = $pdo->prepare("SELECT * FROM wallets WHERE user_id = ?");
$stmt->execute([$userId]);
$wallet = $stmt->fetch();

// Get recent transactions
$stmt = $pdo->query("
    SELECT 'payout' as type, id, amount, status, created_at FROM payouts WHERE user_id = $userId
    UNION ALL
    SELECT 'withdrawal' as type, id, amount, status, created_at FROM withdrawals WHERE user_id = $userId
    ORDER BY created_at DESC LIMIT 20
");
$transactions = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <div class="container">
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <div class="text-center mb-4">
                    <h4>My Wallet</h4>
                </div>
                
                <!-- Balance Card -->
                <div class="card border-0 shadow-sm mb-4" style="background: linear-gradient(135deg, #1e3a5f 0%, #2c3e50 100%);">
                    <div class="card-body text-white">
                        <small class="text-white-50">Available Balance</small>
                        <h2 class="mb-4"><?= formatCurrency($wallet['balance'] ?? 0) ?></h2>
                        
                        <div class="row">
                            <div class="col-6">
                                <small class="text-white-50">Total Earned</small>
                                <h6 class="mb-0"><?= formatCurrency($wallet['total_earned'] ?? 0) ?></h6>
                            </div>
                            <div class="col-6">
                                <small class="text-white-50">Total Withdrawn</small>
                                <h6 class="mb-0"><?= formatCurrency($wallet['total_withdrawn'] ?? 0) ?></h6>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="row g-3 mb-4">
                    <div class="col-6">
                        <a href="<?= SITE_URL ?>/pages/invest.php" class="btn btn-success w-100">
                            <i class="fas fa-plus me-2"></i>Add Investment
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="<?= SITE_URL ?>/pages/withdraw.php" class="btn btn-outline-primary w-100">
                            <i class="fas fa-arrow-up me-2"></i>Withdraw
                        </a>
                    </div>
                </div>
                
                <!-- Transaction History -->
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-0">
                        <h6 class="mb-0">Transaction History</h6>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($transactions)): ?>
                            <div class="text-center py-4">
                                <p class="text-muted mb-0">No transactions yet</p>
                            </div>
                        <?php else: ?>
                            <table class="table mb-0">
                                <thead>
                                    <tr>
                                        <th>Type</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($transactions as $txn): ?>
                                        <tr>
                                            <td>
                                                <?php if ($txn['type'] === 'payout'): ?>
                                                    <span class="text-success">
                                                        <i class="fas fa-arrow-down me-1"></i>Monthly Return
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-primary">
                                                        <i class="fas fa-arrow-up me-1"></i>Withdrawal
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= formatCurrency($txn['amount']) ?></td>
                                            <td>
                                                <?php
                                                $statusClass = [
                                                    'pending' => 'warning',
                                                    'processing' => 'info',
                                                    'completed' => 'success',
                                                    'failed' => 'danger',
                                                    'rejected' => 'danger'
                                                ];
                                                ?>
                                                <span class="badge bg-<?= $statusClass[$txn['status']] ?? 'secondary' ?>">
                                                    <?= ucfirst($txn['status']) ?>
                                                </span>
                                            </td>
                                            <td><small><?= date('d M Y', strtotime($txn['created_at'])) ?></small></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
