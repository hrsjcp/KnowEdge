<?php
$pageTitle = 'About Us';
require_once 'includes/header.php';

require_once 'config/database.php';
$pdo = getDbConnection();

// Get test statistics
$statsStmt = $pdo->query("
    SELECT 
        COUNT(*) as total_tests,
        COUNT(DISTINCT category) as total_categories,
        SUM(attempts_count) as total_attempts,
        AVG(avg_score) as avg_score
    FROM tests 
    WHERE is_active = 1
");
$stats = $statsStmt->fetch();

// Get learning statistics
$learningStatsStmt = $pdo->query("
    SELECT
        COUNT(*) as total_learnings,
        COUNT(DISTINCT category) as total_learning_categories,
        SUM(views_count) as total_learning_views
    FROM learning_path
    WHERE is_active = 1
");
$learningStats = $learningStatsStmt->fetch();
?>

<!-- Page Header -->
<section class="page-header bg-light py-5">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-2">
                <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">About Us</li>
            </ol>
        </nav>
        <h1 class="display-5 fw-bold mb-2">
            <i class="bi bi-info-circle me-2"></i>About KnowEdge
        </h1>
        <p class="lead text-muted mb-0">Empowering learners through guided learning and practical skill assessment</p>
    </div>
</section>

<!-- Mission Section -->
<section class="about-mission py-5">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <img src="https://via.placeholder.com/600x400/0d6efd/ffffff?text=Our+Mission" 
                     alt="Our Mission" class="img-fluid rounded-3 shadow">
            </div>
            <div class="col-lg-6">
                <h2 class="fw-bold mb-4">Our Mission</h2>
                <p class="lead text-muted mb-4">
                    KnowEdge is dedicated to providing accessible, high-quality learning resources and
                    skill assessments that help individuals build knowledge and improve with confidence.
                </p>
                <p class="text-muted mb-4">
                    We believe that everyone deserves the opportunity to learn deeply and validate
                    what they know. Our platform combines structured learning paths with tests
                    across categories like programming, web development, data science, and cloud.
                </p>
                <p class="text-muted">
                    Whether you're a beginner building fundamentals or an experienced professional
                    validating expertise, KnowEdge supports every stage of your learning journey.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="features-section py-5 bg-light">
    <div class="container">
        <h2 class="section-title fw-bold text-center mb-5">
            <i class="bi bi-star me-2"></i>Why Choose KnowEdge?
        </h2>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm text-center p-4">
                    <div class="feature-icon mb-3">
                        <i class="bi bi-collection text-primary fs-1"></i>
                    </div>
                    <h4 class="card-title">Learning + Tests in One Place</h4>
                    <p class="card-text text-muted">
                        Build concepts through curated learning paths, then validate your understanding
                        using category-based tests in one seamless flow.
                    </p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm text-center p-4">
                    <div class="feature-icon mb-3">
                        <i class="bi bi-speedometer2 text-primary fs-1"></i>
                    </div>
                    <h4 class="card-title">Guided Learning Experience</h4>
                    <p class="card-text text-muted">
                        Explore concise Q&A-style learning modules designed to make complex topics
                        easier to understand and revise quickly.
                    </p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm text-center p-4">
                    <div class="feature-icon mb-3">
                        <i class="bi bi-graph-up-arrow text-primary fs-1"></i>
                    </div>
                    <h4 class="card-title">Instant Test Feedback</h4>
                    <p class="card-text text-muted">
                        Get immediate results with score visibility and key performance signals
                        to identify strengths and areas for improvement.
                    </p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm text-center p-4">
                    <div class="feature-icon mb-3">
                        <i class="bi bi-shield-check text-primary fs-1"></i>
                    </div>
                    <h4 class="card-title">Track Progress</h4>
                    <p class="card-text text-muted">
                        Follow your growth over time with both learning engagement and test
                        performance trends.
                    </p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm text-center p-4">
                    <div class="feature-icon mb-3">
                        <i class="bi bi-phone text-primary fs-1"></i>
                    </div>
                    <h4 class="card-title">Quality Content</h4>
                    <p class="card-text text-muted">
                        Our learning topics and tests are curated to stay practical, relevant,
                        and aligned with real-world skill needs.
                    </p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm text-center p-4">
                    <div class="feature-icon mb-3">
                        <i class="bi bi-people text-primary fs-1"></i>
                    </div>
                    <h4 class="card-title">Mobile Friendly</h4>
                    <p class="card-text text-muted">
                        Learn and test anytime, anywhere. The platform is responsive and works
                        smoothly on desktop, tablet, and mobile.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Statistics Section -->
<section class="stats-section py-5">
    <div class="container">
        <h2 class="section-title fw-bold text-center mb-5">
            <i class="bi bi-bar-chart me-2"></i>Platform Statistics
        </h2>
        <div class="row g-4 text-center">
            <div class="col-md-3 col-sm-6">
                <div class="stat-card p-4">
                    <h2 class="display-4 fw-bold text-primary"><?php echo number_format($stats['total_tests']); ?></h2>
                    <p class="text-muted mb-0">Total Tests</p>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stat-card p-4">
                    <h2 class="display-4 fw-bold text-primary"><?php echo number_format($learningStats['total_learnings'] ?? 0); ?></h2>
                    <p class="text-muted mb-0">Total Learnings</p>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stat-card p-4">
                    <h2 class="display-4 fw-bold text-primary"><?php echo number_format($stats['total_attempts']); ?></h2>
                    <p class="text-muted mb-0">Tests Completed</p>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stat-card p-4">
                    <h2 class="display-4 fw-bold text-primary"><?php echo number_format($learningStats['total_learning_views'] ?? 0); ?></h2>
                    <p class="text-muted mb-0">Learning Views</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Team Section -->
<section class="team-section py-5 bg-light">
    <div class="container">
        <h2 class="section-title fw-bold text-center mb-5">
            <i class="bi bi-people me-2"></i>Our Values
        </h2>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body text-center p-4">
                        <div class="team-avatar mb-3">
                            <i class="bi bi-lightbulb text-primary fs-1"></i>
                        </div>
                        <h4 class="card-title">Innovation</h4>
                        <p class="card-text text-muted">
                            We continuously innovate to provide the best testing experience, 
                            incorporating the latest technologies and methodologies.
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body text-center p-4">
                        <div class="team-avatar mb-3">
                            <i class="bi bi-heart text-primary fs-1"></i>
                        </div>
                        <h4 class="card-title">Quality</h4>
                        <p class="card-text text-muted">
                            Quality is at the core of everything we do. We ensure every test 
                            meets high standards of accuracy and relevance.
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body text-center p-4">
                        <div class="team-avatar mb-3">
                            <i class="bi bi-globe text-primary fs-1"></i>
                        </div>
                        <h4 class="card-title">Accessibility</h4>
                        <p class="card-text text-muted">
                            We believe in making skill assessment accessible to everyone, 
                            regardless of their background or location.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Contact Section -->
<section class="contact-section py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-5">
                        <h2 class="fw-bold text-center mb-4">Get In Touch</h2>
                        <p class="text-center text-muted mb-4">
                            Have questions or suggestions? We'd love to hear from you!
                        </p>
                        <div class="row g-4">
                            <div class="col-md-4 text-center">
                                <i class="bi bi-envelope text-primary fs-2"></i>
                                <h6 class="mt-2">Email</h6>
                                <a href="mailto:contact@knowedge.com" class="text-muted">contact@knowedge.com</a>
                            </div>
                            <div class="col-md-4 text-center">
                                <i class="bi bi-geo-alt text-primary fs-2"></i>
                                <h6 class="mt-2">Location</h6>
                                <p class="text-muted">Worldwide</p>
                            </div>
                            <div class="col-md-4 text-center">
                                <i class="bi bi-clock text-primary fs-2"></i>
                                <h6 class="mt-2">Availability</h6>
                                <p class="text-muted">24/7 Online</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>