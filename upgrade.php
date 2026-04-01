<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

requireLogin();

$premiumUser = isPremiumUser();
$userId = getCurrentUserId();

// Handle premium upgrade (simplified - in production, integrate with payment gateway)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$premiumUser) {
    $pdo = getDBConnection();
    
    // Set subscription for 30 days from now
    $expiresAt = date('Y-m-d H:i:s', strtotime('+30 days'));
    
    // Update user's premium status
    $stmt = $pdo->prepare("UPDATE users SET is_premium = 1, subscription_expires_at = ? WHERE id = ?");
    $stmt->execute([$expiresAt, $userId]);
    
    // Record subscription history
    $stmt = $pdo->prepare("INSERT INTO subscription_history (user_id, expires_at, amount, status) VALUES (?, ?, 9.99, 'active')");
    $stmt->execute([$userId, $expiresAt]);
    
    // Refresh session
    refreshPremiumStatus();
    
    $success = "Successfully upgraded to Premium! You now have access to all tests.";
    $premiumUser = true;
}

include 'includes/header.php';
?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <h2 class="mb-4">
                <i class="fas fa-crown text-warning"></i> Upgrade to Premium
            </h2>
            
            <?php if (isset($success)): ?>
                <div class="alert alert-success" role="alert">
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>
            
            <?php if ($premiumUser): ?>
                <div class="alert alert-info" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    You are already a premium member! You have access to all tests.
                </div>
                <a href="tests.php" class="btn btn-primary">Browse All Tests</a>
            <?php else: ?>
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title">Premium Benefits</h5>
                        <ul class="list-unstyled">
                            <li><i class="fas fa-check text-success me-2"></i> Access to all premium tests</li>
                            <li><i class="fas fa-check text-success me-2"></i> Unlimited test attempts</li>
                            <li><i class="fas fa-check text-success me-2"></i> Detailed performance analytics</li>
                            <li><i class="fas fa-check text-success me-2"></i> Priority support</li>
                        </ul>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-body text-center">
                        <h4>30-Day Premium Access</h4>
                        <h2 class="text-primary my-3">$9.99</h2>
                        <p class="text-muted">Billed monthly</p>
                        
                        <form method="POST">
                            <button type="submit" class="btn btn-warning btn-lg">
                                <i class="fas fa-crown me-2"></i>Upgrade Now
                            </button>
                        </form>
                        
                        <p class="text-muted mt-3 small">
                            * This is a demo. In production, integrate with a payment gateway like Stripe or PayPal.
                        </p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>