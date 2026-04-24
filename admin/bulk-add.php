<?php
/**
 * Admin - Bulk Add
 * 
 * Bulk upload tests or questions from CSV files.
 */

$pageTitle = 'Bulk Add';
$basePath = '';

require_once 'includes/header.php';
require_once __DIR__ . '/../config/database.php';

$pdo = getDbConnection();

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
    $uploadType = $_POST['upload_type'] ?? '';
    $fileTmpPath = $_FILES['csv_file']['tmp_name'];
    $fileName = $_FILES['csv_file']['name'];
    $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

    if ($fileExtension !== 'csv') {
        $message = 'Please upload a valid CSV file.';
        $messageType = 'danger';
    } elseif (!in_array($uploadType, ['tests', 'questions'])) {
        $message = 'Invalid upload type selected.';
        $messageType = 'danger';
    } else {
        $handle = fopen($fileTmpPath, 'r');
        if ($handle === false) {
            $message = 'Failed to read the uploaded file.';
            $messageType = 'danger';
        } else {
            // Read header row
            $headers = fgetcsv($handle);
            if ($headers === false) {
                $message = 'CSV file is empty or invalid.';
                $messageType = 'danger';
            } else {
                // Trim and clean headers
                $headers = array_map('trim', $headers);
                
                $inserted = 0;
                $skipped = 0;
                $errors = [];
                $rowNumber = 1; // Header is row 1, data starts at row 2

                try {
                    $pdo->beginTransaction();

                    while (($data = fgetcsv($handle)) !== false) {
                        $rowNumber++;
                        
                        // Skip empty rows
                        if (empty(array_filter($data, function($v) { return trim($v) !== ''; }))) {
                            continue;
                        }

                        // Build associative array from headers and data
                        $row = [];
                        foreach ($headers as $index => $header) {
                            $row[$header] = isset($data[$index]) ? trim($data[$index]) : '';
                        }

                        if ($uploadType === 'tests') {
                            $result = insertTestFromRow($pdo, $row);
                        } else {
                            $result = insertQuestionFromRow($pdo, $row);
                        }

                        if ($result['success']) {
                            $inserted++;
                        } else {
                            $skipped++;
                            $errors[] = "Row $rowNumber: " . $result['error'];
                            // Log first 5 errors, skip rest for brevity
                            if (count($errors) > 5) {
                                array_pop($errors);
                                $errors[] = '... and more errors';
                                break;
                            }
                        }
                    }

                    $pdo->commit();

                    if ($inserted > 0) {
                        $message = "Successfully inserted $inserted " . ($uploadType === 'tests' ? 'tests' : 'questions') . ".";
                        if ($skipped > 0) {
                            $message .= " $skipped row(s) skipped.";
                        }
                        $messageType = $skipped > 0 ? 'warning' : 'success';
                    } else {
                        $message = 'No records were inserted. Please check your CSV format.';
                        $messageType = 'danger';
                    }

                    if (!empty($errors)) {
                        $message .= '<br><small class="d-block mt-1">' . implode('<br>', array_slice($errors, 0, 5)) . '</small>';
                    }
                } catch (PDOException $e) {
                    $pdo->rollBack();
                    $message = 'Database error: ' . $e->getMessage();
                    $messageType = 'danger';
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $message = 'Error: ' . $e->getMessage();
                    $messageType = 'danger';
                }

                fclose($handle);
            }
        }
    }
}

/**
 * Insert a test from CSV row data
 */
function insertTestFromRow($pdo, $row) {
    $required = ['title', 'category'];
    foreach ($required as $field) {
        if (empty($row[$field])) {
            return ['success' => false, 'error' => "Missing required field: $field"];
        }
    }

    $title = $row['title'];
    $description = $row['description'] ?? '';
    $category = $row['category'];
    $durationMinutes = intval($row['duration_minutes'] ?? 30);
    $difficultyLevel = in_array($row['difficulty_level'] ?? '', ['Beginner', 'Intermediate', 'Advanced']) 
        ? $row['difficulty_level'] 
        : 'Intermediate';
    $questionsCount = intval($row['questions_count'] ?? 10);
    $passingScore = intval($row['passing_score'] ?? 60);
    $imageUrl = $row['image_url'] ?? 'default_test.jpg';
    $isActive = isset($row['is_active']) ? (intval($row['is_active']) ? 1 : 0) : 1;
    $isPremium = isset($row['is_premium']) ? (intval($row['is_premium']) ? 1 : 0) : 0;
    $isTrending = isset($row['is_trending']) ? (intval($row['is_trending']) ? 1 : 0) : 0;

    $stmt = $pdo->prepare("
        INSERT INTO tests 
        (title, description, category, duration_minutes, difficulty_level, questions_count, passing_score, image_url, is_active, is_premium, is_trending) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $title, $description, $category, $durationMinutes, $difficultyLevel,
        $questionsCount, $passingScore, $imageUrl, $isActive, $isPremium, $isTrending
    ]);

    return ['success' => true];
}

/**
 * Insert a question from CSV row data
 */
function insertQuestionFromRow($pdo, $row) {
    $required = ['test_id', 'question_text', 'option_a', 'option_b', 'option_c', 'option_d', 'correct_option'];
    foreach ($required as $field) {
        if (empty($row[$field])) {
            return ['success' => false, 'error' => "Missing required field: $field"];
        }
    }

    $testId = intval($row['test_id']);
    if ($testId <= 0) {
        return ['success' => false, 'error' => 'Invalid test_id'];
    }

    // Verify test exists
    $checkStmt = $pdo->prepare("SELECT id FROM tests WHERE id = ?");
    $checkStmt->execute([$testId]);
    if (!$checkStmt->fetch()) {
        return ['success' => false, 'error' => "Test ID $testId does not exist"];
    }

    $questionText = $row['question_text'];
    $optionA = $row['option_a'];
    $optionB = $row['option_b'];
    $optionC = $row['option_c'];
    $optionD = $row['option_d'];
    $correctOption = strtoupper($row['correct_option']);
    if (!in_array($correctOption, ['A', 'B', 'C', 'D'])) {
        return ['success' => false, 'error' => 'correct_option must be A, B, C, or D'];
    }
    $explanation = $row['explanation'] ?? '';
    $marks = intval($row['marks'] ?? 1);
    $negativeMarks = floatval($row['negative_marks'] ?? 0.0);
    $orderNum = intval($row['order_num'] ?? 0);

    $stmt = $pdo->prepare("
        INSERT INTO questions 
        (test_id, question_text, option_a, option_b, option_c, option_d, correct_option, explanation, marks, negative_marks, order_num) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $testId, $questionText, $optionA, $optionB, $optionC, $optionD,
        $correctOption, $explanation, $marks, $negativeMarks, $orderNum
    ]);

    return ['success' => true];
}

// Get tests for reference
$testsStmt = $pdo->query("SELECT id, title, category FROM tests ORDER BY id ASC");
$tests = $testsStmt->fetchAll();
?>

<!-- Alerts -->
<?php if ($message): ?>
    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
        <i class="bi bi-<?php 
            echo $messageType === 'success' ? 'check-circle' : ($messageType === 'warning' ? 'exclamation-triangle' : 'x-circle'); 
        ?> me-2"></i>
        <?php echo $message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Upload Card -->
<div class="admin-card mb-4">
    <div class="card-header">
        <i class="bi bi-upload me-2"></i>Bulk Upload from CSV
    </div>
    <div class="card-body">
        <form method="POST" action="bulk-add.php" enctype="multipart/form-data" id="bulkAddForm">
            <div class="row g-3">
                <div class="col-md-12">
                    <label class="form-label">Select CSV File <span class="text-danger">*</span></label>
                    <input type="file" class="form-control" name="csv_file" id="csv_file" accept=".csv" required>
                    <div class="form-text">
                        Upload a CSV file where column names match the database table columns. 
                        <a href="#" data-bs-toggle="modal" data-bs-target="#csvFormatModal">View expected format</a>
                    </div>
                </div>
                <div class="col-md-12">
                    <label class="form-label">Upload Type <span class="text-danger">*</span></label>
                    <div class="d-flex gap-3">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="upload_type" id="typeTests" value="tests" required>
                            <label class="form-check-label" for="typeTests">
                                <i class="bi bi-list-check me-1"></i>Add Tests
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="upload_type" id="typeQuestions" value="questions" required>
                            <label class="form-check-label" for="typeQuestions">
                                <i class="bi bi-question-circle me-1"></i>Add Questions
                            </label>
                        </div>
                    </div>
                </div>
                <!-- Dynamic Column Info for Tests -->
                <div class="col-md-12 d-none" id="testsColumnsInfo">
                    <div class="alert alert-info mb-0">
                        <h6 class="alert-heading"><i class="bi bi-list-check me-1"></i>Required CSV Columns for Tests</h6>
                        <hr class="my-2">
                        <div class="row">
                            <div class="col-md-6">
                                <p class="mb-1 fw-bold text-danger">Required:</p>
                                <ul class="mb-2 small">
                                    <li><code>title</code></li>
                                    <li><code>category</code></li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-1 fw-bold text-success">Optional:</p>
                                <ul class="mb-0 small">
                                    <li><code>description</code></li>
                                    <li><code>duration_minutes</code> (default: 30)</li>
                                    <li><code>difficulty_level</code> (Beginner/Intermediate/Advanced)</li>
                                    <li><code>questions_count</code> (default: 10)</li>
                                    <li><code>passing_score</code> (default: 60)</li>
                                    <li><code>image_url</code></li>
                                    <li><code>is_active</code> (1 or 0, default: 1)</li>
                                    <li><code>is_premium</code> (1 or 0, default: 0)</li>
                                    <li><code>is_trending</code> (1 or 0, default: 0)</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Dynamic Column Info for Questions -->
                <div class="col-md-12 d-none" id="questionsColumnsInfo">
                    <div class="alert alert-info mb-0">
                        <h6 class="alert-heading"><i class="bi bi-question-circle me-1"></i>Required CSV Columns for Questions</h6>
                        <hr class="my-2">
                        <div class="row">
                            <div class="col-md-6">
                                <p class="mb-1 fw-bold text-danger">Required:</p>
                                <ul class="mb-2 small">
                                    <li><code>test_id</code> <span class="text-muted">(must exist in tests table)</span></li>
                                    <li><code>question_text</code></li>
                                    <li><code>option_a</code></li>
                                    <li><code>option_b</code></li>
                                    <li><code>option_c</code></li>
                                    <li><code>option_d</code></li>
                                    <li><code>correct_option</code> <span class="text-muted">(A, B, C, or D)</span></li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-1 fw-bold text-success">Optional:</p>
                                <ul class="mb-0 small">
                                    <li><code>explanation</code></li>
                                    <li><code>marks</code> (default: 1)</li>
                                    <li><code>negative_marks</code> (default: 0)</li>
                                    <li><code>order_num</code> (default: 0)</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-12">
                    <button type="submit" class="btn btn-admin" id="submitBtn">
                        <i class="bi bi-cloud-upload me-1"></i>Upload and Process
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- CSV Format Reference Modal -->
<div class="modal fade" id="csvFormatModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-info-circle me-2"></i>CSV Format Reference</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <ul class="nav nav-tabs" id="csvTab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="tests-tab" data-bs-toggle="tab" data-bs-target="#tests-format" type="button" role="tab">Tests CSV</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="questions-tab" data-bs-toggle="tab" data-bs-target="#questions-format" type="button" role="tab">Questions CSV</button>
                    </li>
                </ul>
                <div class="tab-content pt-3" id="csvTabContent">
                    <div class="tab-pane fade show active" id="tests-format" role="tabpanel">
                        <p class="text-muted">Required columns: <code>title</code>, <code>category</code></p>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered">
                                <thead class="table-light">
                                    <tr>
                                        <th>title</th>
                                        <th>description</th>
                                        <th>category</th>
                                        <th>duration_minutes</th>
                                        <th>difficulty_level</th>
                                        <th>questions_count</th>
                                        <th>passing_score</th>
                                        <th>image_url</th>
                                        <th>is_active</th>
                                        <th>is_premium</th>
                                        <th>is_trending</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>JavaScript Basics</td>
                                        <td>Test JS fundamentals</td>
                                        <td>Programming</td>
                                        <td>30</td>
                                        <td>Beginner</td>
                                        <td>20</td>
                                        <td>60</td>
                                        <td>default_test.jpg</td>
                                        <td>1</td>
                                        <td>0</td>
                                        <td>0</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <ul class="small text-muted">
                            <li><code>difficulty_level</code>: Beginner, Intermediate, or Advanced (default: Intermediate)</li>
                            <li><code>is_active</code>, <code>is_premium</code>, <code>is_trending</code>: 1 for true, 0 for false</li>
                            <li>Columns <code>id</code>, <code>views_count</code>, <code>attempts_count</code>, <code>avg_score</code>, <code>created_at</code>, <code>updated_at</code> are auto-generated and should not be included.</li>
                        </ul>
                    </div>
                    <div class="tab-pane fade" id="questions-format" role="tabpanel">
                        <p class="text-muted">Required columns: <code>test_id</code>, <code>question_text</code>, <code>option_a</code>, <code>option_b</code>, <code>option_c</code>, <code>option_d</code>, <code>correct_option</code></p>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered">
                                <thead class="table-light">
                                    <tr>
                                        <th>test_id</th>
                                        <th>question_text</th>
                                        <th>option_a</th>
                                        <th>option_b</th>
                                        <th>option_c</th>
                                        <th>option_d</th>
                                        <th>correct_option</th>
                                        <th>explanation</th>
                                        <th>marks</th>
                                        <th>negative_marks</th>
                                        <th>order_num</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>1</td>
                                        <td>What is JS?</td>
                                        <td>A language</td>
                                        <td>A database</td>
                                        <td>A framework</td>
                                        <td>An OS</td>
                                        <td>A</td>
                                        <td>JavaScript is a programming language.</td>
                                        <td>1</td>
                                        <td>0</td>
                                        <td>1</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <ul class="small text-muted">
                            <li><code>test_id</code> must be a valid existing test ID. Available tests are listed below.</li>
                            <li><code>correct_option</code> must be A, B, C, or D</li>
                            <li>Column <code>id</code> and <code>created_at</code> are auto-generated and should not be included.</li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Available Tests Reference -->
<div class="admin-card">
    <div class="card-header">
        <i class="bi bi-list-check me-2"></i>Available Tests (for Questions CSV reference)
    </div>
    <div class="card-body p-0">
        <div class="table-responsive" style="max-height: 300px;">
            <table class="table table-sm table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Title</th>
                        <th>Category</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($tests)): ?>
                        <tr>
                            <td colspan="3" class="text-center py-3 text-muted">No tests found</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($tests as $test): ?>
                            <tr>
                                <td><code><?php echo $test['id']; ?></code></td>
                                <td><?php echo htmlspecialchars($test['title']); ?></td>
                                <td><span class="badge bg-primary"><?php echo htmlspecialchars($test['category']); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
// Show/hide column info based on selected upload type
const typeTests = document.getElementById('typeTests');
const typeQuestions = document.getElementById('typeQuestions');
const testsColumnsInfo = document.getElementById('testsColumnsInfo');
const questionsColumnsInfo = document.getElementById('questionsColumnsInfo');

function updateColumnInfo() {
    if (typeTests.checked) {
        testsColumnsInfo.classList.remove('d-none');
        questionsColumnsInfo.classList.add('d-none');
    } else if (typeQuestions.checked) {
        testsColumnsInfo.classList.add('d-none');
        questionsColumnsInfo.classList.remove('d-none');
    } else {
        testsColumnsInfo.classList.add('d-none');
        questionsColumnsInfo.classList.add('d-none');
    }
}

typeTests.addEventListener('change', updateColumnInfo);
typeQuestions.addEventListener('change', updateColumnInfo);

document.getElementById('bulkAddForm').addEventListener('submit', function(e) {
    const uploadType = document.querySelector('input[name="upload_type"]:checked');
    const csvFile = document.getElementById('csv_file').value;
    
    if (!csvFile) {
        e.preventDefault();
        alert('Please select a CSV file.');
        return;
    }
    
    if (!uploadType) {
        e.preventDefault();
        alert('Please select an upload type (Add Tests or Add Questions).');
        return;
    }
    
    // Show loading state
    const btn = document.getElementById('submitBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Processing...';
});
</script>

<?php require_once 'includes/footer.php'; ?>
