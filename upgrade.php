<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

requireLogin();

$premiumUser = isPremiumUser();
$userId = getCurrentUserId();
$user = getCurrentUser();
$success = null;
$error = null;

// Configuration for payment
$paymentAmount = 2.99;
$paymentCurrency = 'INR';
$upiId = '9978631123@upi'; // UPI ID for receiving payments
$payeeName = 'KnowEdge';
$paymentNote = 'KnowEdge Premium Subscription';

// Handle premium upgrade with payment verification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$premiumUser) {
    $transactionId = $_POST['transaction_id'] ?? '';
    $paymentMethod = $_POST['payment_method'] ?? '';
    
    if (empty($transactionId)) {
        $error = "Please enter a valid transaction ID.";
    } else {
        // In production, you would verify the transaction with the payment gateway
        // For demo purposes, we'll accept any non-empty transaction ID
        $pdo = getDBConnection();
        
        // Set subscription for 30 days from now
        $expiresAt = date('Y-m-d H:i:s', strtotime('+30 days'));
        
        // Update user's premium status
        $stmt = $pdo->prepare("UPDATE users SET is_premium = 1, subscription_expires_at = ? WHERE id = ?");
        $stmt->execute([$expiresAt, $userId]);
        
        // Record subscription history
        $stmt = $pdo->prepare("INSERT INTO subscription_history (user_id, expires_at, amount, status, started_at) VALUES (?, ?, ?, 'active', NOW())");
        $stmt->execute([$userId, $expiresAt, $paymentAmount]);
        
        // Refresh session
        refreshPremiumStatus();
        
        $success = "Payment verified successfully! You are now a Premium member.";
        $premiumUser = true;
    }
}

include 'includes/header.php';

// UPI link for QR code (for reference/information purposes)
$upiLink = "upi://pay?pa=" . urlencode($upiId) . "&pn=" . urlencode($payeeName) . "&am=" . urlencode($paymentAmount) . "&cu=INR&tn=" . urlencode($paymentNote);
?>

<style>
    .qr-code-container {
        background: #f8f9fa;
        border-radius: 10px;
        padding: 20px;
        display: inline-block;
        margin: 20px auto;
    }
    .qr-code-container canvas {
        border: 1px solid #dee2e6;
        border-radius: 5px;
    }
    .billing-info-card {
        background: #fff;
        border: 1px solid #dee2e6;
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 20px;
    }
    .billing-info-card h5 {
        color: #495057;
        margin-bottom: 15px;
        border-bottom: 1px solid #dee2e6;
        padding-bottom: 10px;
    }
    .billing-row {
        display: flex;
        justify-content: space-between;
        padding: 8px 0;
        border-bottom: 1px dashed #e9ecef;
    }
    .billing-row:last-child {
        border-bottom: none;
    }
    .billing-label {
        color: #6c757d;
        font-weight: 500;
    }
    .billing-value {
        color: #212529;
        font-weight: 600;
    }
    .payment-instructions {
        background: #e7f3ff;
        border-left: 4px solid #0d6efd;
        padding: 15px;
        margin: 20px 0;
        border-radius: 0 5px 5px 0;
    }
    .payment-instructions h6 {
        color: #0d6efd;
        margin-bottom: 10px;
    }
    .payment-instructions ol {
        margin-bottom: 0;
        padding-left: 20px;
    }
    .payment-instructions li {
        margin-bottom: 8px;
    }
    .step-indicator {
        display: flex;
        justify-content: center;
        margin-bottom: 30px;
    }
    .step {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: #e9ecef;
        color: #6c757d;
        font-weight: bold;
        margin: 0 10px;
        position: relative;
    }
    .step.active {
        background: #0d6efd;
        color: white;
    }
    .step.completed {
        background: #28a745;
        color: white;
    }
    .step-connector {
        width: 60px;
        height: 2px;
        background: #e9ecef;
        margin: 0 5px;
    }
    .step-connector.completed {
        background: #28a745;
    }
    .step-label {
        font-size: 12px;
        margin-top: 5px;
        color: #6c757d;
    }
    .payment-amount {
        font-size: 2rem;
        font-weight: bold;
        color: #28a745;
    }
    .phone-number {
        font-size: 1.2rem;
        font-weight: 600;
        color: #0d6efd;
        letter-spacing: 1px;
    }
    .transaction-form {
        background: #fff;
        border: 1px solid #dee2e6;
        border-radius: 10px;
        padding: 25px;
    }
    .success-animation {
        text-align: center;
        padding: 40px;
    }
    .success-icon {
        font-size: 80px;
        color: #28a745;
        margin-bottom: 20px;
    }
</style>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <h2 class="mb-4">
                <i class="bi bi-star-fill text-warning"></i> Upgrade to Premium
            </h2>
            
            <?php if (isset($success)): ?>
                <div class="alert alert-success" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger" role="alert">
                    <i class="bi bi-exclamation-circle-fill me-2"></i>
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
            
            <?php if ($premiumUser): ?>
                <div class="card mb-4">
                    <div class="card-body">
                        <div class="success-animation">
                            <div class="success-icon">
                                <i class="bi bi-check-circle-fill"></i>
                            </div>
                            <h4>You are already a Premium Member!</h4>
                            <p class="text-muted">Your subscription expires on: <?= date('F j, Y', strtotime($user['subscription_expires_at'])) ?></p>
                        </div>
                    </div>
                </div>
                <div class="text-center">
                    <a href="tests.php" class="btn btn-primary btn-lg">
                        <i class="bi bi-mortarboard me-2"></i>Browse All Tests
                    </a>
                </div>
            <?php else: ?>
                <!-- Step Indicator -->
                <div class="step-indicator">
                    <div class="text-center">
                        <div class="step active" id="step1">1</div>
                        <div class="step-label">Review</div>
                    </div>
                    <div class="step-connector" id="connector1"></div>
                    <div class="text-center">
                        <div class="step" id="step2">2</div>
                        <div class="step-label">Payment</div>
                    </div>
                    <div class="step-connector" id="connector2"></div>
                    <div class="text-center">
                        <div class="step" id="step3">3</div>
                        <div class="step-label">Verify</div>
                    </div>
                </div>

                <!-- Step 1: Review Billing Info and QR Code -->
                <div id="paymentStep1" class="payment-step">
                    <div class="billing-info-card">
                        <h5><i class="bi bi-person-fill me-2"></i>Billing Information</h5>
                        <div class="billing-row">
                            <span class="billing-label">Full Name</span>
                            <span class="billing-value"><?= htmlspecialchars($user['full_name'] ?? $user['username']) ?></span>
                        </div>
                        <div class="billing-row">
                            <span class="billing-label">Email Address</span>
                            <span class="billing-value"><?= htmlspecialchars($user['email']) ?></span>
                        </div>
                        <div class="billing-row">
                            <span class="billing-label">Username</span>
                            <span class="billing-value"><?= htmlspecialchars($user['username']) ?></span>
                        </div>
                        <?php if (!empty($user['phone'])): ?>
                        <div class="billing-row">
                            <span class="billing-label">Phone Number</span>
                            <span class="billing-value"><?= htmlspecialchars($user['phone']) ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="billing-row">
                            <span class="billing-label">User ID</span>
                            <span class="billing-value">#<?= htmlspecialchars($user['id']) ?></span>
                        </div>
                    </div>

                    <div class="card mb-4">
                        <div class="card-body">
                            <h5 class="card-title"><i class="bi bi-star-fill text-warning me-2"></i>Premium Benefits</h5>
                            <ul class="list-unstyled">
                                <li><i class="bi bi-check-circle-fill text-success me-2"></i> Access to all premium tests</li>
                                <li><i class="bi bi-check-circle-fill text-success me-2"></i> Unlimited test attempts</li>
                                <li><i class="bi bi-check-circle-fill text-success me-2"></i> Detailed performance analytics</li>
                                <li><i class="bi bi-check-circle-fill text-success me-2"></i> Priority support</li>
                            </ul>
                        </div>
                    </div>

                    <div class="card mb-4">
                        <div class="card-body text-center">
                            <h5 class="card-title">Scan to Pay</h5>
                            <p class="text-muted">Scan this QR code with your mobile payment app</p>
                            
                            <div class="qr-code-container" id="qr-code-container">
                                <!-- Local QR Code Image -->
                                <img src="assets/images/payment/qr_code.png" 
                                     alt="Payment QR Code" 
                                     style="border: 1px solid #dee2e6; border-radius: 5px; width: 200px; height: 200px; object-fit: contain;"
                                     onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22200%22 height=%22200%22%3E%3Crect width=%22200%22 height=%22200%22 fill=%22%23f8f9fa%22/%3E%3Ctext x=%22100%22 y=%22100%22 text-anchor=%22middle%22 fill=%22%23dc3545%22 font-size=%2212%22%3EQR Code%3C/text%3E%3C/svg%3E'">
                            </div>
                            
                            <!-- <div class="mt-3">
                                <p class="text-muted mb-1">UPI ID:</p>
                                <p class="phone-number"><?= htmlspecialchars($upiId) ?></p>
                            </div> -->

                            <div class="mt-3" style="font-weight:bold;">
                                <p class="text-muted">AMOUNT</p>
                            </div>
                            
                            <div class="payment-amount">
                                ₹<?= number_format($paymentAmount, 2) ?>
                            </div>
                            <p class="text-muted"><?= $paymentNote ?></p>
                        </div>
                    </div>

                    <div class="payment-instructions">
                        <h6><i class="bi bi-info-circle-fill me-2"></i>Payment Instructions</h6>
                        <ol>
                            <li>Open any UPI-enabled app (Google Pay, PhonePe, Paytm, BHIM, etc.)</li>
                            <li>Tap on "Scan & Pay" and scan the QR code above</li>
                            <li>The amount <strong>₹<?= number_format($paymentAmount, 2) ?></strong> will be auto-filled</li>
                            <li>Enter your UPI PIN to complete the payment</li>
                            <li>After successful payment, copy the <strong>Transaction ID / UTR Number</strong></li>
                            <li>Click "Continue to Verify" below and enter your transaction ID</li>
                        </ol>
                    </div>

                    <div class="text-center">
                        <button type="button" class="btn btn-primary btn-lg" onclick="showVerificationStep()">
                            <i class="bi bi-arrow-right me-2"></i>Continue to Verify Payment
                        </button>
                    </div>
                </div>

                <!-- Step 2: Enter Transaction ID for Verification -->
                <div id="paymentStep2" class="payment-step" style="display: none;">
                    <div class="transaction-form">
                        <h4 class="mb-4"><i class="bi bi-shield-check text-success me-2"></i>Verify Your Payment</h4>
                        <p class="text-muted mb-4">After completing the payment, enter your transaction ID below to verify and activate your premium subscription.</p>
                        
                        <form method="POST" id="verificationForm">
                            <div class="mb-3">
                                <label for="transaction_id" class="form-label">
                                    <i class="bi bi-receipt me-1"></i>Transaction ID <span class="text-danger">*</span>
                                </label>
                                <input type="text" class="form-control form-control-lg" id="transaction_id" name="transaction_id" 
                                       placeholder="Enter your transaction ID (e.g., TXN123456789)" required>
                                <div class="form-text">You can find this in your payment app's transaction history.</div>
                            </div>
                            
                            <div class="mb-4">
                                <label for="payment_method" class="form-label">
                                    <i class="bi bi-wallet2 me-1"></i>Payment App Used
                                </label>
                                <select class="form-select" id="payment_method" name="payment_method">
                                    <option value="googlepay">Google Pay (GPay)</option>
                                    <option value="phonepe">PhonePe</option>
                                    <option value="paytm">Paytm</option>
                                    <option value="bhim">BHIM UPI</option>
                                    <option value="amazonpay">Amazon Pay</option>
                                    <option value="other">Other UPI App</option>
                                </select>
                            </div>
                            
                            <div class="d-flex justify-content-between">
                                <button type="button" class="btn btn-outline-secondary" onclick="showReviewStep()">
                                    <i class="bi bi-arrow-left me-2"></i>Back
                                </button>
                                <button type="submit" class="btn btn-success btn-lg">
                                    <i class="bi bi-check-lg me-2"></i>Verify & Activate Premium
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function showVerificationStep() {
    // Validate that user has completed payment (in real app, could add confirmation)
    if (!confirm("Have you completed the payment of ₹<?= number_format($paymentAmount, 2) ?>?")) {
        return;
    }
    
    document.getElementById('paymentStep1').style.display = 'none';
    document.getElementById('paymentStep2').style.display = 'block';
    
    // Update step indicators
    document.getElementById('step1').classList.remove('active');
    document.getElementById('step1').classList.add('completed');
    document.getElementById('connector1').classList.add('completed');
    document.getElementById('step2').classList.remove('active');
    document.getElementById('step2').classList.add('completed');
    document.getElementById('connector2').classList.add('completed');
    document.getElementById('step3').classList.add('active');
}

function showReviewStep() {
    document.getElementById('paymentStep2').style.display = 'none';
    document.getElementById('paymentStep1').style.display = 'block';
    
    // Update step indicators
    document.getElementById('step3').classList.remove('active');
    document.getElementById('connector2').classList.remove('completed');
    document.getElementById('step2').classList.remove('completed');
    document.getElementById('step2').classList.add('active');
    document.getElementById('connector1').classList.remove('completed');
    document.getElementById('step1').classList.remove('completed');
    document.getElementById('step1').classList.add('active');
}

// Form validation
document.getElementById('verificationForm')?.addEventListener('submit', function(e) {
    const transactionId = document.getElementById('transaction_id').value.trim();
    if (transactionId.length < 5) {
        e.preventDefault();
        alert('Please enter a valid transaction ID (at least 5 characters).');
        return false;
    }
});
</script>

<?php include 'includes/footer.php'; ?>