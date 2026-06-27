<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'KYC Verification - SafeGrow';

if (!isLoggedIn()) {
    redirect(SITE_URL . '/pages/login.php');
}

$userId = $_SESSION['user_id'];
$pdo = getDB();

// Get user KYC status
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// Get KYC documents
$stmt = $pdo->prepare("SELECT * FROM kyc_documents WHERE user_id = ?");
$stmt->execute([$userId]);
$documents = $stmt->fetchAll();

// Get bank details
$stmt = $pdo->prepare("SELECT * FROM bank_details WHERE user_id = ?");
$stmt->execute([$userId]);
$bankDetails = $stmt->fetch();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verifyToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $action = $_POST['action'];
        
        if ($action === 'upload_document') {
            $docType = sanitize($_POST['document_type'] ?? '');
            $docNumber = sanitize($_POST['document_number'] ?? '');
            
            if (empty($docType) || empty($docNumber)) {
                $error = 'Please provide all required information.';
            } elseif (!isset($_FILES['document']) || $_FILES['document']['error'] !== UPLOAD_ERR_OK) {
                $error = 'Please upload a document.';
            } else {
                $allowedTypes = ['image/jpeg', 'image/png', 'application/pdf'];
                $fileType = $_FILES['document']['type'];
                
                if (!in_array($fileType, $allowedTypes)) {
                    $error = 'Only JPG, PNG, and PDF files are allowed.';
                } else {
                    $extension = pathinfo($_FILES['document']['name'], PATHINFO_EXTENSION);
                    $filename = $docType . '_' . $userId . '_' . time() . '.' . $extension;
                    $uploadPath = UPLOAD_PATH . $filename;
                    
                    if (move_uploaded_file($_FILES['document']['tmp_name'], $uploadPath)) {
                        // Check if document already exists
                        $stmt = $pdo->prepare("SELECT id FROM kyc_documents WHERE user_id = ? AND document_type = ?");
                        $stmt->execute([$userId, $docType]);
                        $existing = $stmt->fetch();
                        
                        if ($existing) {
                            $stmt = $pdo->prepare("UPDATE kyc_documents SET document_path = ?, document_number = ?, status = 'pending', created_at = NOW() WHERE id = ?");
                            $stmt->execute([$filename, $docNumber, $existing['id']]);
                        } else {
                            $stmt = $pdo->prepare("INSERT INTO kyc_documents (user_id, document_type, document_path, document_number) VALUES (?, ?, ?, ?)");
                            $stmt->execute([$userId, $docType, $filename, $docNumber]);
                        }
                        
                        // Update user KYC status
                        $stmt = $pdo->prepare("UPDATE users SET kyc_status = 'submitted', kyc_submitted_at = NOW() WHERE id = ?");
                        $stmt->execute([$userId]);
                        
                        logActivity($userId, 'kyc_upload', "Uploaded $docType document");
                        
                        $success = 'Document uploaded successfully. Pending verification.';
                        $_SESSION['kyc_status'] = 'submitted';
                        
                        // Refresh data
                        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                        $stmt->execute([$userId]);
                        $user = $stmt->fetch();
                        
                        $stmt = $pdo->prepare("SELECT * FROM kyc_documents WHERE user_id = ?");
                        $stmt->execute([$userId]);
                        $documents = $stmt->fetchAll();
                    } else {
                        $error = 'Failed to upload document. Please try again.';
                    }
                }
            }
        }
        
        if ($action === 'save_bank_details') {
            $bankName = sanitize($_POST['bank_name'] ?? '');
            $accountNumber = sanitize($_POST['account_number'] ?? '');
            $confirmAccount = sanitize($_POST['confirm_account_number'] ?? '');
            $ifscCode = sanitize($_POST['ifsc_code'] ?? '');
            $accountHolder = sanitize($_POST['account_holder_name'] ?? '');
            
            if (empty($bankName) || empty($accountNumber) || empty($ifscCode) || empty($accountHolder)) {
                $error = 'Please fill all bank details.';
            } elseif ($accountNumber !== $confirmAccount) {
                $error = 'Account numbers do not match.';
            } else {
                // Check if bank details already exist
                if ($bankDetails) {
                    $stmt = $pdo->prepare("UPDATE bank_details SET bank_name = ?, account_number = ?, ifsc_code = ?, account_holder_name = ? WHERE user_id = ?");
                    $stmt->execute([$bankName, $accountNumber, $ifscCode, $accountHolder, $userId]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO bank_details (user_id, bank_name, account_number, ifsc_code, account_holder_name) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$userId, $bankName, $accountNumber, $ifscCode, $accountHolder]);
                }
                
                logActivity($userId, 'bank_details', 'Bank details saved');
                
                $success = 'Bank details saved successfully.';
                
                $stmt = $pdo->prepare("SELECT * FROM bank_details WHERE user_id = ?");
                $stmt->execute([$userId]);
                $bankDetails = $stmt->fetch();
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
                    <h4>KYC Verification</h4>
                    <p class="text-muted">Complete your KYC to start investing</p>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= sanitize($error) ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?= sanitize($success) ?></div>
                <?php endif; ?>
                
                <!-- KYC Status -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-0">
                        <h5 class="mb-0">KYC Status</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span class="text-muted">Current Status:</span>
                                <?php
                                $statusColors = [
                                    'pending' => 'warning',
                                    'submitted' => 'info',
                                    'verified' => 'success',
                                    'rejected' => 'danger'
                                ];
                                ?>
                                <span class="badge bg-<?= $statusColors[$user['kyc_status']] ?> ms-2">
                                    <?= ucfirst($user['kyc_status']) ?>
                                </span>
                            </div>
                            
                            <?php if ($user['kyc_status'] === 'rejected'): ?>
                                <a href="#documents" class="btn btn-danger btn-sm">Re-submit Documents</a>
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($user['kyc_status'] === 'submitted'): ?>
                            <div class="alert alert-info mt-3 mb-0">
                                <i class="fas fa-info-circle me-2"></i>
                                Your documents are under review. This typically takes 24-48 hours.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Required Documents -->
                <div class="card border-0 shadow-sm mb-4" id="documents">
                    <div class="card-header bg-white border-0">
                        <h5 class="mb-0">Upload Documents</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
                            <input type="hidden" name="csrf_token" value="<?= generateToken() ?>">
                            <input type="hidden" name="action" value="upload_document">
                            
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Document Type</label>
                                    <select class="form-select" name="document_type" required>
                                        <option value="">Select document</option>
                                        <option value="pan">PAN Card</option>
                                        <option value="aadhaar">Aadhaar Card</option>
                                    </select>
                                </div>
                                
                                <div class="col-md-6">
                                    <label class="form-label">Document Number</label>
                                    <input type="text" class="form-control" name="document_number" required placeholder="Enter document number">
                                </div>
                                
                                <div class="col-12">
                                    <label class="form-label">Upload Document</label>
                                    <div class="file-upload">
                                        <input type="file" class="file-upload-input" name="document" accept=".jpg,.jpeg,.png,.pdf" required>
                                        <div class="file-label">Click to upload or drag and drop</div>
                                        <div class="file-preview"></div>
                                        <small class="text-muted">JPG, PNG or PDF (Max 5MB)</small>
                                    </div>
                                </div>
                                
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary">Upload Document</button>
                                </div>
                            </div>
                        </form>
                        
                        <!-- Uploaded Documents -->
                        <?php if (!empty($documents)): ?>
                            <hr class="my-4">
                            <h6 class="mb-3">Uploaded Documents</h6>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Document</th>
                                            <th>Number</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($documents as $doc): ?>
                                            <tr>
                                                <td><?= ucfirst($doc['document_type']) ?></td>
                                                <td><?= sanitize($doc['document_number']) ?></td>
                                                <td>
                                                    <span class="badge bg-<?= $statusColors[$doc['status']] ?? 'secondary' ?>">
                                                        <?= ucfirst($doc['status']) ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Bank Details -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-0">
                        <h5 class="mb-0">Bank Account Details</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" class="needs-validation" novalidate>
                            <input type="hidden" name="csrf_token" value="<?= generateToken() ?>">
                            <input type="hidden" name="action" value="save_bank_details">
                            
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Bank Name</label>
                                    <input type="text" class="form-control" name="bank_name" required value="<?= sanitize($bankDetails['bank_name'] ?? '') ?>" placeholder="e.g., State Bank of India">
                                </div>
                                
                                <div class="col-md-6">
                                    <label class="form-label">IFSC Code</label>
                                    <input type="text" class="form-control" name="ifsc_code" required value="<?= sanitize($bankDetails['ifsc_code'] ?? '') ?>" placeholder="e.g., SBIN0001234">
                                </div>
                                
                                <div class="col-md-6">
                                    <label class="form-label">Account Number</label>
                                    <input type="text" class="form-control" name="account_number" required value="<?= sanitize($bankDetails['account_number'] ?? '') ?>" placeholder="Enter account number">
                                </div>
                                
                                <div class="col-md-6">
                                    <label class="form-label">Confirm Account Number</label>
                                    <input type="text" class="form-control" name="confirm_account_number" required placeholder="Confirm account number">
                                </div>
                                
                                <div class="col-12">
                                    <label class="form-label">Account Holder Name</label>
                                    <input type="text" class="form-control" name="account_holder_name" required value="<?= sanitize($bankDetails['account_holder_name'] ?? '') ?>" placeholder="As per bank records">
                                </div>
                                
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary">Save Bank Details</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Compliance Note -->
                <div class="card border-0 bg-light">
                    <div class="card-body">
                        <h6><i class="fas fa-shield-alt me-2"></i>SEBI & RBI Compliance</h6>
                        <p class="small text-muted mb-0">
                            Your KYC information is stored securely and used only for regulatory compliance purposes as mandated by SEBI and RBI. 
                            We follow strict data protection guidelines to safeguard your personal information.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
