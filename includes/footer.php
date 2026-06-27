    </main>
    
    <?php if (!defined('NO_NAV')): ?>
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <h5><i class="fas fa-shield-halved me-2"></i>SafeGrow</h5>
                    <p class="mb-0">SEBI Registered Investment Platform</p>
                    <p class="small text-white-50">Registration No: INP000000000</p>
                </div>
                <div class="col-md-4 mb-4">
                    <h6>Quick Links</h6>
                    <ul class="list-unstyled">
                        <li><a href="<?= SITE_URL ?>/pages/plans.php" class="text-white-50 text-decoration-none">Investment Plans</a></li>
                        <li><a href="<?= SITE_URL ?>/pages/about.php" class="text-white-50 text-decoration-none">About Us</a></li>
                        <li><a href="<?= SITE_URL ?>/pages/kyc.php" class="text-white-50 text-decoration-none">KYC</a></li>
                        <li><a href="<?= SITE_URL ?>/pages/terms.php" class="text-white-50 text-decoration-none">Terms & Conditions</a></li>
                    </ul>
                </div>
                <div class="col-md-4 mb-4">
                    <h6>Contact Us</h6>
                    <ul class="list-unstyled text-white-50">
                        <li><i class="fas fa-envelope me-2"></i>support@safegrow.com</li>
                        <li><i class="fas fa-phone me-2"></i>+91 1800 123 4567</li>
                        <li><i class="fas fa-map-marker-alt me-2"></i>Mumbai, Maharashtra, India</li>
                    </ul>
                </div>
            </div>
            <hr class="bg-white-50">
            <div class="row">
                <div class="col-md-6">
                    <p class="mb-0 small">&copy; <?= date('Y') ?> SafeGrow. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-0 small text-white-50">SEBI Registration | RBI Compliant | Secure Platform</p>
                </div>
            </div>
        </div>
    </footer>
    <?php endif; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="<?= SITE_URL ?>/assets/js/main.js"></script>
    
    <?php if (isset($extraScripts)): ?>
        <?= $extraScripts ?>
    <?php endif; ?>
</body>
</html>
