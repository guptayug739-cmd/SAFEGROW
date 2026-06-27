<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'New Investment - SafeGrow';

if (!isLoggedIn()) {
    redirect(SITE_URL . '/pages/login.php');
}

$userId = $_SESSION['user_id'];
$pdo = getDB();

// Get user details and KYC status
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// Check KYC status
if ($user['kyc_status'] !== 'verified' && $user['kyc_status'] !== 'submitted') {
    redirect(SITE_URL . '/pages/kyc.php');
}

// Get plans
$plans = $pdo->query("SELECT * FROM investment_plans WHERE status = 'active' ORDER BY min_amount ASC")->fetchAll();

// Get selected plan from URL
$selectedPlanSlug = $_GET['plan'] ?? '';
$selectedPlan = null;
foreach ($plans as $plan) {
    if ($plan['slug'] === $selectedPlanSlug) {
        $selectedPlan = $plan;
        break;
    }
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $planId = (int)($_POST['plan_id'] ?? 0);
        $amount = (float)($_POST['amount'] ?? 0);
        $paymentMethod = sanitize($_POST['payment_method'] ?? '');
        
        if (empty($planId) || empty($amount) || empty($paymentMethod)) {
            $error = 'Please fill all fields.';
        } else {
            // Get plan details
            $stmt = $pdo->prepare("SELECT * FROM investment_plans WHERE id = ? AND status = 'active'");
            $stmt->execute([$planId]);
            $plan = $stmt->fetch();
            
            if (!$plan) {
                $error = 'Invalid plan selected.';
            } elseif ($amount < $plan['min_amount']) {
                $error = 'Minimum investment amount is ₹' . number_format($plan['min_amount']);
            } elseif ($plan['max_amount'] && $amount > $plan['max_amount']) {
                $error = 'Maximum investment amount is ₹' . number_format($plan['max_amount']);
            } else {
                // Calculate returns
                $annualRate = $plan['annual_return_rate'];
                $monthlyReturn = calculateMonthlyReturn($amount, $annualRate);
                $transactionId = generateTransactionId('INV');
                $lockInMonths = $plan['lock_in_period_months'];
                
                // Create investment record (pending payment)
                $stmt = $pdo->prepare("INSERT INTO investments (user_id, plan_id, amount, annual_rate, monthly_return, status, investment_date, maturity_date, payment_method, transaction_id) VALUES (?, ?, ?, ?, ?, 'pending', NOW(), DATE_ADD(NOW(), INTERVAL ? MONTH), ?, ?)");
                $stmt->execute([$userId, $planId, $amount, $annualRate, $monthlyReturn, $lockInMonths, $paymentMethod, $transactionId]);
                
                $investmentId = $pdo->lastInsertId();
                
                // In production, redirect to payment gateway
                // For demo, we'll simulate successful payment
                
                // Simulate payment success
                $paymentRef = generateTransactionId('PAY');
                
                $stmt = $pdo->prepare("UPDATE investments SET status = 'active', payment_reference = ? WHERE id = ?");
                $stmt->execute([$paymentRef, $investmentId]);
                
                logActivity($userId, 'investment', "New investment of ₹$amount in {$plan['name']}");
                
                $success = 'Investment successful! Your investment is now active.';
                
                // Redirect to investments page after a brief delay
                header("Refresh: 2;url=" . SITE_URL . '/pages/investments.php');
            }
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
                    <h4>Make New Investment</h4>
                    <p class="text-muted">Choose a plan and invest to start earning returns</p>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= sanitize($error) ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?= sanitize($success) ?></div>
                <?php endif; ?>
                
                <form method="POST" class="needs-validation" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= generateToken() ?>">
                    
                    <!-- Select Plan -->
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white border-0">
                            <h5 class="mb-0">Select Plan</h5>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <?php foreach ($plans as $plan): ?>
                                    <div class="col-md-4">
                                        <div class="form-check investment-plan-option">
                                            <input class="form-check-input" type="radio" name="plan_id" id="plan_<?= $plan['id'] ?>" value="<?= $plan['id'] ?>" <?= $selectedPlan && $selectedPlan['id'] == $plan['id'] ? 'checked' : '' ?> required>
                                            <label class="form-check-label w-100" for="plan_<?= $plan['id'] ?>">
                                                <div class="card h-100 border">
                                                    <div class="card-body text-center">
                                                        <h6 class="mb-1"><?= sanitize($plan['name']) ?></h6>
                                                        <div class="text-success fw-bold"><?= number_format($plan['annual_return_rate'], 2) ?>%</div>
                                                        <small class="text-muted">₹<?= number_format($plan['min_amount']) ?> min</small>
                                                    </div>
                                                </div>
                                            </label>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Investment Amount -->
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white border-0">
                            <h5 class="mb-0">Investment Amount</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label for="amount" class="form-label">Amount (₹)</label>
                                <input type="number" class="form-control form-control-lg" id="amount" name="amount" required min="10000" step="1000" value="<?= $selectedPlan ? $selectedPlan['min_amount'] : '' ?>" placeholder="Enter investment amount">
                                <div class="form-text">Minimum: ₹10,000</div>
                            </div>
                            
                            <?php if ($selectedPlan): ?>
                                <input type="hidden" id="returnRate" value="<?= $selectedPlan['annual_return_rate'] ?>">
                                <div class="alert alert-info">
                                    <div class="row align-items-center">
                                        <div class="col-md-6">
                                            <small>Monthly Return:</small>
                                            <h5 class="mb-0" id="monthlyReturn">₹0.00</h5>
                                        </div>
                                        <div class="col-md-6">
                                            <small>Lock-in Period:</small>
                                            <h5 class="mb-0"><?= $selectedPlan['lock_in_period_months'] ?> Months</h5>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Payment Method -->
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white border-0">
                            <h5 class="mb-0">Payment Method</h5>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="payment_method" id="pm_upi" value="upi" required>
                                        <label class="form-check-label" for="pm_upi">
                                            <i class="fas fa-mobile-alt me-2"></i>UPI
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="payment_method" id="pm_netbanking" value="netbanking" required>
                                        <label class="form-check-label" for="pm_netbanking">
                                            <i class="fas fa-university me-2"></i>Net Banking
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="payment_method" id="pm_card" value="debit_card" required>
                                        <label class="form-check-label" for="pm_card">
                                            <i class="fas fa-credit-card me-2"></i>Debit Card
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Terms -->
                    <div class="form-check mb-4">
                        <input type="checkbox" class="form-check-input" id="terms" required>
                        <label class="form-check-label" for="terms">
                            I agree to the <a href="<?= SITE_URL ?>/pages/terms.php" target="_blank">Terms & Conditions</a> and understand that investments have a lock-in period.
                        </label>
                    </div>
                    
                    <button type="submit" class="btn btn-success btn-lg w-100">
                        <i class="fas fa-lock me-2"></i>Pay Securely & Invest
                    </button>
                    
                    <p class="text-center text-muted small mt-3">
                        <i class="fas fa-shield-alt me-1"></i>
                        Secure payment powered by Razorpay
                    </p>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
