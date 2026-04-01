<?php
require_once 'config/database.php';
require_once 'includes/auth.php';
$pdo = getDbConnection();

// Get test ID from URL
$testId = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;

if ($testId <= 0) {
    header('Location: tests.php');
    exit;
}

// Fetch test details
$stmt = $pdo->prepare("SELECT * FROM tests WHERE id = ? AND is_active = 1");
$stmt->execute([$testId]);
$test = $stmt->fetch();

if (!$test) {
    $pageTitle = 'Test Not Found';
    require_once 'includes/header.php';
    ?>
    <div class="container py-5">
        <div class="text-center py-5">
            <i class="bi bi-exclamation-triangle display-1 text-warning"></i>
            <h2 class="mt-3">Test Not Found</h2>
            <p class="text-muted">The test you're looking for doesn't exist or is no longer available.</p>
            <a href="tests.php" class="btn btn-primary">Browse All Tests</a>
        </div>
    </div>
    <?php
    require_once 'includes/footer.php';
    exit;
}

// Check if this is a premium test and user access
$isPremiumTest = !empty($test['is_premium']);
$isPremiumUser = isPremiumUser();
$isLoggedIn = isLoggedIn();
$canAccessTest = !$isPremiumTest || $isPremiumUser;

// Determine the restriction message/reason
$restrictionReason = '';
if ($isPremiumTest && !$isPremiumUser) {
    $restrictionReason = $isLoggedIn ? 'premium_required' : 'login_required';
}

$pageTitle = $test['title'];
require_once 'includes/header.php';

// Get related tests (same category)
$relatedStmt = $pdo->prepare("
    SELECT * FROM tests 
    WHERE category = ? AND id != ? AND is_active = 1 
    ORDER BY views_count DESC 
    LIMIT 4
");
$relatedStmt->execute([$test['category'], $testId]);
$relatedTests = $relatedStmt->fetchAll();
?>

<!-- Test Details Header -->
<section class="test-details-header bg-light py-4">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-2">
                <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Home</a></li>
                <li class="breadcrumb-item"><a href="tests.php" class="text-decoration-none">All Tests</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($test['title']); ?></li>
            </ol>
        </nav>
    </div>
</section>

<!-- Test Details Content -->
<section class="test-details-content py-5">
    <div class="container">
        <div class="row">
            <!-- Main Content -->
            <div class="col-lg-8">
                <!-- Test Header Card -->
                <div class="card shadow-sm mb-4">
                    <div class="row g-0">
                        <div class="col-md-4">
                            <img src="<?php echo htmlspecialchars($test['image_url']); ?>" 
                                 class="img-fluid rounded-start h-100" 
                                 style="object-fit: cover; min-height: 250px;"
                                 alt="<?php echo htmlspecialchars($test['title']); ?>">
                        </div>
                        <div class="col-md-8">
                            <div class="card-body">
                                <div class="d-flex flex-wrap gap-2 mb-2">
                                    <span class="badge bg-primary fs-6"><?php echo htmlspecialchars($test['category']); ?></span>
                                    <span class="badge bg-<?php echo $test['difficulty_level'] == 'Beginner' ? 'success' : ($test['difficulty_level'] == 'Intermediate' ? 'warning' : 'danger'); ?> fs-6">
                                        <?php echo htmlspecialchars($test['difficulty_level']); ?>
                                    </span>
                                    <?php if ($isPremiumTest): ?>
                                        <span class="badge bg-warning text-dark fs-6">
                                            <i class="bi bi-star-fill me-1"></i>Premium
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($test['is_trending']): ?>
                                        <span class="badge bg-danger fs-6">
                                            <i class="bi bi-fire me-1"></i>Trending
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <h1 class="card-title h3 fw-bold mb-3"><?php echo htmlspecialchars($test['title']); ?></h1>
                                <p class="card-text text-muted mb-3"><?php echo nl2br(htmlspecialchars($test['description'])); ?></p>
                                
                                <div class="row g-3">
                                    <div class="col-6 col-md-3">
                                        <div class="d-flex align-items-center">
                                            <i class="bi bi-clock text-primary fs-4 me-2"></i>
                                            <div>
                                                <small class="text-muted d-block">Duration</small>
                                                <strong><?php echo $test['duration_minutes']; ?> min</strong>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="d-flex align-items-center">
                                            <i class="bi bi-list-task text-primary fs-4 me-2"></i>
                                            <div>
                                                <small class="text-muted d-block">Questions</small>
                                                <strong><?php echo $test['questions_count']; ?></strong>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="d-flex align-items-center">
                                            <i class="bi bi-trophy text-primary fs-4 me-2"></i>
                                            <div>
                                                <small class="text-muted d-block">Passing Score</small>
                                                <strong><?php echo $test['passing_score']; ?>%</strong>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="d-flex align-items-center">
                                            <i class="bi bi-graph-up-arrow text-primary fs-4 me-2"></i>
                                            <div>
                                                <small class="text-muted d-block">Avg. Score</small>
                                                <strong><?php echo number_format($test['avg_score'], 1); ?>%</strong>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Test Information Tabs -->
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <ul class="nav nav-tabs" id="testTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="overview-tab" data-bs-toggle="tab" data-bs-target="#overview" type="button" role="tab">
                                    <i class="bi bi-info-circle me-1"></i>Overview
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="stats-tab" data-bs-toggle="tab" data-bs-target="#stats" type="button" role="tab">
                                    <i class="bi bi-bar-chart me-1"></i>Statistics
                                </button>
                            </li>
                        </ul>
                        <div class="tab-content pt-3" id="testTabsContent">
                            <div class="tab-pane fade show active" id="overview" role="tabpanel">
                                <h5 class="fw-bold mb-3">About this test</h5>
                                <p><?php echo nl2br(htmlspecialchars($test['description'])); ?></p>
                                <h6 class="fw-bold mt-4 mb-3">What you'll be tested on:</h6>
                                <ul class="list-unstyled">
                                    <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Core concepts and fundamentals</li>
                                    <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Practical application of knowledge</li>
                                    <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Problem-solving skills</li>
                                    <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Best practices and standards</li>
                                </ul>
                            </div>
                            <div class="tab-pane fade" id="stats" role="tabpanel">
                                <h5 class="fw-bold mb-3">Test Statistics</h5>
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <div class="card bg-light">
                                            <div class="card-body text-center">
                                                <h3 class="text-primary"><?php echo number_format($test['views_count']); ?></h3>
                                                <p class="text-muted mb-0">Total Views</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="card bg-light">
                                            <div class="card-body text-center">
                                                <h3 class="text-primary"><?php echo number_format($test['attempts_count']); ?></h3>
                                                <p class="text-muted mb-0">Total Attempts</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="card bg-light">
                                            <div class="card-body text-center">
                                                <h3 class="text-primary"><?php echo number_format($test['avg_score'], 1); ?>%</h3>
                                                <p class="text-muted mb-0">Average Score</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Start Test Button -->
                <div class="card shadow-sm">
                    <div class="card-body text-center py-4">
                        <h5 class="card-title fw-bold mb-3">Ready to test your knowledge?</h5>
                        <p class="text-muted mb-4">You have <?php echo $test['duration_minutes']; ?> minutes to complete <?php echo $test['questions_count']; ?> questions.</p>
                        <?php if ($canAccessTest): ?>
                            <button class="btn btn-primary btn-lg px-5" onclick="startTest(<?php echo $test['id']; ?>)">
                                <i class="bi bi-play-circle me-2"></i>Start Test Now
                            </button>
                        <?php elseif (!$isLoggedIn): ?>
                            <div class="alert alert-warning d-inline-block" role="alert">
                                <i class="bi bi-lock me-2"></i>This is a premium test. Please 
                                <a href="login.php?redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" class="alert-link">login</a> 
                                with a premium account to start.
                            </div>
                            <div class="mt-3">
                                <a href="upgrade.php" class="btn btn-warning btn-lg px-5">
                                    <i class="bi bi-star-fill me-2"></i>Upgrade to Premium
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-warning d-inline-block" role="alert">
                                <i class="bi bi-lock me-2"></i>This is a premium test. Upgrade to premium to access.
                            </div>
                            <div class="mt-3">
                                <a href="upgrade.php" class="btn btn-warning btn-lg px-5">
                                    <i class="bi bi-star-fill me-2"></i>Upgrade to Premium
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <!-- Quick Info Card -->
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <h6 class="card-title fw-bold mb-3">
                            <i class="bi bi-lightning me-2"></i>Quick Facts
                        </h6>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex justify-content-between">
                                <span><i class="bi bi-folder me-2"></i>Category</span>
                                <strong><?php echo htmlspecialchars($test['category']); ?></strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span><i class="bi bi-speedometer me-2"></i>Level</span>
                                <strong><?php echo htmlspecialchars($test['difficulty_level']); ?></strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span><i class="bi bi-clock me-2"></i>Time Limit</span>
                                <strong><?php echo $test['duration_minutes']; ?> minutes</strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span><i class="bi bi-question-circle me-2"></i>Questions</span>
                                <strong><?php echo $test['questions_count']; ?></strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span><i class="bi bi-check-all me-2"></i>Pass Mark</span>
                                <strong><?php echo $test['passing_score']; ?>%</strong>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Tips Card -->
                <div class="card shadow-sm mb-4 bg-info bg-opacity-10 border-info">
                    <div class="card-body">
                        <h6 class="card-title fw-bold mb-3">
                            <i class="bi bi-lightbulb me-2"></i>Tips for Success
                        </h6>
                        <ul class="list-unstyled mb-0">
                            <li class="mb-2"><i class="bi bi-arrow-right me-2"></i>Read each question carefully</li>
                            <li class="mb-2"><i class="bi bi-arrow-right me-2"></i>Manage your time wisely</li>
                            <li class="mb-2"><i class="bi bi-arrow-right me-2"></i>Answer easy questions first</li>
                            <li class="mb-2"><i class="bi bi-arrow-right me-2"></i>Review your answers if time permits</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Related Tests Section -->
<?php if (count($relatedTests) > 0): ?>
<section class="related-tests py-5 bg-light">
    <div class="container">
        <h2 class="section-title fw-bold mb-4">
            <i class="bi bi-related me-2"></i>Related Tests in <?php echo htmlspecialchars($test['category']); ?>
        </h2>
        <div class="row g-4">
            <?php foreach ($relatedTests as $related): ?>
                <div class="col-md-6 col-lg-3">
                    <div class="card test-card h-100 shadow-sm hover-shadow">
                        <img src="<?php echo htmlspecialchars($related['image_url']); ?>" 
                             class="card-img-top" alt="<?php echo htmlspecialchars($related['title']); ?>" 
                             style="height: 140px; object-fit: cover;">
                        <div class="card-body">
                            <h6 class="card-title text-truncate" title="<?php echo htmlspecialchars($related['title']); ?>">
                                <?php echo htmlspecialchars($related['title']); ?>
                            </h6>
                            <div class="test-meta text-muted small mb-2">
                                <span><i class="bi bi-clock me-1"></i><?php echo $related['duration_minutes']; ?> min</span>
                                <span><i class="bi bi-list-task me-1"></i><?php echo $related['questions_count']; ?> Qs</span>
                            </div>
                            <a href="test-details.php?id=<?php echo $related['id']; ?>" class="btn btn-sm btn-outline-primary w-100">
                                View Test
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<script>
function startTest(testId) {
    // Redirect to test taking page (to be implemented)
    window.location.href = 'take-test.php?id=' + testId;
}
</script>

<?php require_once 'includes/footer.php'; ?>