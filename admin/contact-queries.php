<?php
/**
 * Contact Queries
 *
 * Admin page to view messages submitted from the Contact Us form.
 */

$pageTitle = 'Contact Queries';
$basePath = '';

require_once 'includes/header.php';
require_once __DIR__ . '/../config/database.php';

$pdo = getDbConnection();

$successMessage = '';
$errorMessage = '';

// Update status action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $id = (int)($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $allowedStatuses = ['new', 'read', 'replied', 'closed'];

    if ($id <= 0 || !in_array($status, $allowedStatuses, true)) {
        $errorMessage = 'Invalid request.';
    } else {
        try {
            $stmt = $pdo->prepare('UPDATE contact_queries SET status = ? WHERE id = ?');
            $stmt->execute([$status, $id]);
            $successMessage = 'Status updated.';
        } catch (Exception $e) {
            $errorMessage = 'Failed to update status.';
        }
    }
}

// Fetch queries
try {
    // Pull name/email from users table via user_id (do not store them in contact_queries)
    $queriesStmt = $pdo->query(
        'SELECT cq.id, cq.user_id,
                u.full_name AS full_name,
                u.email AS email,
                cq.subject, cq.message, cq.status, cq.created_at
         FROM contact_queries cq
         JOIN users u ON u.id = cq.user_id
         ORDER BY cq.created_at DESC'
    );
    $queries = $queriesStmt->fetchAll();
} catch (Exception $e) {
    $queries = [];
    $errorMessage = $errorMessage ?: 'Could not load contact queries. Did you import database/contact_queries.sql ?';
}
?>

<?php if ($successMessage): ?>
    <div class="alert alert-success" role="alert">
        <?php echo htmlspecialchars($successMessage); ?>
    </div>
<?php endif; ?>

<?php if ($errorMessage): ?>
    <div class="alert alert-danger" role="alert">
        <?php echo htmlspecialchars($errorMessage); ?>
    </div>
<?php endif; ?>

<div class="admin-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-envelope me-2"></i>Submitted Contact Queries</span>
        <span class="text-muted small">Total: <?php echo number_format(count($queries)); ?></span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover admin-table mb-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Subject</th>
                        <th>Message</th>
                        <th>Status</th>
                        <th>Submitted</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($queries)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                No queries found.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($queries as $q): ?>
                            <tr>
                                <td><?php echo (int)$q['id']; ?></td>
                                <td class="fw-semibold"><?php echo htmlspecialchars($q['full_name']); ?></td>
                                <td>
                                    <a class="text-decoration-none" href="mailto:<?php echo htmlspecialchars($q['email']); ?>">
                                        <?php echo htmlspecialchars($q['email']); ?>
                                    </a>
                                </td>
                                <td><?php echo htmlspecialchars($q['subject']); ?></td>
                                <td>
                                    <span title="<?php echo htmlspecialchars($q['message']); ?>">
                                        <?php
                                            $msg = (string)$q['message'];
                                            echo htmlspecialchars(mb_strlen($msg) > 60 ? mb_substr($msg, 0, 60) . '…' : $msg);
                                        ?>
                                    </span>
                                </td>
                                <td>
                                    <?php
                                        $status = $q['status'] ?? 'new';
                                        $badge = match ($status) {
                                            'new' => 'primary',
                                            'read' => 'secondary',
                                            'replied' => 'success',
                                            'closed' => 'dark',
                                            default => 'light'
                                        };
                                    ?>
                                    <span class="badge bg-<?php echo $badge; ?>"><?php echo htmlspecialchars($status); ?></span>
                                </td>
                                <td><small><?php echo date('M j, Y g:i A', strtotime($q['created_at'])); ?></small></td>
                                <td>
                                    <form method="POST" class="d-flex gap-2 align-items-center">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="id" value="<?php echo (int)$q['id']; ?>">
                                        <select name="status" class="form-select form-select-sm" style="min-width: 120px;">
                                            <?php foreach (['new','read','replied','closed'] as $st): ?>
                                                <option value="<?php echo $st; ?>" <?php echo $st === $status ? 'selected' : ''; ?>>
                                                    <?php echo ucfirst($st); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-admin">Save</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
