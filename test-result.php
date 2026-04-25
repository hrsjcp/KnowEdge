<?php
session_start();
require_once 'config/database.php';
$pdo = getDbConnection();

// Get attempt ID from URL
$attemptId = isset($_GET['attemptId']) && is_numeric($_GET['attemptId']) ? (int)$_GET['attemptId'] : 0;

if ($attemptId <= 0) {
    header('Location: tests.php');
    exit;
}

// Fetch attempt details
$stmt = $pdo->prepare("
    SELECT ua.*, t.title, t.category, t.duration_minutes, t.questions_count, t.passing_score, t.difficulty_level
    FROM user_attempts ua
    JOIN tests t ON ua.test_id = t.id
    WHERE ua.id = ?
");
$stmt->execute([$attemptId]);
$attempt = $stmt->fetch();

if (!$attempt) {
    $pageTitle = 'Result Not Found';
    require_once 'includes/header.php';
    ?>
    <div class="container py-5">
        <div class="text-center py-5">
            <i class="bi bi-exclamation-triangle display-1 text-warning"></i>
            <h2 class="mt-3">Result Not Found</h2>
            <p class="text-muted">The test result you're looking for doesn't exist.</p>
            <a href="tests.php" class="btn btn-primary">Browse All Tests</a>
        </div>
    </div>
    <?php
    require_once 'includes/footer.php';
    exit;
}

// Calculate grade
$percentage = $attempt['percentage'];
if ($percentage >= 90) {
    $grade = 'A+';
    $gradeClass = 'success';
    $gradeText = 'Excellent!';
} elseif ($percentage >= 80) {
    $grade = 'A';
    $gradeClass = 'success';
    $gradeText = 'Great Job!';
} elseif ($percentage >= 70) {
    $grade = 'B';
    $gradeClass = 'primary';
    $gradeText = 'Good Work!';
} elseif ($percentage >= 60) {
    $grade = 'C';
    $gradeClass = 'info';
    $gradeText = 'Well Done!';
} elseif ($percentage >= 50) {
    $grade = 'D';
    $gradeClass = 'warning';
    $gradeText = 'Fair';
} else {
    $grade = 'F';
    $gradeClass = 'danger';
    $gradeText = 'Needs Improvement';
}

$pageTitle = 'Test Result - ' . $attempt['title'];
require_once 'includes/header.php';
?>

<style>
    .result-circle {
        width: 200px;
        height: 200px;
        border-radius: 50%;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        margin: 0 auto;
        position: relative;
    }
    
    .result-circle.passed {
        background: linear-gradient(135deg, #198754, #20c997);
        color: white;
    }
    
    .result-circle.failed {
        background: linear-gradient(135deg, #dc3545, #ff6b6b);
        color: white;
    }
    
    .result-percentage {
        font-size: 3rem;
        font-weight: 700;
        line-height: 1;
    }
    
    .result-grade {
        font-size: 1.5rem;
        font-weight: 600;
        margin-top: 0.5rem;
    }
    
    .stat-card {
        text-align: center;
        padding: 1.5rem;
        border-radius: 12px;
        background: white;
        box-shadow: 0 2px 10px rgba(0,0,0,0.08);
    }
    
    .stat-value {
        font-size: 2rem;
        font-weight: 700;
        color: #0d6efd;
    }
    
    .stat-label {
        color: #6c757d;
        font-size: 0.9rem;
        margin-top: 0.25rem;
    }
    
    .progress-ring {
        transform: rotate(-90deg);
    }
    
    .time-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.5rem 1rem;
        background: #e9ecef;
        border-radius: 20px;
        font-weight: 500;
    }

    @media print {
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        body {
            font-family: var(--font-primary), Arial, sans-serif !important;
            background: #fff !important;
            color: #212529 !important;
            font-size: 12px !important;
            line-height: 1.4 !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        /* Disable global certificate print decorations for this page */
        body::before,
        body::after,
        .container::before,
        .container::after {
            content: none !important;
            display: none !important;
        }

        .navbar,
        footer,
        .breadcrumb,
        .row.mt-5,
        .btn {
            display: none !important;
        }

        .bg-light.py-5 {
            background: #fff !important;
            padding: 0 0 0.9rem 0 !important;
            border-bottom: 1px solid #dee2e6;
            margin-bottom: 0.85rem;
        }

        .container {
            max-width: 100% !important;
            width: 100% !important;
            min-height: auto !important;
            padding: 0 !important;
            margin: 0 !important;
        }

        h1.display-6 {
            font-size: 1.65rem !important;
            margin-bottom: 0.4rem !important;
        }

        h3.mt-3 {
            font-size: 1.25rem !important;
            margin-top: 0.6rem !important;
        }

        .py-5 {
            padding-top: 0.95rem !important;
            padding-bottom: 0.95rem !important;
        }

        .mb-5 {
            margin-bottom: 1rem !important;
        }

        .mb-4 {
            margin-bottom: 0.7rem !important;
        }

        .card-body.p-4 {
            padding: 0.95rem !important;
        }

        .card-title {
            margin-bottom: 0.75rem !important;
            font-size: 1.1rem !important;
        }

        .time-badge {
            padding: 0.3rem 0.55rem !important;
            font-size: 0.82rem !important;
        }

        .row,
        .d-flex {
            display: flex !important;
        }

        .row.g-4 {
            --bs-gutter-x: 0.75rem !important;
            --bs-gutter-y: 0.75rem !important;
        }

        .result-circle {
            width: 112px !important;
            height: 112px !important;
            margin: 0 auto !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .result-percentage {
            font-size: 1.45rem !important;
        }

        .result-grade {
            font-size: 1.05rem !important;
        }

        .stat-card,
        .card {
            box-shadow: none !important;
            border: 1px solid #dee2e6 !important;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .stat-card {
            padding: 0.65rem !important;
        }

        .stat-value {
            font-size: 1.2rem !important;
            line-height: 1.1 !important;
        }

        .stat-label {
            font-size: 0.78rem !important;
            margin-top: 0.2rem !important;
        }

        .alert {
            margin-bottom: 0 !important;
            padding: 0.65rem 0.8rem !important;
            font-size: 0.9rem !important;
        }

        .badge {
            font-size: 0.75rem !important;
            padding: 0.25rem 0.5rem !important;
        }

        .progress,
        .progress-bar,
        .badge,
        .alert {
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* Hard stop: keep this result in one printed page */
        .main-content,
        .main-content > div,
        section.py-5,
        .card {
            page-break-before: avoid !important;
            page-break-after: avoid !important;
            break-before: avoid !important;
            break-after: avoid !important;
        }
    }
</style>

<!-- Result Header -->
<div class="bg-light py-5">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-2">
                        <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Home</a></li>
                        <li class="breadcrumb-item"><a href="tests.php" class="text-decoration-none">All Tests</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Result</li>
                    </ol>
                </nav>
                <h1 class="display-6 fw-bold mb-2"><?php echo htmlspecialchars($attempt['title']); ?></h1>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <span class="badge bg-primary fs-6"><?php echo htmlspecialchars($attempt['category']); ?></span>
                    <span class="badge bg-<?php echo $attempt['difficulty_level'] == 'Beginner' ? 'success' : ($attempt['difficulty_level'] == 'Intermediate' ? 'warning' : 'danger'); ?> fs-6">
                        <?php echo htmlspecialchars($attempt['difficulty_level']); ?>
                    </span>
                    <span class="time-badge">
                        <i class="bi bi-clock"></i>
                        <?php echo $attempt['time_taken_minutes']; ?> minutes
                    </span>
                </div>
            </div>
            <div class="col-lg-6 text-lg-end">
                <div class="result-circle <?php echo $attempt['passed'] ? 'passed' : 'failed'; ?>">
                    <span class="result-percentage"><?php echo number_format($attempt['percentage'], 1); ?>%</span>
                    <span class="result-grade"><?php echo $grade; ?></span>
                </div>
                <h3 class="mt-3 <?php echo $attempt['passed'] ? 'text-success' : 'text-danger'; ?>">
                    <?php if ($attempt['passed']): ?>
                        <i class="bi bi-trophy me-2"></i><?php echo $gradeText; ?> You Passed!
                    <?php else: ?>
                        <i class="bi bi-heart-break me-2"></i><?php echo $gradeText; ?>
                    <?php endif; ?>
                </h3>
            </div>
        </div>
    </div>
</div>

<!-- Statistics -->
<section class="py-5">
    <div class="container">
        <div class="row g-4 mb-5">
            <div class="col-md-3 col-6">
                <div class="stat-card">
                    <div class="stat-value text-success">
                        <i class="bi bi-check-circle me-1"></i>
                        <?php echo isset($attempt['correct_answers']) ? $attempt['correct_answers'] : 0; ?>
                    </div>
                    <div class="stat-label">Correct Answers</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card">
                    <div class="stat-value text-danger">
                        <i class="bi bi-x-circle me-1"></i>
                        <?php echo isset($attempt['incorrect_answers']) ? $attempt['incorrect_answers'] : 0; ?>
                    </div>
                    <div class="stat-label">Incorrect</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card">
                    <div class="stat-value">
                        <?php echo number_format($attempt['score'], 1); ?>
                    </div>
                    <div class="stat-label">Points Earned</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card">
                    <div class="stat-value text-info">
                        <?php echo isset($attempt['unanswered']) ? $attempt['unanswered'] : 0; ?>
                    </div>
                    <div class="stat-label">Unanswered</div>
                </div>
            </div>
        </div>

        <!-- Score Breakdown -->
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <h5 class="card-title fw-bold mb-4">
                            <i class="bi bi-bar-chart me-2"></i>Score Breakdown
                        </h5>
                        
                        <div class="mb-4">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Your Score</span>
                                <strong><?php echo number_format($attempt['percentage'], 1); ?>%</strong>
                            </div>
                            <div class="progress" style="height: 12px;">
                                <div class="progress-bar <?php echo $attempt['passed'] ? 'bg-success' : 'bg-danger'; ?>" 
                                     role="progressbar" 
                                     style="width: <?php echo $attempt['percentage']; ?>%">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Passing Score</span>
                                <strong><?php echo $attempt['passing_score']; ?>%</strong>
                            </div>
                            <div class="progress" style="height: 12px;">
                                <div class="progress-bar bg-secondary" 
                                     role="progressbar" 
                                     style="width: <?php echo $attempt['passing_score']; ?>%">
                                </div>
                            </div>
                        </div>
                        
                        <?php if ($attempt['passed']): ?>
                        <div class="alert alert-success d-flex align-items-center">
                            <i class="bi bi-check-circle-fill me-2 fs-5"></i>
                            <div>
                                <strong>Congratulations!</strong> You scored <?php echo number_format($attempt['percentage'] - $attempt['passing_score'], 1); ?>% above the passing threshold.
                            </div>
                        </div>
                        <?php else: ?>
                        <div class="alert alert-warning d-flex align-items-center">
                            <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                            <div>
                                <strong>So close!</strong> You need <?php echo number_format($attempt['passing_score'] - $attempt['percentage'], 1); ?>% more to pass. Try again!
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="row mt-5">
            <div class="col-lg-8 mx-auto">
                <div class="d-grid gap-3 d-md-flex justify-content-md-center">
                    <a href="test-details.php?id=<?php echo $attempt['test_id']; ?>" class="btn btn-outline-primary btn-lg px-4">
                        <i class="bi bi-arrow-counterclockwise me-2"></i>Retake Test
                    </a>
                    <a href="tests.php" class="btn btn-primary btn-lg px-4">
                        <i class="bi bi-grid me-2"></i>Browse More Tests
                    </a>
                    <button class="btn btn-outline-secondary btn-lg px-4" onclick="window.print()">
                        <i class="bi bi-printer me-2"></i>Print Result
                    </button>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>