<?php
/**
 * Profile Page
 * 
 * User profile page with edit functionality and statistics.
 */

$pageTitle = 'My Profile';
require_once 'includes/auth.php';

// Require login
requireLogin();

$errors = [];
$success = '';
$user = getCurrentUser();
$stats = getUserStats($user['id']);
$isPremiumUser = isPremiumUser();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_profile') {
        $data = [
            'full_name' => trim($_POST['full_name'] ?? ''),
            'bio' => trim($_POST['bio'] ?? ''),
            'phone' => trim($_POST['phone'] ?? ''),
            'date_of_birth' => $_POST['date_of_birth'] ?? '',
            'gender' => $_POST['gender'] ?? 'Prefer not to say',
            'country' => trim($_POST['country'] ?? ''),
            'city' => trim($_POST['city'] ?? '')
        ];
        
        $result = updateProfile($user['id'], $data);
        
        if ($result['success']) {
            $success = $result['message'];
            $user = getCurrentUser(); // Refresh user data
        } else {
            $errors[] = $result['message'];
        }
    } elseif ($_POST['action'] === 'change_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        if (empty($current_password)) {
            $errors[] = 'Current password is required.';
        }
        
        if (empty($new_password)) {
            $errors[] = 'New password is required.';
        } elseif (strlen($new_password) < 6) {
            $errors[] = 'New password must be at least 6 characters long.';
        }
        
        if ($new_password !== $confirm_password) {
            $errors[] = 'New passwords do not match.';
        }
        
        if (empty($errors)) {
            $result = changePassword($user['id'], $current_password, $new_password);
            
            if ($result['success']) {
                $success = $result['message'];
            } else {
                $errors[] = $result['message'];
            }
        }
    } elseif ($_POST['action'] === 'cancel_subscription') {
        try {
            $pdo = getDbConnection();
            
            // Update user's premium status
            $stmt = $pdo->prepare("UPDATE users SET is_premium = 0, subscription_expires_at = NULL WHERE id = ?");
            $stmt->execute([$user['id']]);
            
            // Update subscription history
            $stmt = $pdo->prepare("
                UPDATE subscription_history 
                SET status = 'cancelled' 
                WHERE user_id = ? AND status = 'active'
            ");
            $stmt->execute([$user['id']]);
            
            $success = 'Your premium subscription has been cancelled. You will lose access to premium tests immediately.';
            $isPremiumUser = false;
            $user = getCurrentUser();
        } catch (Exception $e) {
            $errors[] = 'Failed to cancel subscription. Please try again.';
        }
    }
}

include 'includes/header.php';
?>

<div class="container py-5">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Profile</li>
                </ol>
            </nav>
            <h1 class="fw-bold">
                <i class="bi bi-person-circle me-2"></i>My Profile
            </h1>
        </div>
    </div>

    <!-- Success Message -->
    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle me-2"></i><?php echo htmlspecialchars($success); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Error Messages -->
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle me-2"></i>
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Left Column - Profile Card -->
        <div class="col-lg-4 mb-4">
            <!-- Profile Card -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body text-center p-4">
                    <div class="mb-3">
                        <img src="<?php echo htmlspecialchars($user['avatar_url']); ?>" 
                             alt="Profile Avatar" 
                             class="rounded-circle" 
                             width="120" 
                             height="120"
                             style="object-fit: cover;">
                    </div>
                    <h4 class="fw-bold mb-1"><?php echo htmlspecialchars($user['full_name'] ?: $user['username']); ?></h4>
                    <p class="text-muted mb-2">@<?php echo htmlspecialchars($user['username']); ?></p>
                    <p class="text-muted small mb-3">
                        <i class="bi bi-envelope me-1"></i><?php echo htmlspecialchars($user['email']); ?>
                    </p>
                    <div class="d-flex justify-content-center gap-2">
                        <?php if ($isPremiumUser): ?>
                            <span class="badge bg-warning text-dark">
                                <i class="bi bi-star-fill me-1"></i>Premium Member
                            </span>
                        <?php else: ?>
                            <span class="badge bg-primary">
                                <i class="bi bi-star me-1"></i>Member
                            </span>
                        <?php endif; ?>
                        <?php if ($user['is_email_verified']): ?>
                            <span class="badge bg-success">
                                <i class="bi bi-check-circle me-1"></i>Verified
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Statistics Card -->
            <div class="card shadow-sm border-0">
                <div class="card-header bg-transparent border-0 pb-0">
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-bar-chart me-2"></i>Statistics
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-4 mb-3">
                            <div class="display-6 fw-bold text-primary"><?php echo $stats['total_attempts']; ?></div>
                            <small class="text-muted">Attempts</small>
                        </div>
                        <div class="col-4 mb-3">
                            <div class="display-6 fw-bold text-success"><?php echo $stats['passed_tests']; ?></div>
                            <small class="text-muted">Passed</small>
                        </div>
                        <div class="col-4 mb-3">
                            <div class="display-6 fw-bold text-info"><?php echo $stats['avg_score']; ?>%</div>
                            <small class="text-muted">Avg Score</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Account Info Card -->
            <div class="card shadow-sm border-0 mt-4">
                <div class="card-header bg-transparent border-0 pb-0">
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-info-circle me-2"></i>Account Info
                    </h6>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        <li class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">Member Since</span>
                            <span class="fw-semibold"><?php echo date('M d, Y', strtotime($user['created_at'])); ?></span>
                        </li>
                        <li class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">Last Login</span>
                            <span class="fw-semibold">
                                <?php echo $user['last_login'] ? date('M d, Y H:i', strtotime($user['last_login'])) : 'Never'; ?>
                            </span>
                        </li>
                        <li class="d-flex justify-content-between py-2">
                            <span class="text-muted">Status</span>
                            <span class="badge bg-success">Active</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Right Column - Profile Details & Settings -->
        <div class="col-lg-8">
            <!-- Profile Edit Section -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-transparent border-0 py-3">
                    <h5 class="fw-bold mb-0">
                        <i class="bi bi-person-gear me-2"></i>Edit Profile
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="profile.php">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="full_name" class="form-label">Full Name</label>
                                <input type="text" class="form-control" id="full_name" name="full_name" 
                                       value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>"
                                       placeholder="John Doe">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" class="form-control" id="username" 
                                       value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                                <div class="form-text">Username cannot be changed.</div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" class="form-control" id="email" 
                                   value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                            <div class="form-text">Email cannot be changed.</div>
                        </div>

                        <div class="mb-3">
                            <label for="bio" class="form-label">Bio</label>
                            <textarea class="form-control" id="bio" name="bio" rows="3" 
                                      placeholder="Tell us about yourself..."><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" id="phone" name="phone" 
                                       value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>"
                                       placeholder="+1 234 567 8900">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="date_of_birth" class="form-label">Date of Birth</label>
                                <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" 
                                       value="<?php echo htmlspecialchars($user['date_of_birth'] ?? ''); ?>">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="gender" class="form-label">Gender</label>
                                <select class="form-select" id="gender" name="gender">
                                    <option value="Prefer not to say" <?php echo ($user['gender'] ?? '') === 'Prefer not to say' ? 'selected' : ''; ?>>Prefer not to say</option>
                                    <option value="Male" <?php echo ($user['gender'] ?? '') === 'Male' ? 'selected' : ''; ?>>Male</option>
                                    <option value="Female" <?php echo ($user['gender'] ?? '') === 'Female' ? 'selected' : ''; ?>>Female</option>
                                    <option value="Other" <?php echo ($user['gender'] ?? '') === 'Other' ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="country" class="form-label">Country</label>
                                <input type="text" class="form-control" id="country" name="country" 
                                       value="<?php echo htmlspecialchars($user['country'] ?? ''); ?>"
                                       placeholder="United States">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="city" class="form-label">City</label>
                            <input type="text" class="form-control" id="city" name="city" 
                                   value="<?php echo htmlspecialchars($user['city'] ?? ''); ?>"
                                   placeholder="New York">
                        </div>

                        <div class="d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save me-2"></i>Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Change Password Section -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-transparent border-0 py-3">
                    <h5 class="fw-bold mb-0">
                        <i class="bi bi-key me-2"></i>Change Password
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="profile.php">
                        <input type="hidden" name="action" value="change_password">
                        
                        <div class="mb-3">
                            <label for="current_password" class="form-label">Current Password</label>
                            <input type="password" class="form-control" id="current_password" name="current_password" 
                                   placeholder="Enter current password" required>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="new_password" class="form-label">New Password</label>
                                <input type="password" class="form-control" id="new_password" name="new_password" 
                                       placeholder="Enter new password" required>
                                <div class="form-text">Minimum 6 characters.</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="confirm_password" class="form-label">Confirm New Password</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                       placeholder="Confirm new password" required>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-key me-2"></i>Change Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Premium Subscription Section -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-transparent border-0 py-3">
                    <h5 class="fw-bold mb-0">
                        <i class="bi bi-star me-2"></i>Premium Subscription
                    </h5>
                </div>
                <div class="card-body">
                    <?php if ($isPremiumUser): ?>
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <div class="d-flex align-items-center mb-3">
                                    <i class="bi bi-star-fill text-warning me-2" style="font-size: 1.5rem;"></i>
                                    <div>
                                        <h6 class="fw-bold mb-0 text-success">Premium Member</h6>
                                        <small class="text-muted">
                                            <?php if (!empty($user['subscription_expires_at'])): ?>
                                                Subscription expires: <?php echo date('M d, Y', strtotime($user['subscription_expires_at'])); ?>
                                            <?php else: ?>
                                                Lifetime membership
                                            <?php endif; ?>
                                        </small>
                                    </div>
                                </div>
                                <p class="text-muted small mb-0">
                                    <i class="bi bi-check-circle text-success me-1"></i>
                                    You have access to all premium tests and features.
                                </p>
                            </div>
                            <div class="col-md-4 text-md-end mt-3 mt-md-0">
                                <form method="POST" action="profile.php" onsubmit="return confirm('Are you sure you want to cancel your premium subscription? You will lose access to premium tests immediately.');">
                                    <input type="hidden" name="action" value="cancel_subscription">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">
                                        <i class="bi bi-x-circle me-1"></i>Cancel Subscription
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <div class="d-flex align-items-center mb-3">
                                    <i class="bi bi-star text-muted me-2" style="font-size: 1.5rem;"></i>
                                    <div>
                                        <h6 class="fw-bold mb-0">Not a Premium Member</h6>
                                        <small class="text-muted">Upgrade to access all premium tests.</small>
                                    </div>
                                </div>
                                <p class="text-muted small mb-0">
                                    <i class="bi bi-info-circle me-1"></i>
                                    Premium members get access to all tests, unlimited attempts, and detailed analytics.
                                </p>
                            </div>
                            <div class="col-md-4 text-md-end mt-3 mt-md-0">
                                <a href="upgrade.php" class="btn btn-warning btn-sm">
                                    <i class="bi bi-star-fill me-1"></i>Upgrade Now
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Activity Section -->
            <div class="card shadow-sm border-0">
                <div class="card-header bg-transparent border-0 py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0">
                        <i class="bi bi-clock-history me-2"></i>Recent Activity
                    </h5>
                    <a href="tests.php" class="btn btn-sm btn-outline-primary">Browse Tests</a>
                </div>
                <div class="card-body">
                    <?php if (empty($stats['recent_attempts'])): ?>
                        <div class="text-center py-4">
                            <i class="bi bi-inbox text-muted" style="font-size: 3rem;"></i>
                            <p class="text-muted mt-3 mb-0">No test attempts yet.</p>
                            <p class="text-muted small">Start taking tests to see your activity here.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Test</th>
                                        <th>Category</th>
                                        <th>Score</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($stats['recent_attempts'] as $attempt): ?>
                                        <tr>
                                            <td>
                                                <a href="test-result.php?attemptId=<?php echo (int)$attempt['id']; ?>" class="text-decoration-none fw-semibold">
                                                    <?php echo htmlspecialchars($attempt['title']); ?>
                                                </a>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary"><?php echo htmlspecialchars($attempt['category']); ?></span>
                                            </td>
                                            <td>
                                                <span class="fw-semibold"><?php echo number_format($attempt['percentage'], 1); ?>%</span>
                                            </td>
                                            <td>
                                                <?php if ($attempt['passed']): ?>
                                                    <span class="badge bg-success"><i class="bi bi-check me-1"></i>Passed</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger"><i class="bi bi-x me-1"></i>Not Passed</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-muted small">
                                                <?php echo date('M d, Y', strtotime($attempt['completed_at'])); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>