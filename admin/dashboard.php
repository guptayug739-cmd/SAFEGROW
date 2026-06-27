<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Admin Dashboard - SafeGrow';

if (!isAdminLoggedIn()) {
    redirect(SITE_URL . '/admin/login.php');
}

$adminId = $_SESSION['admin_id'];
$adminRole = $_SESSION['admin_role'];
$pdo = getDB();

// Get stats
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$activeUsers = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'active'")->fetchColumn();
$kycPending = $pdo->query("SELECT COUNT(*) FROM users WHERE kyc_status = 'submitted'")->fetchColumn();
$totalInvestment = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM investments WHERE status = 'active'")->fetchColumn();
$totalPayouts = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payouts WHERE status = 'completed'")->fetchColumn();
$pendingWithdrawals = $pdo->query("SELECT COUNT(*) FROM withdrawals WHERE status = 'pending'")->fetchColumn();

// Get recent users
$recentUsers = $pdo->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 10")->fetchAll();

// Get recent investments
$recentInvestments = $pdo->query("
    SELECT i.*, u.name, u.email, p.name as plan_name 
    FROM investments i 
    JOIN users u ON i.user_id = u.id 
    JOIN investment_plans p ON i.plan_id = p.id 
    ORDER BY i.created_at DESC 
    LIMIT 10
")->fetchAll();

// Get pending KYC
$pendingKYC = $pdo->query("
    SELECT u.id, u.name, u.email, u.kyc_status, u.kyc_submitted_at 
    FROM users 
    WHERE kyc_status = 'submitted' 
    ORDER BY kyc_submitted_at DESC 
    LIMIT 10
")->fetchAll();

// Get pending withdrawals
$pendingWithdrawalRequests = $pdo->query("
    SELECT w.*, u.name, u.email 
    FROM withdrawals w 
    JOIN users u ON w.user_id = u.id 
    WHERE w.status = 'pending' 
    ORDER BY w.created_at DESC 
    LIMIT 10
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
        .stat-card { background: white; border-radius: 12px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .table { background: white; border-radius: 12px; overflow: hidden; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 sidebar p-0">
                <div class="p-3 text-center border-bottom border-secondary">
                    <h5 class="mb-0"><i class="fas fa-shield-halved me-2"></i>SafeGrow</h5>
                    <small>Admin Panel</small>
                </div>
                <nav class="nav flex-column">
                    <a href="<?= SITE_URL ?>/admin/dashboard.php" class="active"><i class="fas fa-home me-2"></i>Dashboard</a>
                    <a href="<?= SITE_URL ?>/admin/users.php"><i class="fas fa-users me-2"></i>Users</a>
                    <a href="<?= SITE_URL ?>/admin/investments.php"><i class="fas fa-chart-line me-2"></i>Investments</a>
                    <a href="<?= SITE_URL ?>/admin/kyc.php"><i class="fas fa-id-card me-2"></i>KYC Verification</a>
                    <a href="<?= SITE_URL ?>/admin/payouts.php"><i class="fas fa-calendar-check me-2"></i>Payouts</a>
                    <a href="<?= SITE_URL ?>/admin/withdrawals.php"><i class="fas fa-arrow-up me-2"></i>Withdrawals</a>
                    <a href="<?= SITE_URL ?>/admin/reports.php"><i class="fas fa-chart-bar me-2"></i>Reports</a>
                    <a href="<?= SITE_URL ?>/admin/settings.php"><i class="fas fa-cog me-2"></i>Settings</a>
                    <a href="<?= SITE_URL ?>/admin/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
                </nav>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10 p-4">
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4 class="mb-0">Dashboard</h4>
                    <div>
                        <span class="me-3">Welcome, <?= sanitize($_SESSION['admin_username']) ?></span>
                        <span class="badge bg-secondary"><?= ucfirst($adminRole) ?></span>
                    </div>
                </div>
                
                <!-- Stats -->
                <div class="row g-4 mb-4">
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <small class="text-muted">Total Users</small>
                                    <h3 class="mb-0"><?= number_format($totalUsers) ?></h3>
                                </div>
                                <div class="icon bg-primary text-white rounded p-2"><i class="fas fa-users"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <small class="text-muted">Active Users</small>
                                    <h3 class="mb-0"><?= number_format($activeUsers) ?></h3>
                                </div>
                                <div class="icon bg-success text-white rounded p-2"><i class="fas fa-user-check"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <small class="text-muted">Total Investment</small>
                                    <h3 class="mb-0">₹<?= number_format($totalInvestment) ?></h3>
                                </div>
                                <div class="icon bg-info text-white rounded p-2"><i class="fas fa-rupee-sign"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <small class="text-muted">Total Payouts</small>
                                    <h3 class="mb-0">₹<?= number_format($totalPayouts) ?></h3>
                                </div>
                                <div class="icon bg-warning text-white rounded p-2"><i class="fas fa-hand-holding-usd"></i></div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Pending Actions -->
                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white border-0 d-flex justify-content-between">
                                <h6 class="mb-0">Pending KYC (<?= count($pendingKYC) ?>)</h6>
                                <a href="<?= SITE_URL ?>/admin/kyc.php" class="btn btn-sm btn-outline-primary">View All</a>
                            </div>
                            <div class="card-body p-0">
                                <?php if (empty($pendingKYC)): ?>
                                    <p class="text-muted p-3 mb-0">No pending KYC</p>
                                <?php else: ?>
                                    <table class="table table-sm mb-0">
                                        <thead><tr><th>Name</th><th>Email</th><th>Date</th></tr></thead>
                                        <tbody>
                                            <?php foreach (array_slice($pendingKYC, 0, 5) as $k): ?>
                                                <tr>
                                                    <td><?= sanitize($k['name']) ?></td>
                                                    <td><small><?= sanitize($k['email']) ?></small></td>
                                                    <td><small><?= date('d M', strtotime($k['kyc_submitted_at'])) ?></small></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white border-0 d-flex justify-content-between">
                                <h6 class="mb-0">Pending Withdrawals (<?= $pendingWithdrawals ?>)</h6>
                                <a href="<?= SITE_URL ?>/admin/withdrawals.php" class="btn btn-sm btn-outline-primary">View All</a>
                            </div>
                            <div class="card-body p-0">
                                <?php if (empty($pendingWithdrawalRequests)): ?>
                                    <p class="text-muted p-3 mb-0">No pending withdrawals</p>
                                <?php else: ?>
                                    <table class="table table-sm mb-0">
                                        <thead><tr><th>User</th><th>Amount</th><th>Date</th></tr></thead>
                                        <tbody>
                                            <?php foreach (array_slice($pendingWithdrawalRequests, 0, 5) as $w): ?>
                                                <tr>
                                                    <td><?= sanitize($w['name']) ?></td>
                                                    <td>₹<?= number_format($w['amount']) ?></td>
                                                    <td><small><?= date('d M', strtotime($w['created_at'])) ?></small></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Investments -->
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-0">
                        <h6 class="mb-0">Recent Investments</h6>
                    </div>
                    <div class="card-body p-0">
                        <table class="table mb-0">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Plan</th>
                                    <th>Amount</th>
                                    <th>Monthly Return</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentInvestments as $inv): ?>
                                    <tr>
                                        <td><?= sanitize($inv['name']) ?></td>
                                        <td><?= sanitize($inv['plan_name']) ?></td>
                                        <td>₹<?= number_format($inv['amount']) ?></td>
                                        <td>₹<?= number_format($inv['monthly_return']) ?></td>
                                        <td>
                                            <?php
                                            $statusColors = ['pending' => 'warning', 'active' => 'success', 'matured' => 'info', 'withdrawn' => 'secondary'];
                                            ?>
                                            <span class="badge bg-<?= $statusColors[$inv['status']] ?? 'secondary' ?>">
                                                <?= ucfirst($inv['status']) ?>
                                            </span>
                                        </td>
                                        <td><small><?= date('d M Y', strtotime($inv['created_at'])) ?></small></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
