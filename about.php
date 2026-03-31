<?php
$pageTitle = 'About Us';
require_once 'includes/header.php';

require_once 'config/database.php';
$pdo = getDbConnection();

// Get statistics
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
        <p class="lead text-muted mb-0">Empowering learners through comprehensive skill assessment</p>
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
                    KnowEdge is dedicated to providing accessible, high-quality skill assessment tools 
                    that help individuals measure their knowledge and identify areas for improvement.
                </p>
                <p class="text-muted mb-4">
                    We believe that everyone deserves the opportunity to validate their skills and 
                    knowledge. Our platform offers a wide range of tests across various categories, 
                    from programming and web development to data science and cloud computing.
                </p>
                <p class="text-muted">
                    Whether you're a beginner looking to test your fundamentals or an experienced 
                    professional seeking to validate your expertise, KnowEdge has something for everyone.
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
                    <h4 class="card-title">Diverse Test Library</h4>
                    <p class="card-text text-muted">
                        Access a wide variety of tests across multiple categories including Programming, 
                        Web Development, Data Science, Cloud Computing, and more.
                    </p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm text-center p-4">
                    <div class="feature-icon mb-3">
                        <i class="bi bi-speedometer2 text-primary fs-1"></i>
                    </div>
                    <h4 class="card-title">Instant Results</h4>
                    <p class="card-text text-muted">
                        Get immediate feedback on your performance with detailed score breakdowns 
                        and explanations to help you understand your strengths and weaknesses.
                    </p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm text-center p-4">
                    <div class="feature-icon mb-3">
                        <i class="bi bi-graph-up-arrow text-primary fs-1"></i>
                    </div>
                    <h4 class="card-title">Track Progress</h4>
                    <p class="card-text text-muted">
                        Monitor your learning journey over time with comprehensive analytics 
                        and progress tracking features.
                    </p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm text-center p-4">
                    <div class="feature-icon mb-3">
                        <i class="bi bi-shield-check text-primary fs-1"></i>
                    </div>
                    <h4 class="card-title">Quality Content</h4>
                    <p class="card-text text-muted">
                        All our tests are carefully crafted by industry experts to ensure 
                        accuracy, relevance, and alignment with current industry standards.
                    </p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm text-center p-4">
                    <div class="feature-icon mb-3">
                        <i class="bi bi-device-mobile text-primary fs-1"></i>
                    </div>
                    <h4 class="card-title">Mobile Friendly</h4>
                    <p class="card-text text-muted">
                        Take tests anytime, anywhere. Our platform is fully responsive and 
                        works seamlessly on desktops, tablets, and mobile devices.
                    </p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm text-center p-4">
                    <div class="feature-icon mb-3">
                        <i class="bi bi-people text-primary fs-1"></i>
                    </div>
                    <h4 class="card-title">Community Driven</h4>
                    <p class="card-text text-muted">
                        Join a growing community of learners. Compare your scores, 
                        challenge friends, and learn together.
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
                    <h2 class="display-4 fw-bold text-primary"><?php echo number_format($stats['total_categories']); ?></h2>
                    <p class="text-muted mb-0">Categories</p>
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
                    <h2 class="display-4 fw-bold text-primary"><?php echo number_format($stats['avg_score'], 1); ?>%</h2>
                    <p class="text-muted mb-0">Average Score</p>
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