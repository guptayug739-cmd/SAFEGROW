<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Investment Certificates - SafeGrow';

if (!isLoggedIn()) {
    redirect(SITE_URL . '/pages/login.php');
}

$userId = $_SESSION['user_id'];
$pdo = getDB();

// Get all investments
$stmt = $pdo->prepare("SELECT i.*, p.name as plan_name, p.annual_return_rate, p.lock_in_period_months FROM investments i JOIN investment_plans p ON i.plan_id = p.id WHERE i.user_id = ? AND i.status != 'pending' ORDER BY i.created_at DESC");
$stmt->execute([$userId]);
$investments = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-container">
    <div class="container">
        <div class="row">
            <div class="col-lg-10 mx-auto">
                <div class="text-center mb-4">
                    <h4>Investment Certificates</h4>
                    <p class="text-muted">Download your investment proof certificates</p>
                </div>
                
                <?php if (empty($investments)): ?>
                    <div class="card border-0 shadow-sm">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-file-certificate text-muted" style="font-size: 64px;"></i>
                            <p class="text-muted mt-3">No investment certificates yet</p>
                            <a href="<?= SITE_URL ?>/pages/invest.php" class="btn btn-primary">Make First Investment</a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="row g-4">
                        <?php foreach ($investments as $inv): ?>
                            <div class="col-md-6">
                                <div class="card border-0 shadow-sm">
                                    <div class="card-header bg-white border-0">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <h6 class="mb-0"><?= sanitize($inv['plan_name']) ?></h6>
                                            <span class="badge bg-<?= $inv['status'] === 'active' ? 'success' : 'secondary' ?>">
                                                <?= ucfirst($inv['status']) ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <div class="row mb-3">
                                            <div class="col-6">
                                                <small class="text-muted">Investment Amount</small>
                                                <h5 class="mb-0">₹<?= number_format($inv['amount']) ?></h5>
                                            </div>
                                            <div class="col-6">
                                                <small class="text-muted">Monthly Return</small>
                                                <h5 class="mb-0 text-success">₹<?= number_format($inv['monthly_return']) ?></h5>
                                            </div>
                                        </div>
                                        <div class="row mb-3">
                                            <div class="col-6">
                                                <small class="text-muted">Investment Date</small>
                                                <p class="mb-0"><?= date('d M Y', strtotime($inv['investment_date'])) ?></p>
                                            </div>
                                            <div class="col-6">
                                                <small class="text-muted">Maturity Date</small>
                                                <p class="mb-0"><?= date('d M Y', strtotime($inv['maturity_date'])) ?></p>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-6">
                                                <small class="text-muted">Transaction ID</small>
                                                <p class="mb-0"><small><?= sanitize($inv['transaction_id']) ?></small></p>
                                            </div>
                                            <div class="col-6">
                                                <small class="text-muted">Return Rate</small>
                                                <p class="mb-0"><?= number_format($inv['annual_return_rate'], 2) ?>% p.a.</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-footer bg-white border-0">
                                        <a href="<?= SITE_URL ?>/pages/download-certificate.php?id=<?= $inv['id'] ?>" class="btn btn-outline-primary btn-sm w-100">
                                            <i class="fas fa-download me-2"></i>Download Certificate
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
