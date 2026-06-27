<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'My Investments - SafeGrow';

if (!isLoggedIn()) {
    redirect(SITE_URL . '/pages/login.php');
}

$userId = $_SESSION['user_id'];
$pdo = getDB();

// Get all investments
$stmt = $pdo->prepare("
    SELECT i.*, p.name as plan_name, p.annual_return_rate, p.lock_in_period_months 
    FROM investments i 
    JOIN investment_plans p ON i.plan_id = p.id 
    WHERE i.user_id = ? 
    ORDER BY i.created_at DESC
");
$stmt->execute([$userId]);
$investments = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="mb-0">My Investments</h4>
                <p class="text-muted">View all your investments</p>
            </div>
            <a href="<?= SITE_URL ?>/pages/invest.php" class="btn btn-success">
                <i class="fas fa-plus me-2"></i>New Investment
            </a>
        </div>
        
        <?php if (empty($investments)): ?>
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-5">
                    <i class="fas fa-chart-line text-muted" style="font-size: 64px;"></i>
                    <h5 class="mt-3">No Investments Yet</h5>
                    <p class="text-muted">Start your investment journey today</p>
                    <a href="<?= SITE_URL ?>/pages/invest.php" class="btn btn-primary">Make First Investment</a>
                </div>
            </div>
        <?php else: ?>
            <div class="card border-0 shadow-sm">
                <div class="card-body p-0">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th>Plan</th>
                                <th>Amount</th>
                                <th>Return Rate</th>
                                <th>Monthly Return</th>
                                <th>Total Earned</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($investments as $inv): ?>
                                <?php
                                $statusColors = [
                                    'pending' => 'warning',
                                    'active' => 'success',
                                    'matured' => 'info',
                                    'withdrawn' => 'secondary'
                                ];
                                ?>
                                <tr>
                                    <td><strong><?= sanitize($inv['plan_name']) ?></strong></td>
                                    <td><?= formatCurrency($inv['amount']) ?></td>
                                    <td><?= number_format($inv['annual_return_rate'], 2) ?>%</td>
                                    <td class="text-success"><?= formatCurrency($inv['monthly_return']) ?></td>
                                    <td><?= formatCurrency($inv['total_earned']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $statusColors[$inv['status']] ?? 'secondary' ?>">
                                            <?= ucfirst($inv['status']) ?>
                                        </span>
                                    </td>
                                    <td><small><?= date('d M Y', strtotime($inv['created_at'])) ?></small></td>
                                    <td>
                                        <?php if ($inv['status'] !== 'pending'): ?>
                                            <a href="<?= SITE_URL ?>/pages/download-certificate.php?id=<?= $inv['id'] ?>" class="btn btn-sm btn-outline-primary" title="Download Certificate">
                                                <i class="fas fa-download"></i>
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
