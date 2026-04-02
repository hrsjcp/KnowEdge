<?php
/**
 * Admin Dashboard
 * 
 * Main dashboard page showing overview statistics and recent activity.
 */

$pageTitle = 'Dashboard';
$basePath = '';

require_once 'includes/header.php';
require_once __DIR__ . '/../config/database.php';

// Get additional stats
$pdo = getDbConnection();

// Recent users
$recentUsersStmt = $pdo->query("SELECT id, username, email, full_name, created_at FROM users ORDER BY created_at DESC LIMIT 5");
$recentUsers = $recentUsersStmt->fetchAll();

// Recent test attempts
$recentAttemptsStmt = $pdo->query("
    SELECT ua.*, u.username, t.title as test_title 
    FROM user_attempts ua 
    JOIN users u ON ua.user_id = u.id 
    JOIN tests t ON ua.test_id = t.id 
    ORDER BY ua.completed_at DESC 
    LIMIT 5
");
$recentAttempts = $recentAttemptsStmt->fetchAll();

// Top tests by attempts
$topTestsStmt = $pdo->query("
    SELECT t.id, t.title, t.category, COUNT(ua.id) as attempt_count, AVG(ua.percentage) as avg_score
    FROM tests t
    LEFT JOIN user_attempts ua ON t.id = ua.test_id
    WHERE t.is_active = 1
    GROUP BY t.id
    ORDER BY attempt_count DESC
    LIMIT 5
");
$topTests = $topTestsStmt->fetchAll();

// Category stats
$categoryStatsStmt = $pdo->query("
    SELECT category, COUNT(*) as test_count, 
           SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_count
    FROM tests 
    GROUP BY category 
    ORDER BY test_count DESC
    LIMIT 5
");
$categoryStats = $categoryStatsStmt->fetchAll();
?>

<!-- Stats Cards -->
<div class="row g-4 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex align-items-center">
                <div class="stat-icon bg-primary me-3">
                    <i class="bi bi-people-fill"></i>
                </div>
                <div>
                    <div class="stat-number"><?php echo number_format($adminStats['total_users']); ?></div>
                    <div class="stat-label">Total Users</div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex align-items-center">
                <div class="stat-icon bg-success me-3">
                    <i class="bi bi-list-check"></i>
                </div>
                <div>
                    <div class="stat-number"><?php echo number_format($adminStats['total_tests']); ?></div>
                    <div class="stat-label">Total Tests</div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex align-items-center">
                <div class="stat-icon bg-warning me-3">
                    <i class="bi bi-star-fill"></i>
                </div>
                <div>
                    <div class="stat-number"><?php echo number_format($adminStats['premium_users']); ?></div>
                    <div class="stat-label">Premium Users</div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="d-flex align-items-center">
                <div class="stat-icon bg-info me-3">
                    <i class="bi bi-clipboard-check"></i>
                </div>
                <div>
                    <div class="stat-number"><?php echo number_format($adminStats['total_attempts']); ?></div>
                    <div class="stat-label">Test Attempts</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Second Row Stats -->
<div class="row g-4 mb-4">
    <div class="col-sm-6 col-xl-6">
        <div class="stat-card">
            <div class="d-flex align-items-center">
                <div class="stat-icon bg-secondary me-3">
                    <i class="bi bi-check-circle-fill"></i>
                </div>
                <div>
                    <div class="stat-number"><?php echo number_format($adminStats['active_tests']); ?></div>
                    <div class="stat-label">Active Tests</div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-sm-6 col-xl-6">
        <div class="stat-card">
            <div class="d-flex align-items-center">
                <div class="stat-icon bg-danger me-3">
                    <i class="bi bi-person-plus-fill"></i>
                </div>
                <div>
                    <div class="stat-number"><?php echo number_format($adminStats['recent_users']); ?></div>
                    <div class="stat-label">New Users (7 days)</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Main Content Row -->
<div class="row g-4">
    <!-- Recent Users -->
    <div class="col-lg-6">
        <div class="admin-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-people me-2"></i>Recent Users</span>
                <a href="users.php" class="btn btn-sm btn-admin">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover admin-table mb-0">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Email</th>
                                <th>Joined</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentUsers as $user): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="admin-avatar me-2" style="width: 35px; height: 35px; font-size: 0.875rem;">
                                            <?php echo strtoupper(substr($user['full_name'] ?: $user['username'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <div class="fw-semibold"><?php echo htmlspecialchars($user['full_name'] ?: $user['username']); ?></div>
                                            <small class="text-muted">@<?php echo htmlspecialchars($user['username']); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td>
                                    <small><?php echo date('M j, Y', strtotime($user['created_at'])); ?></small>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Test Attempts -->
    <div class="col-lg-6">
        <div class="admin-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-clipboard-check me-2"></i>Recent Test Attempts</span>
                <a href="reports.php" class="btn btn-sm btn-admin">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover admin-table mb-0">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Test</th>
                                <th>Score</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentAttempts as $attempt): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($attempt['username']); ?></td>
                                <td>
                                    <small><?php echo htmlspecialchars(substr($attempt['test_title'], 0, 25)); ?><?php echo strlen($attempt['test_title']) > 25 ? '...' : ''; ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-<?php echo $attempt['percentage'] >= 70 ? 'success' : ($attempt['percentage'] >= 50 ? 'warning' : 'danger'); ?>">
                                        <?php echo round($attempt['percentage']); ?>%
                                    </span>
                                </td>
                                <td>
                                    <?php if ($attempt['passed']): ?>
                                        <span class="badge bg-success"><i class="bi bi-check"></i> Passed</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger"><i class="bi bi-x"></i> Failed</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Second Content Row -->
<div class="row g-4 mt-2">
    <!-- Top Tests -->
    <div class="col-lg-6">
        <div class="admin-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-trophy me-2"></i>Top Tests by Attempts</span>
                <a href="tests.php" class="btn btn-sm btn-admin">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover admin-table mb-0">
                        <thead>
                            <tr>
                                <th>Test</th>
                                <th>Category</th>
                                <th>Attempts</th>
                                <th>Avg Score</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($topTests as $test): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?php echo htmlspecialchars(substr($test['title'], 0, 30)); ?><?php echo strlen($test['title']) > 30 ? '...' : ''; ?></div>
                                </td>
                                <td>
                                    <span class="badge bg-primary"><?php echo htmlspecialchars($test['category']); ?></span>
                                </td>
                                <td><?php echo number_format($test['attempt_count']); ?></td>
                                <td>
                                    <?php if ($test['avg_score']): ?>
                                        <span class="badge bg-<?php echo $test['avg_score'] >= 70 ? 'success' : ($test['avg_score'] >= 50 ? 'warning' : 'danger'); ?>">
                                            <?php echo round($test['avg_score']); ?>%
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">N/A</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Category Stats -->
    <div class="col-lg-6">
        <div class="admin-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-tags me-2"></i>Categories Overview</span>
                <a href="categories.php" class="btn btn-sm btn-admin">Manage</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover admin-table mb-0">
                        <thead>
                            <tr>
                                <th>Category</th>
                                <th>Total Tests</th>
                                <th>Active</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categoryStats as $category): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?php echo htmlspecialchars($category['category']); ?></div>
                                </td>
                                <td><?php echo number_format($category['test_count']); ?></td>
                                <td><?php echo number_format($category['active_count']); ?></td>
                                <td>
                                    <?php if ($category['active_count'] > 0): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inactive</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>