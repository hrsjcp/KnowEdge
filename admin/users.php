<?php
/**
 * Admin - Manage Users
 * 
 * View and manage all registered users.
 */

$pageTitle = 'Manage Users';
$basePath = '';

require_once 'includes/header.php';
require_once __DIR__ . '/../config/database.php';

$pdo = getDbConnection();

// Handle actions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $userId = $_POST['user_id'] ?? '';
    
    if ($action === 'toggle_status' && $userId) {
        try {
            $stmt = $pdo->prepare("UPDATE users SET is_active = NOT is_active WHERE id = ?");
            $stmt->execute([$userId]);
            $message = 'User status updated successfully!';
            $messageType = 'success';
        } catch (PDOException $e) {
            $message = 'Failed to update user status.';
            $messageType = 'danger';
        }
    }
    
    if ($action === 'toggle_premium' && $userId) {
        try {
            $stmt = $pdo->prepare("UPDATE users SET is_premium = NOT is_premium WHERE id = ?");
            $stmt->execute([$userId]);
            $message = 'User premium status updated successfully!';
            $messageType = 'success';
        } catch (PDOException $e) {
            $message = 'Failed to update user premium status.';
            $messageType = 'danger';
        }
    }
    
    if ($action === 'delete' && $userId) {
        try {
            // Delete related records first
            $pdo->prepare("DELETE FROM user_attempts WHERE user_id = ?")->execute([$userId]);
            $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$userId]);
            $message = 'User deleted successfully!';
            $messageType = 'success';
        } catch (PDOException $e) {
            $message = 'Failed to delete user.';
            $messageType = 'danger';
        }
    }
}

// Get filter parameters
$status = $_GET['status'] ?? '';
$premium = $_GET['premium'] ?? '';
$search = $_GET['search'] ?? '';

// Build query
$where = ['1=1'];
$params = [];

if ($status === 'active') {
    $where[] = 'is_active = 1';
} elseif ($status === 'inactive') {
    $where[] = 'is_active = 0';
}

if ($premium === 'yes') {
    $where[] = 'is_premium = 1';
} elseif ($premium === 'no') {
    $where[] = 'is_premium = 0';
}

if ($search) {
    $where[] = '(username LIKE ? OR email LIKE ? OR full_name LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$whereClause = implode(' AND ', $where);

// Get users with attempt count
$usersStmt = $pdo->prepare("
    SELECT u.*, 
           COUNT(DISTINCT ua.id) as attempt_count,
           AVG(ua.percentage) as avg_score
    FROM users u
    LEFT JOIN user_attempts ua ON u.id = ua.user_id
    WHERE $whereClause
    GROUP BY u.id
    ORDER BY u.created_at DESC
");
$usersStmt->execute($params);
$users = $usersStmt->fetchAll();
?>

<!-- Alerts -->
<?php if ($message): ?>
    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
        <i class="bi bi-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
        <?php echo htmlspecialchars($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Filters -->
<div class="admin-card mb-4 pb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Search</label>
                <input type="text" class="form-control" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by username, email, or name...">
            </div>
            <div class="col-md-2">
                <label class="form-label">Status</label>
                <select class="form-select" name="status">
                    <option value="">All Status</option>
                    <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Premium</label>
                <select class="form-select" name="premium">
                    <option value="">All Users</option>
                    <option value="yes" <?php echo $premium === 'yes' ? 'selected' : ''; ?>>Premium</option>
                    <option value="no" <?php echo $premium === 'no' ? 'selected' : ''; ?>>Free</option>
                </select>
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <button type="submit" class="btn btn-admin me-2">
                    <i class="bi bi-search me-1"></i>Filter
                </button>
                <a href="users.php" class="btn btn-outline-secondary">Clear</a>
            </div>
        </form>
    </div>
</div>

<!-- Users Table -->
<div class="admin-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-people me-2"></i>Users (<?php echo count($users); ?>)</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover admin-table mb-0">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Email</th>
                        <th>Attempts</th>
                        <th>Avg Score</th>
                        <th>Status</th>
                        <th>Premium</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">
                                <i class="bi bi-inbox display-4 d-block mb-2"></i>
                                No users found
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="admin-avatar me-2" style="width: 40px; height: 40px; font-size: 0.875rem;">
                                            <?php echo strtoupper(substr($user['full_name'] ?: $user['username'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <div class="fw-semibold">
                                                <?php echo htmlspecialchars($user['full_name'] ?: $user['username']); ?>
                                                <?php if ($user['is_premium']): ?>
                                                    <i class="bi bi-star-fill text-warning ms-2" title="Premium Member"></i>
                                                <?php endif; ?>
                                            </div>
                                            <small class="text-muted">@<?php echo htmlspecialchars($user['username']); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><?php echo number_format($user['attempt_count']); ?></td>
                                <td>
                                    <?php if ($user['avg_score']): ?>
                                        <span class="badge bg-<?php echo $user['avg_score'] >= 70 ? 'success' : ($user['avg_score'] >= 50 ? 'warning' : 'danger'); ?>">
                                            <?php echo round($user['avg_score']); ?>%
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">N/A</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <button type="submit" class="badge bg-<?php echo $user['is_active'] ? 'success' : 'secondary'; ?> border-0" 
                                                style="cursor: pointer;">
                                            <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </button>
                                    </form>
                                </td>
                                <td>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="action" value="toggle_premium">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <button type="submit" class="badge bg-<?php echo $user['is_premium'] ? 'warning text-dark' : 'secondary'; ?> border-0" 
                                                style="cursor: pointer;">
                                            <?php echo $user['is_premium'] ? 'Premium' : 'Free'; ?>
                                        </button>
                                    </form>
                                </td>
                                <td>
                                    <small><?php echo date('M j, Y', strtotime($user['created_at'])); ?></small>
                                </td>
<td>
    <button type="button" class="btn btn-outline-danger btn-sm" title="Delete"
            onclick="confirmDelete(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars(addslashes($user['username'])); ?>')">
        <i class="bi bi-trash"></i>
    </button>
    <form method="POST" class="d-inline">
        <input type="hidden" name="action" value="toggle_status">
        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
        <?php if ($user['is_active']): ?>
            <button type="submit" class="btn btn-outline-warning btn-sm" title="Suspend User">
                <i class="bi bi-pause-circle"></i> Suspend
            </button>
        <?php else: ?>
            <button type="submit" class="btn btn-outline-success btn-sm" title="Activate User">
                <i class="bi bi-play-circle"></i> Activate
            </button>
        <?php endif; ?>
    </form>
</td>
</td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete the user "<span id="userName"></span>"?</p>
                <p class="text-danger"><small>This action cannot be undone. All test attempts will also be deleted.</small></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" class="d-inline">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="user_id" id="deleteUserId">
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function confirmDelete(userId, userName) {
    document.getElementById('deleteUserId').value = userId;
    document.getElementById('userName').textContent = userName;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}
</script>

<?php require_once 'includes/footer.php'; ?>