<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Terms & Conditions - SafeGrow';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="py-5">
    <div class="container">
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <h1 class="mb-4">Terms & Conditions</h1>
                
                <div class="card border-0 shadow-sm">
                    <div class="card-body" style="max-height: 70vh; overflow-y: auto;">
                        <h5>1. Acceptance of Terms</h5>
                        <p class="text-muted">By accessing and using SafeGrow, you accept and agree to be bound by the terms and provision of this agreement.</p>
                        
                        <h5 class="mt-4">2. SEBI Disclaimer</h5>
                        <p class="text-muted">
                            SafeGrow is a SEBI registered investment platform (Registration No: INP000000000). 
                            All investments are subject to market risks. Past performance does not guarantee future results. 
                            Please read all scheme documents and terms carefully before investing.
                        </p>
                        
                        <h5 class="mt-4">3. KYC Requirements</h5>
                        <p class="text-muted">
                            All users must complete KYC verification as mandated by RBI and SEBI. 
                            Investment will only be allowed after successful KYC verification.
                        </p>
                        
                        <h5 class="mt-4">4. Investment Terms</h5>
                        <ul class="text-muted">
                            <li>Minimum investment: ₹10,000</li>
                            <li>Lock-in period: 12 months</li>
                            <li>Returns: 9% per annum (subject to terms)</li>
                            <li>Monthly payouts: Credited to wallet on 1st of each month</li>
                        </ul>
                        
                        <h5 class="mt-4">5. Withdrawal Policy</h5>
                        <p class="text-muted">
                            Withdrawals can be processed after lock-in period. Processing time: 2-3 business days. 
                            A nominal fee may apply as per platform policy.
                        </p>
                        
                        <h5 class="mt-4">6. Security</h5>
                        <p class="text-muted">
                            We employ industry-standard security measures including SSL encryption, 
                            2FA authentication, and secure payment gateways.
                        </p>
                        
                        <h5 class="mt-4">7. Limitation of Liability</h5>
                        <p class="text-muted">
                            SafeGrow shall not be liable for any direct, indirect, incidental, 
                            or consequential damages arising from the use of this platform.
                        </p>
                        
                        <h5 class="mt-4">8. Contact</h5>
                        <p class="text-muted">
                            For queries, contact support@safegrow.com or call +91 1800 123 4567.
                        </p>
                        
                        <hr>
                        <p class="text-muted small">Last updated: <?= date('d M Y') ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
