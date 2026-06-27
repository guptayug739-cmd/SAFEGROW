<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isLoggedIn()) {
    redirect(SITE_URL . '/pages/login.php');
}

$userId = $_SESSION['user_id'];
$investmentId = (int)($_GET['id'] ?? 0);

if (!$investmentId) {
    redirect(SITE_URL . '/pages/certificate.php');
}

$pdo = getDB();

$stmt = $pdo->prepare("SELECT i.*, p.name as plan_name, p.annual_return_rate, p.lock_in_period_months FROM investments i JOIN investment_plans p ON i.plan_id = p.id WHERE i.id = ? AND i.user_id = ?");
$stmt->execute([$investmentId, $userId]);
$investment = $stmt->fetch();

if (!$investment) {
    redirect(SITE_URL . '/pages/certificate.php');
}

$stmt = $pdo->prepare("SELECT name, email, phone FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Investment Certificate - SafeGrow</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f5f7fa; padding: 20px; }
        .certificate {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border: 8px double #1e3a5f;
            padding: 40px;
            text-align: center;
            position: relative;
        }
        .certificate::before {
            content: '';
            position: absolute;
            top: 20px;
            left: 20px;
            right: 20px;
            bottom: 20px;
            border: 2px solid #1e3a5f;
            pointer-events: none;
        }
        .logo {
            font-family: 'Playfair Display', serif;
            font-size: 32px;
            color: #1e3a5f;
            margin-bottom: 10px;
        }
        .title {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            color: #1e3a5f;
            margin-bottom: 10px;
        }
        .subtitle {
            color: #666;
            margin-bottom: 30px;
        }
        .content {
            margin: 30px 0;
        }
        .content p {
            margin: 15px 0;
            font-size: 16px;
        }
        .highlight {
            font-weight: 600;
            color: #1e3a5f;
        }
        .amount {
            font-size: 36px;
            font-weight: 700;
            color: #2ecc71;
            margin: 20px 0;
        }
        .details {
            display: flex;
            justify-content: space-around;
            margin: 30px 0;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        .detail-item small {
            color: #666;
            display: block;
        }
        .detail-item strong {
            font-size: 18px;
            color: #1e3a5f;
        }
        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: end;
        }
        .footer .left { text-align: left; }
        .footer .right { text-align: right; }
        .signature {
            font-family: 'Playfair Display', serif;
            font-style: italic;
            color: #1e3a5f;
        }
        .reg-number {
            font-size: 12px;
            color: #999;
            margin-top: 20px;
        }
        @media print {
            body { background: white; padding: 0; }
            .certificate { border: 4px double #1e3a5f; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="certificate">
        <div class="logo">
            <i class="fas fa-shield-halved"></i> SafeGrow
        </div>
        
        <div class="title">Investment Certificate</div>
        <div class="subtitle">This is to certify that</div>
        
        <div class="content">
            <p class="highlight" style="font-size: 24px;"><?= sanitize($user['name']) ?></p>
            <p>has made an investment in the <strong><?= sanitize($investment['plan_name']) ?></strong> plan</p>
        </div>
        
        <div class="amount">₹<?= number_format($investment['amount']) ?></div>
        
        <div class="details">
            <div class="detail-item">
                <small>Investment Date</small>
                <strong><?= date('d M Y', strtotime($investment['investment_date'])) ?></strong>
            </div>
            <div class="detail-item">
                <small>Maturity Date</small>
                <strong><?= date('d M Y', strtotime($investment['maturity_date'])) ?></strong>
            </div>
            <div class="detail-item">
                <small>Annual Return</small>
                <strong><?= number_format($investment['annual_return_rate'], 2) ?>%</strong>
            </div>
            <div class="detail-item">
                <small>Monthly Return</small>
                <strong>₹<?= number_format($investment['monthly_return']) ?></strong>
            </div>
        </div>
        
        <div class="content">
            <p>Transaction ID: <span class="highlight"><?= sanitize($investment['transaction_id']) ?></span></p>
            <p>This investment has a lock-in period of <strong><?= $investment['lock_in_period_months'] ?> months</strong> as per SEBI guidelines.</p>
        </div>
        
        <div class="footer">
            <div class="left">
                <div class="signature">SafeGrow</div>
                <small>SEBI Registered Investment Platform</small>
            </div>
            <div class="right">
                <div class="signature">Authorized Signature</div>
                <small>Date: <?= date('d M Y') ?></small>
            </div>
        </div>
        
        <div class="reg-number">
            Registration No: INP000000000 | This certificate is generated electronically and is valid without physical signature
        </div>
    </div>
    
    <div class="no-print" style="text-align: center; margin-top: 20px;">
        <button onclick="window.print()" class="btn btn-primary">
            <i class="fas fa-print me-2"></i>Print Certificate
        </button>
        <a href="<?= SITE_URL ?>/pages/certificate.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back
        </a>
    </div>
</body>
</html>
