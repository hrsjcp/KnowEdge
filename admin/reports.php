<?php
/**
 * Admin - Reports
 * 
 * View test attempt reports and analytics.
 */

$pageTitle = 'Reports';
$basePath = '';

require_once 'includes/header.php';
require_once __DIR__ . '/../config/database.php';

$pdo = getDbConnection();

// Get filter parameters
$testId = $_GET['test_id'] ?? '';
$userId = $_GET['user_id'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$status = $_GET['status'] ?? '';

// Build query
$where = ['1=1'];
$params = [];

if ($testId) {
    $where[] = 'ua.test_id = ?';
    $params[] = $testId;
}

if ($userId) {
    $where[] = 'ua.user_id = ?';
    $params[] = $userId;
}

if ($dateFrom) {
    $where[] = 'DATE(ua.completed_at) >= ?';
    $params[] = $dateFrom;
}

if ($dateTo) {
    $where[] = 'DATE(ua.completed_at) <= ?';
    $params[] = $dateTo;
}

if ($status === 'passed') {
    $where[] = 'ua.passed = 1';
} elseif ($status === 'failed') {
    $where[] = 'ua.passed = 0';
}

$whereClause = implode(' AND ', $where);

// Get attempts with user and test info
$attemptsStmt = $pdo->prepare("
    SELECT ua.*, u.username, u.email, t.title as test_title, t.category
    FROM user_attempts ua
    JOIN users u ON ua.user_id = u.id
    JOIN tests t ON ua.test_id = t.id
    WHERE $whereClause
    ORDER BY ua.completed_at DESC
    LIMIT 100
");
$attemptsStmt->execute($params);
$attempts = $attemptsStmt->fetchAll();

// Get summary stats
$statsStmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_attempts,
        SUM(CASE WHEN passed = 1 THEN 1 ELSE 0 END) as passed_count,
        SUM(CASE WHEN passed = 0 THEN 1 ELSE 0 END) as failed_count,
        AVG(percentage) as avg_score,
        MIN(percentage) as min_score,
        MAX(percentage) as max_score
    FROM user_attempts ua
    WHERE $whereClause
");
$statsStmt->execute($params);
$stats = $statsStmt->fetch();

// Get tests for filter
$testsStmt = $pdo->query("SELECT id, title FROM tests ORDER BY title");
$tests = $testsStmt->fetchAll();

// Get users for filter
$usersStmt = $pdo->query("SELECT id, username FROM users ORDER BY username");
$users = $usersStmt->fetchAll();
?>

<!-- Summary Stats -->
<div class="row g-4 mb-4">
    <div class="col-sm-6 col-xl-2">
        <div class="stat-card">
            <div class="d-flex align-items-center">
                <div class="stat-icon bg-primary me-3">
                    <i class="bi bi-clipboard-check"></i>
                </div>
                <div>
                    <div class="stat-number"><?php echo number_format($stats['total_attempts']); ?></div>
                    <div class="stat-label">Total Attempts</div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-sm-6 col-xl-2">
        <div class="stat-card">
            <div class="d-flex align-items-center">
                <div class="stat-icon bg-success me-3">
                    <i class="bi bi-check-circle"></i>
                </div>
                <div>
                    <div class="stat-number"><?php echo number_format($stats['passed_count']); ?></div>
                    <div class="stat-label">Passed</div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-sm-6 col-xl-2">
        <div class="stat-card">
            <div class="d-flex align-items-center">
                <div class="stat-icon bg-danger me-3">
                    <i class="bi bi-x-circle"></i>
                </div>
                <div>
                    <div class="stat-number"><?php echo number_format($stats['failed_count']); ?></div>
                    <div class="stat-label">Failed</div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-sm-6 col-xl-2">
        <div class="stat-card">
            <div class="d-flex align-items-center">
                <div class="stat-icon bg-info me-3">
                    <i class="bi bi-graph-up"></i>
                </div>
                <div>
                    <div class="stat-number"><?php echo round($stats['avg_score'] ?? 0); ?>%</div>
                    <div class="stat-label">Avg Score</div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-sm-6 col-xl-2">
        <div class="stat-card">
            <div class="d-flex align-items-center">
                <div class="stat-icon bg-warning me-3">
                    <i class="bi bi-arrow-down"></i>
                </div>
                <div>
                    <div class="stat-number"><?php echo round($stats['min_score'] ?? 0); ?>%</div>
                    <div class="stat-label">Min Score</div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-sm-6 col-xl-2">
        <div class="stat-card">
            <div class="d-flex align-items-center">
                <div class="stat-icon bg-secondary me-3">
                    <i class="bi bi-arrow-up"></i>
                </div>
                <div>
                    <div class="stat-number"><?php echo round($stats['max_score'] ?? 0); ?>%</div>
                    <div class="stat-label">Max Score</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="admin-card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-2">
                <label class="form-label">Test</label>
                <select class="form-select" name="test_id">
                    <option value="">All Tests</option>
                    <?php foreach ($tests as $test): ?>
                        <option value="<?php echo $test['id']; ?>" <?php echo $testId == $test['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars(substr($test['title'], 0, 30)); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">User</label>
                <select class="form-select" name="user_id">
                    <option value="">All Users</option>
                    <?php foreach ($users as $user): ?>
                        <option value="<?php echo $user['id']; ?>" <?php echo $userId == $user['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($user['username']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Status</label>
                <select class="form-select" name="status">
                    <option value="">All Status</option>
                    <option value="passed" <?php echo $status === 'passed' ? 'selected' : ''; ?>>Passed</option>
                    <option value="failed" <?php echo $status === 'failed' ? 'selected' : ''; ?>>Failed</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Date From</label>
                <input type="date" class="form-control" name="date_from" value="<?php echo htmlspecialchars($dateFrom); ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Date To</label>
                <input type="date" class="form-control" name="date_to" value="<?php echo htmlspecialchars($dateTo); ?>">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-admin me-2">
                    <i class="bi bi-search me-1"></i>Filter
                </button>
                <a href="reports.php" class="btn btn-outline-secondary">Clear</a>
            </div>
        </form>
    </div>
</div>

<!-- Attempts Table -->
<div class="admin-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-bar-chart me-2"></i>Test Attempts (<?php echo count($attempts); ?>)</span>
        <button id="downloadPdfBtn" class="btn btn-outline-danger btn-sm" onclick="generatePDF()">
            <i class="bi bi-file-earmark-pdf me-1"></i>Download PDF
        </button>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover admin-table mb-0">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Test</th>
                        <th>Score</th>
                        <th>Correct</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($attempts)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                <i class="bi bi-inbox display-4 d-block mb-2"></i>
                                No attempts found
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($attempts as $attempt): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?php echo htmlspecialchars($attempt['username']); ?></div>
                                    <small class="text-muted"><?php echo htmlspecialchars($attempt['email']); ?></small>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?php echo htmlspecialchars(substr($attempt['test_title'], 0, 30)); ?></div>
                                    <small class="text-muted"><?php echo htmlspecialchars($attempt['category']); ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-<?php echo $attempt['percentage'] >= 70 ? 'success' : ($attempt['percentage'] >= 50 ? 'warning' : 'danger'); ?>">
                                        <?php echo round($attempt['percentage']); ?>%
                                    </span>
                                </td>
                                <td>
                                    <?php $totalQuestions = $attempt['correct_answers'] + $attempt['incorrect_answers'] + $attempt['unanswered']; ?>
                                    <?php echo $attempt['correct_answers']; ?>/<?php echo $totalQuestions; ?>
                                </td>
                                <td>
                                    <?php if ($attempt['passed']): ?>
                                        <span class="badge bg-success"><i class="bi bi-check"></i> Passed</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger"><i class="bi bi-x"></i> Failed</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small><?php echo date('M j, Y g:i A', strtotime($attempt['completed_at'])); ?></small>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Hidden PDF Content -->
<div id="pdf-content" style="display:none;">
    <div style="padding: 20px; font-family: Arial, sans-serif;">
        <h1 style="text-align: center; color: #1e3a5f;">KnowEdge - Test Attempts Report</h1>
        <p style="text-align: center; color: #666;">Generated on: <?php echo date('F j, Y g:i A'); ?></p>
        <hr style="border: 1px solid #1e3a5f;">
        
        <h3 style="color: #1e3a5f;">Summary Statistics</h3>
        <table style="width: 100%; border-collapse: collapse; margin-bottom: 20px;">
            <tr>
                <td style="border: 1px solid #ddd; padding: 8px;"><strong>Total Attempts</strong></td>
                <td style="border: 1px solid #ddd; padding: 8px;"><?php echo number_format($stats['total_attempts']); ?></td>
                <td style="border: 1px solid #ddd; padding: 8px;"><strong>Passed</strong></td>
                <td style="border: 1px solid #ddd; padding: 8px;"><?php echo number_format($stats['passed_count']); ?></td>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 8px;"><strong>Failed</strong></td>
                <td style="border: 1px solid #ddd; padding: 8px;"><?php echo number_format($stats['failed_count']); ?></td>
                <td style="border: 1px solid #ddd; padding: 8px;"><strong>Avg Score</strong></td>
                <td style="border: 1px solid #ddd; padding: 8px;"><?php echo round($stats['avg_score'] ?? 0); ?>%</td>
            </tr>
            <tr>
                <td style="border: 1px solid #ddd; padding: 8px;"><strong>Min Score</strong></td>
                <td style="border: 1px solid #ddd; padding: 8px;"><?php echo round($stats['min_score'] ?? 0); ?>%</td>
                <td style="border: 1px solid #ddd; padding: 8px;"><strong>Max Score</strong></td>
                <td style="border: 1px solid #ddd; padding: 8px;"><?php echo round($stats['max_score'] ?? 0); ?>%</td>
            </tr>
        </table>
        
        <h3 style="color: #1e3a5f;">Test Attempts</h3>
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="background-color: #1e3a5f; color: white;">
                    <th style="border: 1px solid #ddd; padding: 8px; text-align: left;">User</th>
                    <th style="border: 1px solid #ddd; padding: 8px; text-align: left;">Test</th>
                    <th style="border: 1px solid #ddd; padding: 8px; text-align: left;">Score</th>
                    <th style="border: 1px solid #ddd; padding: 8px; text-align: left;">Correct</th>
                    <th style="border: 1px solid #ddd; padding: 8px; text-align: left;">Status</th>
                    <th style="border: 1px solid #ddd; padding: 8px; text-align: left;">Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($attempts as $attempt): ?>
                <tr>
                    <td style="border: 1px solid #ddd; padding: 8px;">
                        <?php echo htmlspecialchars($attempt['username']); ?><br>
                        <small style="color: #666;"><?php echo htmlspecialchars($attempt['email']); ?></small>
                    </td>
                    <td style="border: 1px solid #ddd; padding: 8px;">
                        <?php echo htmlspecialchars(substr($attempt['test_title'], 0, 30)); ?><br>
                        <small style="color: #666;"><?php echo htmlspecialchars($attempt['category']); ?></small>
                    </td>
                    <td style="border: 1px solid #ddd; padding: 8px;"><?php echo round($attempt['percentage']); ?>%</td>
                    <td style="border: 1px solid #ddd; padding: 8px;">
                        <?php $totalQuestions = $attempt['correct_answers'] + $attempt['incorrect_answers'] + $attempt['unanswered']; ?>
                        <?php echo $attempt['correct_answers']; ?>/<?php echo $totalQuestions; ?>
                    </td>
                    <td style="border: 1px solid #ddd; padding: 8px;">
                        <?php echo $attempt['passed'] ? 'Passed' : 'Failed'; ?>
                    </td>
                    <td style="border: 1px solid #ddd; padding: 8px;">
                        <?php echo date('M j, Y g:i A', strtotime($attempt['completed_at'])); ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <p style="text-align: center; color: #999; margin-top: 30px; font-size: 12px;">
            KnowEdge Report | Generated by Admin Panel
        </p>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script>
function generatePDF() {
    const btn = document.getElementById('downloadPdfBtn');
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="bi bi-hourglass-split me-1"></i>Generating...';
    btn.disabled = true;

    const element = document.getElementById('pdf-content');
    element.style.display = 'block';

    const opt = {
        margin: 0.5,
        filename: 'KnowEdge_Report_<?php echo date('Y-m-d'); ?>.pdf',
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2, useCORS: true },
        jsPDF: { unit: 'in', format: 'letter', orientation: 'landscape' }
    };

    html2pdf().set(opt).from(element).save().then(() => {
        element.style.display = 'none';
        btn.innerHTML = originalText;
        btn.disabled = false;
    }).catch((err) => {
        console.error('PDF generation failed:', err);
        element.style.display = 'none';
        btn.innerHTML = originalText;
        btn.disabled = false;
        alert('Failed to generate PDF. Please try again.');
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>
