<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Investment Plans - SafeGrow';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="py-5 bg-light">
    <div class="container">
        <div class="text-center mb-5">
            <h2>Investment Plans</h2>
            <p class="text-muted">Choose a plan that suits your investment goals</p>
        </div>
        
        <div class="row g-4 justify-content-center">
            <?php
            $pdo = getDB();
            $plans = $pdo->query("SELECT * FROM investment_plans WHERE status = 'active' ORDER BY min_amount ASC")->fetchAll();
            
            foreach ($plans as $index => $plan):
                $features = json_decode($plan['features'] ?? '[]', true);
                $isFeatured = $index === 1;
            ?>
                <div class="col-md-4">
                    <div class="investment-card <?= $isFeatured ? 'featured' : '' ?>" data-plan-id="<?= $plan['id'] ?>" data-min-amount="<?= $plan['min_amount'] ?>">
                        <?php if ($isFeatured): ?>
                            <span class="badge bg-primary">Most Popular</span>
                        <?php endif; ?>
                        
                        <div class="plan-name"><?= sanitize($plan['name']) ?></div>
                        <div class="return-rate">
                            <?= number_format($plan['annual_return_rate'], 2) ?>%
                            <span>/year</span>
                        </div>
                        <div class="min-invest">
                            Min. Investment: ₹<?= number_format($plan['min_amount']) ?>
                            <?php if ($plan['max_amount']): ?>
                                - ₹<?= number_format($plan['max_amount']) ?>
                            <?php else: ?>
                                +
                            <?php endif; ?>
                        </div>
                        
                        <ul class="features-list">
                            <?php foreach ($features as $feature): ?>
                                <li><i class="fas fa-check-circle me-2"></i><?= sanitize($feature) ?></li>
                            <?php endforeach; ?>
                            <li><i class="fas fa-calendar me-2"></i><?= $plan['lock_in_period_months'] ?> months lock-in</li>
                        </ul>
                        
                        <?php if (isLoggedIn()): ?>
                            <a href="<?= SITE_URL ?>/pages/invest.php?plan=<?= $plan['slug'] ?>" class="btn <?= $isFeatured ? 'btn-success' : 'btn-primary' ?> w-100">
                                Invest Now
                            </a>
                        <?php else: ?>
                            <a href="<?= SITE_URL ?>/pages/register.php?plan=<?= $plan['slug'] ?>" class="btn <?= $isFeatured ? 'btn-success' : 'btn-primary' ?> w-100">
                                Get Started
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Info Section -->
        <div class="row mt-5">
            <div class="col-lg-8 mx-auto">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title">Important Information</h5>
                        <ul class="list-unstyled">
                            <li class="mb-2"><i class="fas fa-check text-success me-2"></i>All investments are SEBI registered</li>
                            <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Monthly returns are credited to your wallet</li>
                            <li class="mb-2"><i class="fas fa-check text-success me-2"></i>You can withdraw after lock-in period</li>
                            <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Digital investment certificate provided</li>
                            <li class="mb-0"><i class="fas fa-check text-success me-2"></i>24/7 customer support available</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
