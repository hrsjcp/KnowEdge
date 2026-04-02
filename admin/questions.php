<?php
/**
 * Admin - Manage Questions
 * 
 * View and manage test questions.
 */

$pageTitle = 'Manage Questions';
$basePath = '';

require_once 'includes/header.php';
require_once __DIR__ . '/../config/database.php';

$pdo = getDbConnection();

// Handle actions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $questionId = $_POST['question_id'] ?? '';
    
    if ($action === 'delete' && $questionId) {
        try {
            $pdo->prepare("DELETE FROM questions WHERE id = ?")->execute([$questionId]);
            $message = 'Question deleted successfully!';
            $messageType = 'success';
        } catch (PDOException $e) {
            $message = 'Failed to delete question.';
            $messageType = 'danger';
        }
    }
}

// Get filter parameters
$testId = $_GET['test_id'] ?? '';
$search = $_GET['search'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 50;
$offset = ($page - 1) * $perPage;

// Build query
$where = ['1=1'];
$params = [];

if ($testId) {
    $where[] = 'q.test_id = ?';
    $params[] = $testId;
}

if ($search) {
    $where[] = 'q.question_text LIKE ?';
    $params[] = "%$search%";
}

$whereClause = implode(' AND ', $where);

// Get total count for pagination
$countStmt = $pdo->prepare("
    SELECT COUNT(*) as total
    FROM questions q
    JOIN tests t ON q.test_id = t.id
    WHERE $whereClause
");
$countStmt->execute($params);
$totalQuestions = $countStmt->fetch()['total'];
$totalPages = ceil($totalQuestions / $perPage);

// Get questions with test info (paginated)
$questionsStmt = $pdo->prepare("
    SELECT q.*, t.title as test_title, t.category
    FROM questions q
    JOIN tests t ON q.test_id = t.id
    WHERE $whereClause
    ORDER BY q.test_id, q.id
    LIMIT $perPage OFFSET $offset
");
$questionsStmt->execute($params);
$questions = $questionsStmt->fetchAll();

// Get tests for filter
$testsStmt = $pdo->query("SELECT id, title FROM tests ORDER BY title");
$tests = $testsStmt->fetchAll();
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
<div class="admin-card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Search</label>
                <input type="text" class="form-control" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search questions...">
            </div>
            <div class="col-md-4">
                <label class="form-label">Test</label>
                <select class="form-select" name="test_id">
                    <option value="">All Tests</option>
                    <?php foreach ($tests as $test): ?>
                        <option value="<?php echo $test['id']; ?>" <?php echo $testId == $test['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars(substr($test['title'], 0, 40)); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <button type="submit" class="btn btn-admin me-2">
                    <i class="bi bi-search me-1"></i>Filter
                </button>
                <a href="questions.php" class="btn btn-outline-secondary">Clear</a>
            </div>
        </form>
    </div>
</div>

<!-- Questions Table -->
<div class="admin-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-question-circle me-2"></i>Questions (<?php echo $totalQuestions; ?> total)</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover admin-table mb-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Test</th>
                        <th>Question</th>
                        <th>Options</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($questions)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">
                                <i class="bi bi-inbox display-4 d-block mb-2"></i>
                                No questions found
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($questions as $question): ?>
                            <tr>
                                <td><?php echo $question['id']; ?></td>
                                <td>
                                    <div class="fw-semibold"><?php echo htmlspecialchars(substr($question['test_title'], 0, 30)); ?></div>
                                    <small class="text-muted"><?php echo htmlspecialchars($question['category']); ?></small>
                                </td>
                                <td>
                                    <div style="max-width: 300px;">
                                        <?php echo htmlspecialchars(substr($question['question_text'], 0, 100)); ?>
                                        <?php echo strlen($question['question_text']) > 100 ? '...' : ''; ?>
                                    </div>
                                </td>
                                <td>
                                    <small>
                                        <?php 
                                        $options = json_decode($question['options'], true);
                                        if ($options) {
                                            echo count($options) . ' options';
                                        } else {
                                            echo 'N/A';
                                        }
                                        ?>
                                    </small>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-outline-danger btn-sm" title="Delete" 
                                            onclick="confirmDelete(<?php echo $question['id']; ?>)">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Pagination -->
<?php if ($totalPages > 1): ?>
<nav class="mt-4">
    <ul class="pagination justify-content-center">
        <!-- Previous Button -->
        <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
            <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&test_id=<?php echo $testId; ?>">
                <i class="bi bi-chevron-left"></i> Previous
            </a>
        </li>
        
        <!-- Page Numbers -->
        <?php
        $startPage = max(1, $page - 2);
        $endPage = min($totalPages, $page + 2);
        
        if ($startPage > 1): ?>
            <li class="page-item">
                <a class="page-link" href="?page=1&search=<?php echo urlencode($search); ?>&test_id=<?php echo $testId; ?>">1</a>
            </li>
            <?php if ($startPage > 2): ?>
                <li class="page-item disabled"><span class="page-link">...</span></li>
            <?php endif; ?>
        <?php endif; ?>
        
        <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
            <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&test_id=<?php echo $testId; ?>">
                    <?php echo $i; ?>
                </a>
            </li>
        <?php endfor; ?>
        
        <?php if ($endPage < $totalPages): ?>
            <?php if ($endPage < $totalPages - 1): ?>
                <li class="page-item disabled"><span class="page-link">...</span></li>
            <?php endif; ?>
            <li class="page-item">
                <a class="page-link" href="?page=<?php echo $totalPages; ?>&search=<?php echo urlencode($search); ?>&test_id=<?php echo $testId; ?>">
                    <?php echo $totalPages; ?>
                </a>
            </li>
        <?php endif; ?>
        
        <!-- Next Button -->
        <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
            <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&test_id=<?php echo $testId; ?>">
                Next <i class="bi bi-chevron-right"></i>
            </a>
        </li>
    </ul>
</nav>

<!-- Pagination Info -->
<div class="text-center text-muted mb-4">
    Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $perPage, $totalQuestions); ?> of <?php echo $totalQuestions; ?> questions
</div>
<?php endif; ?>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this question?</p>
                <p class="text-danger"><small>This action cannot be undone.</small></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" class="d-inline">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="question_id" id="deleteQuestionId">
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function confirmDelete(questionId) {
    document.getElementById('deleteQuestionId').value = questionId;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}
</script>

<?php require_once 'includes/footer.php'; ?>