<?php
$pageTitle = 'Home';
require_once 'includes/header.php';

require_once 'config/database.php';
$pdo = getDbConnection();

// Fetch trending tests
$trendingStmt = $pdo->query("SELECT * FROM tests WHERE is_active = 1 AND is_trending = 1 ORDER BY views_count DESC LIMIT 6");
$trendingTests = $trendingStmt->fetchAll();

// Fetch all categories with test count
$categoryStmt = $pdo->query("
    SELECT category, COUNT(*) as test_count 
    FROM tests 
    WHERE is_active = 1 
    GROUP BY category 
    ORDER BY test_count DESC
");
$categories = $categoryStmt->fetchAll();

// Fetch recent tests
$recentStmt = $pdo->query("SELECT * FROM tests WHERE is_active = 1 ORDER BY created_at DESC LIMIT 4");
$recentTests = $recentStmt->fetchAll();

// Get total statistics
$statsStmt = $pdo->query("
    SELECT 
        COUNT(*) as total_tests,
        COUNT(DISTINCT category) as total_categories,
        SUM(attempts_count) as total_attempts
    FROM tests 
    WHERE is_active = 1
");
$stats = $statsStmt->fetch();
?>

<!-- Hero Section -->
<section class="hero-section py-5 bg-gradient">
    <div class="container">
        <div class="row align-items-center py-5">
            <div class="col-lg-6">
                <h1 class="display-4 fw-bold mb-4"><span class="text-secondary">Test Your Knowledge with</span> <span class="text-primary">KnowEdge</span></h1>
                <p class="lead text-muted mb-4">
                    Discover a wide range of tests across various categories. Assess your skills, 
                    track your progress, and enhance your knowledge with our comprehensive testing platform.
                </p>
                <div class="d-flex gap-3 flex-wrap">
                    <a href="tests.php" class="btn btn-primary btn-lg px-4">
                        <i class="bi bi-play-circle me-2"></i>Start Testing
                    </a>
                    <a href="learning.php" class="btn btn-secondary btn-lg px-4">
                        <i class="bi bi-play-circle me-2"></i>Start Learning
                    </a>
                    <!-- <a href="about.php" class="btn btn-outline-primary btn-lg px-4">
                        <i class="bi bi-info-circle me-2"></i>Learn More
                    </a> -->
                </div>
            </div>
            <div class="col-lg-6 d-none d-lg-block">
                <div class="hero-illustration text-center">
                    <img src="https://via.placeholder.com/500x350/0d6efd/ffffff?text=KnowEdge+Platform" 
                         alt="KnowEdge Platform" class="img-fluid rounded-3 shadow-lg">
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Statistics Section -->
<section class="stats-section py-4 bg-light">
    <div class="container">
        <div class="row text-center">
            <div class="col-md-4 mb-3 mb-md-0">
                <div class="stat-card p-3">
                    <h2 class="display-5 fw-bold text-primary"><?php echo number_format($stats['total_tests']); ?></h2>
                    <p class="text-muted mb-0"><i class="bi bi-file-earmark-text me-1"></i>Total Tests Available</p>
                </div>
            </div>
            <div class="col-md-4 mb-3 mb-md-0">
                <div class="stat-card p-3">
                    <h2 class="display-5 fw-bold text-primary"><?php echo number_format($stats['total_categories']); ?></h2>
                    <p class="text-muted mb-0"><i class="bi bi-folder me-1"></i>Categories</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card p-3">
                    <h2 class="display-5 fw-bold text-primary"><?php echo number_format($stats['total_attempts']); ?></h2>
                    <p class="text-muted mb-0"><i class="bi bi-people me-1"></i>Tests Completed</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Trending Tests Section -->
<section class="trending-section py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="section-title fw-bold">
                <i class="bi bi-fire text-danger me-2"></i>Trending Tests
            </h2>
            <a href="tests.php?sort=trending" class="btn btn-outline-primary">
                View All <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
        <div class="row g-4">
            <?php if (count($trendingTests) > 0): ?>
                <?php foreach ($trendingTests as $test): ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="card test-card h-100 shadow-sm hover-shadow">
                            <img src="<?php echo htmlspecialchars($test['image_url']); ?>" 
                                 class="card-img-top" alt="<?php echo htmlspecialchars($test['title']); ?>" 
                                 style="height: 180px; object-fit: cover;">
                            <div class="card-body">
                                <span class="badge bg-primary mb-2"><?php echo htmlspecialchars($test['category']); ?></span>
                                <span class="badge bg-<?php echo $test['difficulty_level'] == 'Beginner' ? 'success' : ($test['difficulty_level'] == 'Intermediate' ? 'warning' : 'danger'); ?> mb-2">
                                    <?php echo htmlspecialchars($test['difficulty_level']); ?>
                                </span>
                                <h5 class="card-title"><?php echo htmlspecialchars($test['title']); ?></h5>
                                <p class="card-text text-muted small">
                                    <?php echo htmlspecialchars(substr($test['description'], 0, 100)); ?>...
                                </p>
                            </div>
                            <div class="card-footer bg-white border-0 d-flex justify-content-between align-items-center">
                                <div class="test-meta text-muted small">
                                    <span class="me-3"><i class="bi bi-clock me-1"></i><?php echo $test['duration_minutes']; ?> min</span>
                                    <span><i class="bi bi-list-task me-1"></i><?php echo $test['questions_count']; ?> Qs</span>
                                </div>
                                <a href="test-details.php?id=<?php echo $test['id']; ?>" class="btn btn-sm btn-primary">
                                    Take Test
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-info">No trending tests available at the moment.</div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Categories Section -->
<section class="categories-section py-5 bg-light">
    <div class="container">
        <h2 class="section-title fw-bold text-center mb-4">
            <i class="bi bi-grid-3x3-gap me-2"></i>Browse by Category - Tests
        </h2>
        <div class="row g-3">
            <?php foreach ($categories as $category): ?>
                <div class="col-lg-3 col-md-4 col-sm-6">
                    <a href="tests.php?category=<?php echo urlencode($category['category']); ?>" 
                       class="category-card card text-center p-3 text-decoration-none shadow-sm hover-shadow">
                        <div class="category-icon mb-2">
                            <i class="bi bi-book text-primary fs-2"></i>
                        </div>
                        <h6 class="mb-1 text-dark"><?php echo htmlspecialchars($category['category']); ?></h6>
                        <small class="text-muted"><?php echo $category['test_count']; ?> Tests</small>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Recent Tests Section -->
<section class="recent-section py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="section-title fw-bold">
                <i class="bi bi-clock-history me-2"></i>Recently Added - Tests
            </h2>
            <a href="tests.php?sort=newest" class="btn btn-outline-primary">
                View All <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
        <div class="row g-4">
            <?php if (count($recentTests) > 0): ?>
                <?php foreach ($recentTests as $test): ?>
                    <div class="col-md-6">
                        <div class="card test-card-horizontal h-100 shadow-sm hover-shadow">
                            <div class="row g-0">
                                <div class="col-4">
                                    <img src="<?php echo htmlspecialchars($test['image_url']); ?>" 
                                         class="img-fluid rounded-start h-100" 
                                         style="object-fit: cover; min-height: 150px;"
                                         alt="<?php echo htmlspecialchars($test['title']); ?>">
                                </div>
                                <div class="col-8">
                                    <div class="card-body">
                                        <span class="badge bg-primary mb-1"><?php echo htmlspecialchars($test['category']); ?></span>
                                        <h5 class="card-title"><?php echo htmlspecialchars($test['title']); ?></h5>
                                        <div class="test-meta text-muted small mb-2">
                                            <span class="me-3"><i class="bi bi-clock me-1"></i><?php echo $test['duration_minutes']; ?> min</span>
                                            <span class="me-3"><i class="bi bi-list-task me-1"></i><?php echo $test['questions_count']; ?> Questions</span>
                                            <span><i class="bi bi-trophy me-1"></i>Pass: <?php echo $test['passing_score']; ?>%</span>
                                        </div>
                                        <a href="test-details.php?id=<?php echo $test['id']; ?>" class="btn btn-sm btn-outline-primary">
                                            View Details
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-info">No recent tests available at the moment.</div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Call to Action Section -->
<section class="cta-section py-5 bg-primary text-white">
    <div class="container text-center">
        <h2 class="display-5 fw-bold mb-3">Ready to Test Your Skills?</h2>
        <p class="lead mb-4">Join thousands of learners who are already testing and improving their knowledge.</p>
        <a href="tests.php" class="btn btn-light btn-lg px-5">
            <i class="bi bi-rocket-takeoff me-2"></i>Explore All Tests
        </a>
        <a href="learning.php" class="btn btn-light btn-lg px-5">
            <i class="bi bi-rocket-takeoff me-2"></i>Explore Learnings
        </a>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>