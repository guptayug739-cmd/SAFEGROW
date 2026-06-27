<?php
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'SafeGrow - SEBI Registered Investment Platform';

require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <h1>Invest with Confidence</h1>
                <p class="lead mb-4">Earn 9% yearly return with monthly income. SEBI Registered | RBI Compliant | Secure Platform</p>
                
                <div class="d-flex gap-3 justify-content-center flex-wrap">
                    <a href="<?= SITE_URL ?>/pages/register.php" class="btn btn-success btn-lg">Start Investing</a>
                    <a href="<?= SITE_URL ?>/pages/plans.php" class="btn btn-outline-light btn-lg">View Plans</a>
                </div>
                
                <div class="mt-4 security-badge">
                    <i class="fas fa-shield-alt"></i>
                    <span>SEBI Registered Investment Advisor</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="py-5">
    <div class="container">
        <div class="text-center mb-5">
            <h2>Why Choose SafeGrow?</h2>
            <p class="text-muted">Secure, Transparent, and Compliant Investment Platform</p>
        </div>
        
        <div class="row g-4">
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="icon" style="background: #e3f2fd; color: #1976d2;">
                        <i class="fas fa-shield-halved"></i>
                    </div>
                    <div class="stat-info">
                        <h4>SEBI Registered</h4>
                        <p>Fully compliant with SEBI regulations</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="icon" style="background: #e8f5e9; color: #388e3c;">
                        <i class="fas fa-percent"></i>
                    </div>
                    <div class="stat-info">
                        <h4>9% Returns</h4>
                        <p>Guaranteed monthly payouts</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="icon" style="background: #fff3e0; color: #f57c00;">
                        <i class="fas fa-lock"></i>
                    </div>
                    <div class="stat-info">
                        <h4>Secure Platform</h4>
                        <p>Bank-grade security encryption</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Investment Plans -->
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
                    <div class="investment-card <?= $isFeatured ? 'featured' : '' ?>">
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
                        
                        <a href="<?= SITE_URL ?>/pages/register.php?plan=<?= $plan['slug'] ?>" class="btn <?= $isFeatured ? 'btn-success' : 'btn-primary' ?> w-100">
                            Invest Now
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- How It Works -->
<section class="py-5">
    <div class="container">
        <div class="text-center mb-5">
            <h2>How It Works</h2>
            <p class="text-muted">Simple, transparent investment process</p>
        </div>
        
        <div class="row g-4">
            <div class="col-md-3">
                <div class="text-center">
                    <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center" style="width: 80px; height: 80px; font-size: 32px; font-weight: 700;">1</div>
                    <h5 class="mt-3">Register</h5>
                    <p class="text-muted">Create your account with KYC verification</p>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="text-center">
                    <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center" style="width: 80px; height: 80px; font-size: 32px; font-weight: 700;">2</div>
                    <h5 class="mt-3">Choose Plan</h5>
                    <p class="text-muted">Select an investment plan that suits you</p>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="text-center">
                    <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center" style="width: 80px; height: 80px; font-size: 32px; font-weight: 700;">3</div>
                    <h5 class="mt-3">Invest</h5>
                    <p class="text-muted">Make payment via secure payment gateway</p>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="text-center">
                    <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center" style="width: 80px; height: 80px; font-size: 32px; font-weight: 700;">4</div>
                    <h5 class="mt-3">Earn Returns</h5>
                    <p class="text-muted">Receive monthly returns directly to your wallet</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Compliance Section -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <h2>SEBI & RBI Compliant</h2>
                <p class="text-muted">We operate under strict regulatory guidelines to protect your investments.</p>
                
                <div class="d-flex gap-3 flex-wrap">
                    <div class="security-badge">
                        <i class="fas fa-check-circle"></i>
                        <span>SEBI Registered</span>
                    </div>
                    <div class="security-badge">
                        <i class="fas fa-check-circle"></i>
                        <span>RBI Compliant</span>
                    </div>
                    <div class="security-badge">
                        <i class="fas fa-check-circle"></i>
                        <span>KYC Verified</span>
                    </div>
                </div>
                
                <ul class="list-unstyled mt-4">
                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Transparent fee structure</li>
                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Regular compliance audits</li>
                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Secure data protection</li>
                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Regulated investment processes</li>
                </ul>
            </div>
            
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Legal Disclaimer</h5>
                        <p class="card-text small text-muted">
                            SafeGrow is a SEBI registered investment platform (Registration No: INP000000000). 
                            All investments are subject to market risks. Past performance does not guarantee future results. 
                            Please read all scheme documents and terms carefully before investing.
                        </p>
                        <a href="<?= SITE_URL ?>/pages/terms.php" class="btn btn-outline-primary btn-sm">Read Full Terms</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
