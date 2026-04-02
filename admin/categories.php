<?php
/**
 * Admin - Manage Categories
 * 
 * View and manage test categories.
 */

$pageTitle = 'Manage Categories';
$basePath = '';

require_once 'includes/header.php';
require_once __DIR__ . '/../config/database.php';

$pdo = getDbConnection();

// Handle actions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $categoryName = trim($_POST['category_name'] ?? '');
        
        if (!empty($categoryName)) {
            try {
                // Check if category already exists
                $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM tests WHERE category = ?");
                $checkStmt->execute([$categoryName]);
                
                if ($checkStmt->fetchColumn() > 0) {
                    $message = 'Category already exists.';
                    $messageType = 'warning';
                } else {
                    // Create a placeholder test to establish the category
                    // In a real app, you'd have a categories table
                    $message = 'Category will be created when you add a test with this category name.';
                    $messageType = 'info';
                }
            } catch (PDOException $e) {
                $message = 'Failed to process category.';
                $messageType = 'danger';
            }
        } else {
            $message = 'Category name is required.';
            $messageType = 'danger';
        }
    }
    
    if ($action === 'rename') {
        $oldName = $_POST['old_name'] ?? '';
        $newName = trim($_POST['new_name'] ?? '');
        
        if (!empty($oldName) && !empty($newName)) {
            try {
                $stmt = $pdo->prepare("UPDATE tests SET category = ? WHERE category = ?");
                $stmt->execute([$newName, $oldName]);
                $message = 'Category renamed successfully!';
                $messageType = 'success';
            } catch (PDOException $e) {
                $message = 'Failed to rename category.';
                $messageType = 'danger';
            }
        }
    }
    
    if ($action === 'delete') {
        $categoryName = $_POST['category_name'] ?? '';
        
        if (!empty($categoryName)) {
            try {
                // Check if category has tests
                $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM tests WHERE category = ?");
                $checkStmt->execute([$categoryName]);
                $testCount = $checkStmt->fetchColumn();
                
                if ($testCount > 0) {
                    $message = "Cannot delete category '$categoryName'. It has $testCount test(s). Please reassign or delete the tests first.";
                    $messageType = 'warning';
                } else {
                    $message = 'Category deleted (no tests were using it).';
                    $messageType = 'success';
                }
            } catch (PDOException $e) {
                $message = 'Failed to delete category.';
                $messageType = 'danger';
            }
        }
    }
}

// Get all categories with stats
$categoriesStmt = $pdo->query("
    SELECT category, 
           COUNT(*) as test_count,
           SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_count,
           SUM(CASE WHEN is_premium = 1 THEN 1 ELSE 0 END) as premium_count,
           SUM(views_count) as total_views
    FROM tests 
    GROUP BY category 
    ORDER BY category ASC
");
$categories = $categoriesStmt->fetchAll();
?>

<!-- Alerts -->
<?php if ($message): ?>
    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
        <i class="bi bi-<?php echo $messageType === 'success' ? 'check-circle' : ($messageType === 'warning' ? 'exclamation-triangle' : 'info-circle'); ?> me-2"></i>
        <?php echo htmlspecialchars($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Add Category Form -->
<div class="admin-card mb-4">
    <div class="card-header">
        <i class="bi bi-plus-circle me-2"></i>Add New Category
    </div>
    <div class="card-body">
        <form method="POST" class="row g-3 align-items-end">
            <input type="hidden" name="action" value="add">
            <div class="col-md-8">
                <label class="form-label">Category Name</label>
                <input type="text" class="form-control" name="category_name" placeholder="Enter category name..." required>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-admin w-100">
                    <i class="bi bi-plus-lg me-1"></i>Add Category
                </button>
            </div>
        </form>
        <small class="text-muted mt-2 d-block">
            <i class="bi bi-info-circle me-1"></i>
            Categories are created automatically when you add a test with a new category name.
        </small>
    </div>
</div>

<!-- Categories Table -->
<div class="admin-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-tags me-2"></i>Categories (<?php echo count($categories); ?>)</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover admin-table mb-0">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Total Tests</th>
                        <th>Active</th>
                        <th>Premium</th>
                        <th>Total Views</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($categories)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                <i class="bi bi-inbox display-4 d-block mb-2"></i>
                                No categories found
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($categories as $category): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <span class="badge bg-primary me-2" style="font-size: 0.9rem;">
                                            <?php echo htmlspecialchars($category['category']); ?>
                                        </span>
                                    </div>
                                </td>
                                <td><?php echo number_format($category['test_count']); ?></td>
                                <td>
                                    <span class="badge bg-success"><?php echo number_format($category['active_count']); ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-warning text-dark"><?php echo number_format($category['premium_count']); ?></span>
                                </td>
                                <td><?php echo number_format($category['total_views']); ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-primary" title="Rename" 
                                                onclick="showRenameModal('<?php echo htmlspecialchars($category['category']); ?>')">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <a href="../tests.php?category=<?php echo urlencode($category['category']); ?>" 
                                           class="btn btn-outline-secondary" title="View Tests" target="_blank">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <button type="button" class="btn btn-outline-danger" title="Delete" 
                                                onclick="confirmDelete('<?php echo htmlspecialchars($category['category']); ?>', <?php echo $category['test_count']; ?>)">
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

<!-- Rename Modal -->
<div class="modal fade" id="renameModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Rename Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="rename">
                    <input type="hidden" name="old_name" id="renameOldName">
                    <div class="mb-3">
                        <label class="form-label">Current Name</label>
                        <input type="text" class="form-control" id="renameCurrentName" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">New Name</label>
                        <input type="text" class="form-control" name="new_name" id="renameNewName" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-admin">Rename</button>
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
                <p>Are you sure you want to delete the category "<span id="deleteCategoryName"></span>"?</p>
                <div id="deleteWarning" class="alert alert-warning" style="display: none;">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    <span id="deleteWarningText"></span>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" class="d-inline">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="category_name" id="deleteCategoryInput">
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function showRenameModal(categoryName) {
    document.getElementById('renameOldName').value = categoryName;
    document.getElementById('renameCurrentName').value = categoryName;
    document.getElementById('renameNewName').value = categoryName;
    new bootstrap.Modal(document.getElementById('renameModal')).show();
}

function confirmDelete(categoryName, testCount) {
    document.getElementById('deleteCategoryName').textContent = categoryName;
    document.getElementById('deleteCategoryInput').value = categoryName;
    
    const warningDiv = document.getElementById('deleteWarning');
    const warningText = document.getElementById('deleteWarningText');
    
    if (testCount > 0) {
        warningDiv.style.display = 'block';
        warningText.textContent = `This category has ${testCount} test(s). You cannot delete it until all tests are reassigned or deleted.`;
    } else {
        warningDiv.style.display = 'none';
    }
    
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}
</script>

<?php require_once 'includes/footer.php'; ?>