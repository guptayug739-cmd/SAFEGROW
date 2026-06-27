<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'About Us - SafeGrow';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="py-5">
    <div class="container">
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <h1 class="mb-4">About SafeGrow</h1>
                
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body">
                        <h5>Our Mission</h5>
                        <p class="text-muted">
                            SafeGrow is a SEBI registered investment platform dedicated to providing secure, transparent, and compliant investment opportunities to Indian investors. Our mission is to make quality investment products accessible to everyone while maintaining the highest standards of regulatory compliance.
                        </p>
                    </div>
                </div>
                
                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body">
                                <h5><i class="fas fa-shield-alt text-primary me-2"></i>SEBI Registered</h5>
                                <p class="text-muted mb-0">We are a SEBI registered investment advisor (Registration No: INP000000000) operating under strict regulatory guidelines.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body">
                                <h5><i class="fas fa-lock text-success me-2"></i>Secure Platform</h5>
                                <p class="text-muted mb-0">Bank-grade security with SSL encryption, 2FA authentication, and secure payment gateways.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body">
                                <h5><i class="fas fa-hand-holding-usd text-warning me-2"></i>Transparent</h5>
                                <p class="text-muted mb-0">Clear fee structure, regular updates, and complete transaction history for complete transparency.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body">
                                <h5><i class="fas fa-headset text-info me-2"></i>24/7 Support</h5>
                                <p class="text-muted mb-0">Dedicated customer support team available round the clock to assist you with any queries.</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h5>Compliance</h5>
                        <p class="text-muted mb-3">SafeGrow strictly adheres to all regulatory requirements:</p>
                        <ul class="list-unstyled">
                            <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>SEBI (Investment Advisers) Regulations, 2013</li>
                            <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>RBI KYC Guidelines</li>
                            <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Information Technology Act, 2000</li>
                            <li class="mb-0"><i class="fas fa-check-circle text-success me-2"></i>Data Protection guidelines</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
