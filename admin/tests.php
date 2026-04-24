<?php
/**
 * Admin - Manage Tests
 * 
 * View, edit, and manage all tests.
 */

$pageTitle = 'Manage Tests';
$basePath = '';

require_once 'includes/header.php';
require_once __DIR__ . '/../config/database.php';

$pdo = getDbConnection();

// Handle actions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $testId = $_POST['test_id'] ?? '';
    
    if ($action === 'toggle_status' && $testId) {
        try {
            $stmt = $pdo->prepare("UPDATE tests SET is_active = NOT is_active WHERE id = ?");
            $stmt->execute([$testId]);
            $message = 'Test status updated successfully!';
            $messageType = 'success';
        } catch (PDOException $e) {
            $message = 'Failed to update test status.';
            $messageType = 'danger';
        }
    }
    
    if ($action === 'toggle_premium' && $testId) {
        try {
            $stmt = $pdo->prepare("UPDATE tests SET is_premium = NOT is_premium WHERE id = ?");
            $stmt->execute([$testId]);
            $message = 'Test premium status updated successfully!';
            $messageType = 'success';
        } catch (PDOException $e) {
            $message = 'Failed to update test premium status.';
            $messageType = 'danger';
        }
    }
    
    if ($action === 'delete' && $testId) {
        try {
            // Delete related records first
            $pdo->prepare("DELETE FROM questions WHERE test_id = ?")->execute([$testId]);
            $pdo->prepare("DELETE FROM user_attempts WHERE test_id = ?")->execute([$testId]);
            $pdo->prepare("DELETE FROM tests WHERE id = ?")->execute([$testId]);
            $message = 'Test deleted successfully!';
            $messageType = 'success';
        } catch (PDOException $e) {
            $message = 'Failed to delete test.';
            $messageType = 'danger';
        }
    }
    
    if ($action === 'add') {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $durationMinutes = intval($_POST['duration_minutes'] ?? 30);
        $difficultyLevel = $_POST['difficulty_level'] ?? 'Intermediate';
        $questionsCount = intval($_POST['questions_count'] ?? 10);
        $passingScore = intval($_POST['passing_score'] ?? 60);
        $imageUrl = trim($_POST['image_url'] ?? '');
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        $isPremium = isset($_POST['is_premium']) ? 1 : 0;
        $isTrending = isset($_POST['is_trending']) ? 1 : 0;
        
        if (empty($title)) {
            $message = 'Test title is required.';
            $messageType = 'danger';
        } elseif (empty($category)) {
            $message = 'Category is required.';
            $messageType = 'danger';
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO tests 
                    (title, description, category, duration_minutes, difficulty_level, questions_count, passing_score, image_url, is_active, is_premium, is_trending) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $title, $description, $category, $durationMinutes, $difficultyLevel,
                    $questionsCount, $passingScore, $imageUrl, $isActive, $isPremium, $isTrending
                ]);
                $message = 'Test added successfully!';
                $messageType = 'success';
            } catch (PDOException $e) {
                $message = 'Failed to add test: ' . $e->getMessage();
                $messageType = 'danger';
            }
        }
    }
}

// Get filter parameters
$category = $_GET['category'] ?? '';
$status = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

// Build query
$where = ['1=1'];
$params = [];

if ($category) {
    $where[] = 'category = ?';
    $params[] = $category;
}

if ($status === 'active') {
    $where[] = 'is_active = 1';
} elseif ($status === 'inactive') {
    $where[] = 'is_active = 0';
}

if ($search) {
    $where[] = '(title LIKE ? OR description LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$whereClause = implode(' AND ', $where);

// Get tests
$testsStmt = $pdo->prepare("
    SELECT t.*, 
           COUNT(DISTINCT q.id) as question_count,
           COUNT(DISTINCT ua.id) as attempt_count
    FROM tests t
    LEFT JOIN questions q ON t.id = q.test_id
    LEFT JOIN user_attempts ua ON t.id = ua.test_id
    WHERE $whereClause
    GROUP BY t.id
    ORDER BY t.created_at DESC
");
$testsStmt->execute($params);
$tests = $testsStmt->fetchAll();

// Get categories for filter
$categoriesStmt = $pdo->query("SELECT DISTINCT category FROM tests ORDER BY category");
$categories = $categoriesStmt->fetchAll(PDO::FETCH_COLUMN);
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
            <div class="col-md-3">
                <label class="form-label">Search</label>
                <input type="text" class="form-control" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search tests...">
            </div>
            <div class="col-md-3">
                <label class="form-label">Category</label>
                <select class="form-select" name="category">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $category === $cat ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select class="form-select" name="status">
                    <option value="">All Status</option>
                    <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" class="btn btn-admin me-2">
                    <i class="bi bi-search me-1"></i>Filter
                </button>
                <a href="tests.php" class="btn btn-outline-secondary">Clear</a>
            </div>
        </form>
    </div>
</div>

<!-- Tests Table -->
<div class="admin-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-list-check me-2"></i>Tests (<?php echo count($tests); ?>)</span>
        <button type="button" class="btn btn-admin btn-sm" data-bs-toggle="modal" data-bs-target="#addTestModal">
            <i class="bi bi-plus-lg me-1"></i>Add Test
        </button>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover admin-table mb-0">
                <thead>
                    <tr>
                        <th>Test</th>
                        <th>Category</th>
                        <th>Questions</th>
                        <th>Attempts</th>
                        <th>Status</th>
                        <th>Premium</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($tests)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                <i class="bi bi-inbox display-4 d-block mb-2"></i>
                                No tests found
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($tests as $test): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <?php if ($test['image_url']): ?>
                                            <img src="<?php echo htmlspecialchars($test['image_url']); ?>" 
                                                 class="rounded me-2" style="width: 50px; height: 35px; object-fit: cover;">
                                        <?php else: ?>
                                            <div class="bg-light rounded me-2 d-flex align-items-center justify-content-center" 
                                                 style="width: 50px; height: 35px;">
                                                <i class="bi bi-image text-muted"></i>
                                            </div>
                                        <?php endif; ?>
                                        <div>
                                            <div class="fw-semibold"><?php echo htmlspecialchars(substr($test['title'], 0, 40)); ?><?php echo strlen($test['title']) > 40 ? '...' : ''; ?></div>
                                            <small class="text-muted"><?php echo $test['duration_minutes']; ?> min | Pass: <?php echo $test['passing_score']; ?>%</small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-primary"><?php echo htmlspecialchars($test['category']); ?></span>
                                    <br>
                                    <small class="text-muted"><?php echo htmlspecialchars($test['difficulty_level']); ?></small>
                                </td>
                                <td><?php echo number_format($test['question_count']); ?></td>
                                <td><?php echo number_format($test['attempt_count']); ?></td>
                                <td>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="test_id" value="<?php echo $test['id']; ?>">
                                        <button type="submit" class="badge bg-<?php echo $test['is_active'] ? 'success' : 'secondary'; ?> border-0" 
                                                style="cursor: pointer;">
                                            <?php echo $test['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </button>
                                    </form>
                                </td>
                                <td>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="action" value="toggle_premium">
                                        <input type="hidden" name="test_id" value="<?php echo $test['id']; ?>">
                                        <button type="submit" class="badge bg-<?php echo $test['is_premium'] ? 'warning text-dark' : 'secondary'; ?> border-0" 
                                                style="cursor: pointer;">
                                            <?php echo $test['is_premium'] ? 'Premium' : 'Free'; ?>
                                        </button>
                                    </form>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="../test-details.php?id=<?php echo $test['id']; ?>" class="btn btn-outline-primary" target="_blank" title="View">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <button type="button" class="btn btn-outline-danger" title="Delete" 
                                                onclick="confirmDelete(<?php echo $test['id']; ?>, '<?php echo htmlspecialchars(addslashes($test['title'])); ?>')">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Test Modal -->
<div class="modal fade" id="addTestModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="tests.php">
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-plus-lg me-2"></i>Add New Test</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-12">
                            <label class="form-label">Test Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="title" required placeholder="Enter test title...">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3" placeholder="Enter test description..."></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Category <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="category" required placeholder="e.g. Programming, Web Development...">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Difficulty Level</label>
                            <select class="form-select" name="difficulty_level">
                                <option value="Beginner">Beginner</option>
                                <option value="Intermediate" selected>Intermediate</option>
                                <option value="Advanced">Advanced</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Duration (minutes)</label>
                            <input type="number" class="form-control" name="duration_minutes" value="30" min="1" max="300">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Questions Count</label>
                            <input type="number" class="form-control" name="questions_count" value="10" min="1" max="500">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Passing Score (%)</label>
                            <input type="number" class="form-control" name="passing_score" value="60" min="1" max="100">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">Image URL</label>
                            <input type="text" class="form-control" name="image_url" value="default_test.jpg" placeholder="e.g. default_test.jpg or https://example.com/image.jpg">
                        </div>
                        <div class="col-md-12">
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="checkbox" name="is_active" id="isActive" value="1" checked>
                                <label class="form-check-label" for="isActive">Active</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="checkbox" name="is_premium" id="isPremium" value="1">
                                <label class="form-check-label" for="isPremium">Premium</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="checkbox" name="is_trending" id="isTrending" value="1">
                                <label class="form-check-label" for="isTrending">Trending</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-admin"><i class="bi bi-plus-lg me-1"></i>Add Test</button>
                </div>
            </form>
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
                <p>Are you sure you want to delete the test "<span id="testTitle"></span>"?</p>
                <p class="text-danger"><small>This action cannot be undone. All questions and attempts will also be deleted.</small></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" class="d-inline">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="test_id" id="deleteTestId">
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function confirmDelete(testId, testTitle) {
    document.getElementById('deleteTestId').value = testId;
    document.getElementById('testTitle').textContent = testTitle;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}
</script>

<?php require_once 'includes/footer.php'; ?>