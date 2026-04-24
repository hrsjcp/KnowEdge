<?php
$pageTitle = 'All Tests';
require_once 'includes/header.php';

require_once 'config/database.php';
require_once 'includes/auth.php';
$pdo = getDbConnection();

// Check if user is premium
$isPremiumUser = isPremiumUser();
$isLoggedIn = isLoggedIn();

// Build query based on filters
$where = ['is_active = 1'];
$params = [];

// Category filter
if (isset($_GET['category']) && !empty($_GET['category'])) {
    $where[] = 'category = ?';
    $params[] = $_GET['category'];
}

// Difficulty filter
if (isset($_GET['difficulty']) && !empty($_GET['difficulty'])) {
    $where[] = 'difficulty_level = ?';
    $params[] = $_GET['difficulty'];
}

// Access type filter (Free/Premium)
if (isset($_GET['access_type']) && !empty($_GET['access_type'])) {
    if ($_GET['access_type'] === 'free') {
        $where[] = 'is_premium = 0';
    } elseif ($_GET['access_type'] === 'premium') {
        $where[] = 'is_premium = 1';
    }
}

// Search filter
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $where[] = '(title LIKE ? OR description LIKE ?)';
    $searchTerm = '%' . $_GET['search'] . '%';
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

// Sort options
$sortOptions = [
    'newest' => 'created_at DESC',
    'popular' => 'views_count DESC',
    'trending' => 'CASE WHEN is_trending = 1 THEN 1 ELSE 0 END DESC, views_count DESC',
    'rating' => 'avg_score DESC',
    'title' => 'title ASC'
];

$sortBy = isset($_GET['sort']) && isset($sortOptions[$_GET['sort']]) ? $sortOptions[$_GET['sort']] : 'created_at DESC';

// Build WHERE clause
$whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Get total count for pagination
$countStmt = $pdo->prepare("SELECT COUNT(*) as total FROM tests $whereClause");
$countStmt->execute($params);
$totalTests = $countStmt->fetch()['total'];

// Pagination
$perPage = 9;
$totalPages = ceil($totalTests / $perPage);
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $perPage;

// Fetch tests with pagination
$params[] = $perPage;
$params[] = $offset;
$testsStmt = $pdo->prepare("
    SELECT * FROM tests 
    $whereClause 
    ORDER BY $sortBy 
    LIMIT ? OFFSET ?
");
$testsStmt->execute($params);
$tests = $testsStmt->fetchAll();

// Get all categories for filter
$categoriesStmt = $pdo->query("SELECT DISTINCT category FROM tests WHERE is_active = 1 ORDER BY category");
$allCategories = $categoriesStmt->fetchAll();

// Get current filter values for display
$currentCategory = $_GET['category'] ?? '';
$currentDifficulty = $_GET['difficulty'] ?? '';
$currentSearch = $_GET['search'] ?? '';
$currentSort = $_GET['sort'] ?? '';
$currentAccessType = $_GET['access_type'] ?? '';
?>

<!-- Page Header -->
<section class="page-header bg-light py-4">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-2">
                <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">All Tests</li>
            </ol>
        </nav>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h1 class="h3 fw-bold mb-0">
                <i class="bi bi-list-check me-2"></i>Available Tests
                <?php if ($totalTests > 0): ?>
                    <span class="badge bg-primary ms-2"><?php echo $totalTests; ?> Tests</span>
                <?php endif; ?>
            </h1>
            <?php if (!$isPremiumUser): ?>
                <a href="upgrade.php" class="btn btn-warning btn-sm">
                    <i class="bi bi-star-fill me-1"></i>Upgrade to Premium
                </a>
            <?php else: ?>
                <span class="badge bg-success">
                    <i class="bi bi-star-fill me-1"></i>Premium Member
                </span>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Main Content -->
<section class="tests-section py-4">
    <div class="container">
        <div class="row">
            <!-- Filters Sidebar -->
            <div class="col-lg-3 mb-4">
                <div class="card shadow-sm sticky-lg-top" style="top: 80px;">
                    <div class="card-body">
                        <h5 class="card-title fw-bold mb-3">
                            <i class="bi bi-funnel me-2"></i>Filters
                        </h5>
                        
                        <!-- Search Form -->
                        <form method="GET" action="tests.php" class="mb-3">
                            <div class="input-group">
                                <input type="text" class="form-control" name="search" 
                                       placeholder="Search tests..." 
                                       value="<?php echo htmlspecialchars($currentSearch); ?>">
                                <button class="btn btn-primary" type="submit">
                                    <i class="bi bi-search"></i>
                                </button>
                            </div>
                        </form>

                        <!-- Category Filter -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Category</label>
                            <select class="form-select" onchange="filterTests('category', this.value)">
                                <option value="">All Categories</option>
                                <?php foreach ($allCategories as $cat): ?>
                                    <option value="<?php echo htmlspecialchars($cat['category']); ?>" 
                                            <?php echo $currentCategory == $cat['category'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['category']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Difficulty Filter -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Difficulty Level</label>
                            <select class="form-select" onchange="filterTests('difficulty', this.value)">
                                <option value="">All Levels</option>
                                <option value="Beginner" <?php echo $currentDifficulty == 'Beginner' ? 'selected' : ''; ?>>Beginner</option>
                                <option value="Intermediate" <?php echo $currentDifficulty == 'Intermediate' ? 'selected' : ''; ?>>Intermediate</option>
                                <option value="Advanced" <?php echo $currentDifficulty == 'Advanced' ? 'selected' : ''; ?>>Advanced</option>
                            </select>
                        </div>

                        <!-- Access Type Filter -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Access Type</label>
                            <select class="form-select" onchange="filterTests('access_type', this.value)">
                                <option value="">All Tests</option>
                                <option value="free" <?php echo $currentAccessType == 'free' ? 'selected' : ''; ?>>Free</option>
                                <option value="premium" <?php echo $currentAccessType == 'premium' ? 'selected' : ''; ?>>Premium</option>
                            </select>
                        </div>

                        <!-- Active Filters Display -->
                        <?php if ($currentCategory || $currentDifficulty || $currentSearch || $currentAccessType): ?>
                            <div class="active-filters mb-3">
                                <label class="form-label fw-semibold">Active Filters</label>
                                <div class="d-flex flex-wrap gap-2">
                                    <?php if ($currentSearch): ?>
                                        <span class="badge bg-primary">
                                            Search: <?php echo htmlspecialchars($currentSearch); ?>
                                            <a href="tests.php" class="text-white ms-1">&times;</a>
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($currentCategory): ?>
                                        <span class="badge bg-primary">
                                            <?php echo htmlspecialchars($currentCategory); ?>
                                            <a href="tests.php?difficulty=<?php echo urlencode($currentDifficulty); ?>&access_type=<?php echo urlencode($currentAccessType); ?>" class="text-white ms-1">&times;</a>
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($currentDifficulty): ?>
                                        <span class="badge bg-primary">
                                            <?php echo htmlspecialchars($currentDifficulty); ?>
                                            <a href="tests.php?category=<?php echo urlencode($currentCategory); ?>&access_type=<?php echo urlencode($currentAccessType); ?>" class="text-white ms-1">&times;</a>
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($currentAccessType): ?>
                                        <span class="badge bg-primary">
                                            <?php echo $currentAccessType == 'free' ? 'Free' : 'Premium'; ?>
                                            <a href="tests.php?category=<?php echo urlencode($currentCategory); ?>&difficulty=<?php echo urlencode($currentDifficulty); ?>" class="text-white ms-1">&times;</a>
                                        </span>
                                    <?php endif; ?>
                                    <a href="tests.php" class="badge bg-secondary text-decoration-none">Clear All</a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Tests Grid -->
            <div class="col-lg-9">
                <!-- Sort Options -->
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <div class="sort-options">
                        <label class="me-2">Sort by:</label>
                        <select class="form-select d-inline-block" style="width: auto;" onchange="sortTests(this.value)">
                            <option value="newest" <?php echo $currentSort == 'newest' ? 'selected' : ''; ?>>Newest</option>
                            <option value="popular" <?php echo $currentSort == 'popular' ? 'selected' : ''; ?>>Most Popular</option>
                            <option value="trending" <?php echo $currentSort == 'trending' ? 'selected' : ''; ?>>Trending</option>
                            <option value="rating" <?php echo $currentSort == 'rating' ? 'selected' : ''; ?>>Highest Rated</option>
                            <option value="title" <?php echo $currentSort == 'title' ? 'selected' : ''; ?>>A-Z</option>
                        </select>
                    </div>
                    <div class="view-options">
                        <span class="text-muted small"><?php echo $totalTests; ?> tests found</span>
                    </div>
                </div>

                <!-- Tests Grid -->
                <?php if (count($tests) > 0): ?>
                    <div class="row g-4">
                        <?php foreach ($tests as $test): ?>
                            <div class="col-md-6 col-lg-4">
                                <div class="card test-card h-100 shadow-sm hover-shadow <?php echo !empty($test['is_premium']) ? 'border-warning' : ''; ?>">
                                    <div class="position-relative">
                                        <img src="assets/images/tests/<?php echo htmlspecialchars($test['image_url']); ?>" 
                                             class="card-img-top" alt="<?php echo htmlspecialchars($test['title']); ?>" 
                                             style="height: 160px; object-fit: cover;">
                                        <?php if (!empty($test['is_premium'])): ?>
                                            <span class="position-absolute top-0 end-0 m-2 badge bg-warning text-dark">
                                                <i class="bi bi-star-fill me-1"></i>Premium
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="card-body">
                                        <div class="d-flex flex-wrap gap-1 mb-2">
                                            <span class="badge bg-primary"><?php echo htmlspecialchars($test['category']); ?></span>
                                            <span class="badge bg-<?php echo $test['difficulty_level'] == 'Beginner' ? 'success' : ($test['difficulty_level'] == 'Intermediate' ? 'warning' : 'danger'); ?>">
                                                <?php echo htmlspecialchars($test['difficulty_level']); ?>
                                            </span>
                                            <!-- <?php if (!empty($test['is_premium'])): ?>
                                                <span class="badge bg-warning text-dark">
                                                    <i class="bi bi-star-fill me-1"></i>Premium
                                                </span>
                                            <?php endif; ?> -->
                                            <?php if ($test['is_trending']): ?>
                                                <span class="badge bg-danger">
                                                    <i class="bi bi-fire me-1"></i>Trending
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <h5 class="card-title text-truncate" title="<?php echo htmlspecialchars($test['title']); ?>">
                                            <?php echo htmlspecialchars($test['title']); ?>
                                        </h5>
                                        <p class="card-text text-muted small">
                                            <?php echo htmlspecialchars(substr($test['description'], 0, 80)); ?>...
                                        </p>
                                        <div class="test-stats d-flex justify-content-between text-muted small mb-2">
                                            <span><i class="bi bi-clock me-1"></i><?php echo $test['duration_minutes']; ?> min</span>
                                            <span><i class="bi bi-list-task me-1"></i><?php echo $test['questions_count']; ?> Qs</span>
                                            <span><i class="bi bi-eye me-1"></i><?php echo number_format($test['views_count']); ?></span>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="text-muted small">
                                                <i class="bi bi-trophy me-1"></i>Pass: <?php echo $test['passing_score']; ?>%
                                            </span>
                                            <?php if (!empty($test['is_premium']) && !$isPremiumUser): ?>
                                                <a href="upgrade.php" class="btn btn-sm btn-warning">
                                                    <i class="bi bi-lock me-1"></i>Upgrade
                                                </a>
                                            <?php else: ?>
                                                <a href="test-details.php?id=<?php echo $test['id']; ?>" class="btn btn-sm btn-primary">
                                                    Start Test
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                        <nav aria-label="Test pagination" class="mt-4">
                            <ul class="pagination justify-content-center">
                                <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" aria-label="Previous">
                                        <i class="bi bi-chevron-left"></i>
                                    </a>
                                </li>
                                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                    <?php if ($i == 1 || $i == $totalPages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                                <?php echo $i; ?>
                                            </a>
                                        </li>
                                    <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                                        <li class="page-item disabled">
                                            <span class="page-link">...</span>
                                        </li>
                                    <?php endif; ?>
                                <?php endfor; ?>
                                <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" aria-label="Next">
                                        <i class="bi bi-chevron-right"></i>
                                    </a>
                                </li>
                            </ul>
                        </nav>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="bi bi-search display-1 text-muted"></i>
                        <h3 class="mt-3">No Tests Found</h3>
                        <p class="text-muted">Try adjusting your filters or search terms.</p>
                        <a href="tests.php" class="btn btn-primary">Clear Filters</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<script>
function filterTests(type, value) {
    const url = new URL(window.location.href);
    if (value) {
        url.searchParams.set(type, value);
    } else {
        url.searchParams.delete(type);
    }
    url.searchParams.delete('page');
    window.location.href = url.toString();
}

function sortTests(value) {
    const url = new URL(window.location.href);
    url.searchParams.set('sort', value);
    url.searchParams.delete('page');
    window.location.href = url.toString();
}
</script>

<?php require_once 'includes/footer.php'; ?>