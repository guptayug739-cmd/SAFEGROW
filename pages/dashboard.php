<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Dashboard - SafeGrow';

if (!isLoggedIn()) {
    redirect(SITE_URL . '/pages/login.php');
}

$userId = $_SESSION['user_id'];
$pdo = getDB();

// Get user details
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// Get wallet details
$stmt = $pdo->prepare("SELECT * FROM wallets WHERE user_id = ?");
$stmt->execute([$userId]);
$wallet = $stmt->fetch();

// Get active investments
$stmt = $pdo->prepare("SELECT * FROM investments WHERE user_id = ? AND status = 'active' ORDER BY created_at DESC");
$stmt->execute([$userId]);
$investments = $stmt->fetchAll();

// Get recent transactions
$stmt = $pdo->prepare("
    SELECT 'payout' as type, id, amount, status, created_at FROM payouts WHERE user_id = ?
    UNION ALL
    SELECT 'withdrawal' as type, id, amount, status, created_at FROM withdrawals WHERE user_id = ?
    ORDER BY created_at DESC LIMIT 10
");
$stmt->execute([$userId, $userId]);
$transactions = $stmt->fetchAll();

// Calculate totals
$totalInvested = 0;
$totalEarned = 0;
$monthlyReturn = 0;

foreach ($investments as $inv) {
    $totalInvested += $inv['amount'];
    $totalEarned += $inv['total_earned'];
    $monthlyReturn += $inv['monthly_return'];
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar d-none d-md-block">
                <div class="text-center py-3">
                    <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center" style="width: 60px; height: 60px; font-size: 24px;">
                        <?= strtoupper(substr($user['name'], 0, 1)) ?>
                    </div>
                    <h6 class="mt-2 mb-0"><?= sanitize($user['name']) ?></h6>
                    <small class="text-muted"><?= sanitize($user['email']) ?></small>
                </div>
                
                <hr>
                
                <nav class="nav flex-column">
                    <a class="nav-link active" href="<?= SITE_URL ?>/pages/dashboard.php">
                        <i class="fas fa-home me-2"></i>Dashboard
                    </a>
                    <a class="nav-link" href="<?= SITE_URL ?>/pages/investments.php">
                        <i class="fas fa-chart-line me-2"></i>My Investments
                    </a>
                    <a class="nav-link" href="<?= SITE_URL ?>/pages/invest.php">
                        <i class="fas fa-plus-circle me-2"></i>New Investment
                    </a>
                    <a class="nav-link" href="<?= SITE_URL ?>/pages/wallet.php">
                        <i class="fas fa-wallet me-2"></i>Wallet
                    </a>
                    <a class="nav-link" href="<?= SITE_URL ?>/pages/withdraw.php">
                        <i class="fas fa-arrow-up me-2"></i>Withdraw
                    </a>
                    <a class="nav-link" href="<?= SITE_URL ?>/pages/kyc.php">
                        <i class="fas fa-id-card me-2"></i>KYC
                    </a>
                    <a class="nav-link" href="<?= SITE_URL ?>/pages/profile.php">
                        <i class="fas fa-user me-2"></i>Profile
                    </a>
                    <a class="nav-link" href="<?= SITE_URL ?>/pages/logout.php">
                        <i class="fas fa-sign-out-alt me-2"></i>Logout
                    </a>
                </nav>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-9 col-lg-10">
                <div class="p-4">
                    <!-- Welcome & KYC Status -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h4 class="mb-0">Welcome back, <?= sanitize(explode(' ', $user['name'])[0]) ?>!</h4>
                            <small class="text-muted">Here's your investment overview</small>
                        </div>
                        
                        <?php if ($user['kyc_status'] !== 'verified'): ?>
                            <a href="<?= SITE_URL ?>/pages/kyc.php" class="btn btn-warning">
                                <i class="fas fa-exclamation-triangle me-2"></i>Complete KYC
                            </a>
                        <?php else: ?>
                            <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i>KYC Verified</span>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Stats Cards -->
                    <div class="row g-4 mb-4">
                        <div class="col-md-3">
                            <div class="stat-card">
                                <div class="icon" style="background: #e3f2fd; color: #1976d2;">
                                    <i class="fas fa-wallet"></i>
                                </div>
                                <div class="stat-info">
                                    <h4><?= formatCurrency($wallet['balance'] ?? 0) ?></h4>
                                    <p>Available Balance</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="stat-card">
                                <div class="icon" style="background: #e8f5e9; color: #388e3c;">
                                    <i class="fas fa-chart-line"></i>
                                </div>
                                <div class="stat-info">
                                    <h4><?= formatCurrency($totalInvested) ?></h4>
                                    <p>Total Invested</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="stat-card">
                                <div class="icon" style="background: #fff3e0; color: #f57c00;">
                                    <i class="fas fa-calendar-check"></i>
                                </div>
                                <div class="stat-info">
                                    <h4><?= formatCurrency($monthlyReturn) ?></h4>
                                    <p>Monthly Return</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="stat-card">
                                <div class="icon" style="background: #fce4ec; color: #c2185b;">
                                    <i class="fas fa-piggy-bank"></i>
                                </div>
                                <div class="stat-info">
                                    <h4><?= formatCurrency($totalEarned) ?></h4>
                                    <p>Total Earned</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Quick Actions -->
                    <div class="row g-4 mb-4">
                        <div class="col-md-4">
                            <a href="<?= SITE_URL ?>/pages/invest.php" class="text-decoration-none">
                                <div class="card h-100 border-0 shadow-sm">
                                    <div class="card-body text-center py-4">
                                        <i class="fas fa-plus-circle text-success" style="font-size: 48px;"></i>
                                        <h5 class="mt-3">Make Investment</h5>
                                        <p class="text-muted mb-0">Start earning 9% returns</p>
                                    </div>
                                </div>
                            </a>
                        </div>
                        
                        <div class="col-md-4">
                            <a href="<?= SITE_URL ?>/pages/withdraw.php" class="text-decoration-none">
                                <div class="card h-100 border-0 shadow-sm">
                                    <div class="card-body text-center py-4">
                                        <i class="fas fa-arrow-up text-primary" style="font-size: 48px;"></i>
                                        <h5 class="mt-3">Withdraw Funds</h5>
                                        <p class="text-muted mb-0">Transfer to your bank</p>
                                    </div>
                                </div>
                            </a>
                        </div>
                        
                        <div class="col-md-4">
                            <a href="<?= SITE_URL ?>/pages/certificate.php" class="text-decoration-none">
                                <div class="card h-100 border-0 shadow-sm">
                                    <div class="card-body text-center py-4">
                                        <i class="fas fa-file-certificate text-warning" style="font-size: 48px;"></i>
                                        <h5 class="mt-3">Get Certificate</h5>
                                        <p class="text-muted mb-0">Download investment proof</p>
                                    </div>
                                </div>
                            </a>
                        </div>
                    </div>
                    
                    <!-- Active Investments -->
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white border-0">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Active Investments</h5>
                                <a href="<?= SITE_URL ?>/pages/investments.php" class="btn btn-sm btn-outline-primary">View All</a>
                            </div>
                        </div>
                        <div class="card-body">
                            <?php if (empty($investments)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-chart-line text-muted" style="font-size: 48px;"></i>
                                    <p class="text-muted mt-3">No active investments yet</p>
                                    <a href="<?= SITE_URL ?>/pages/invest.php" class="btn btn-primary">Start Investing</a>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Plan</th>
                                                <th>Amount</th>
                                                <th>Monthly Return</th>
                                                <th>Total Earned</th>
                                                <th>Next Payout</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($investments as $inv): ?>
                                                <?php
                                                $plan = $pdo->prepare("SELECT name FROM investment_plans WHERE id = ?");
                                                $plan->execute([$inv['plan_id']]);
                                                $planName = $plan->fetch();
                                                
                                                $nextPayout = date('d M Y', strtotime('+1 month', strtotime($inv['investment_date'])));
                                                ?>
                                                <tr>
                                                    <td><strong><?= sanitize($planName['name']) ?></strong></td>
                                                    <td><?= formatCurrency($inv['amount']) ?></td>
                                                    <td><?= formatCurrency($inv['monthly_return']) ?></td>
                                                    <td><?= formatCurrency($inv['total_earned']) ?></td>
                                                    <td><?= $nextPayout ?></td>
                                                    <td><span class="badge bg-success">Active</span></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Recent Transactions -->
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white border-0">
                            <h5 class="mb-0">Recent Transactions</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($transactions)): ?>
                                <div class="text-center py-4">
                                    <p class="text-muted mb-0">No transactions yet</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table">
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
                                                            <span class="text-success"><i class="fas fa-arrow-down me-1"></i>Monthly Return</span>
                                                        <?php else: ?>
                                                            <span class="text-primary"><i class="fas fa-arrow-up me-1"></i>Withdrawal</span>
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
                                                    <td><?= date('d M Y, h:i A', strtotime($txn['created_at'])) ?></td>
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
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
