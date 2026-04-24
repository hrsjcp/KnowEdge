<?php
$pageTitle = 'Learning Center';
require_once 'includes/header.php';

require_once 'config/database.php';
require_once 'includes/auth.php';
$pdo = getDbConnection();

// Check if user is premium
$isPremiumUser = isPremiumUser();
$isLoggedIn = isLoggedIn();

// Get all technology categories
$categoriesStmt = $pdo->query("SELECT DISTINCT category FROM learning_path WHERE is_active = 1 ORDER BY category");
$allCategories = $categoriesStmt->fetchAll();

// Get all learning_path with pagination
$perPage = 12;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $perPage;

// Get active filter values
$currentCategory = isset($_GET['category']) ? trim($_GET['category']) : '';

// Build query conditions
$whereConditions = "is_active = 1";
$params = [];

if ($currentCategory) {
    $whereConditions .= " AND category = ?";
    $params[] = $currentCategory;
}

// Fetch learning_path
$technologiesStmt = $pdo->prepare("
    SELECT * FROM learning_path 
    WHERE $whereConditions 
    ORDER BY category, title 
    LIMIT ? OFFSET ?
");
$technologiesStmt->execute(array_merge($params, [$perPage, $offset]));
$learning_path = $technologiesStmt->fetchAll();

// Get total count for pagination
$countStmt = $pdo->prepare("SELECT COUNT(*) as total FROM learning_path WHERE $whereConditions");
$countStmt->execute($params);
$totalTechnologies = $countStmt->fetch()['total'];
$totalPages = ceil($totalTechnologies / $perPage);
?>
<!-- Page Header -->
<section class="page-header bg-light py-4">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-2">
                <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Learning Center</li>
            </ol>
        </nav>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h1 class="h3 fw-bold mb-0">
                <i class="bi bi-book me-2"></i>Learning Center
                <?php if ($totalTechnologies > 0): ?>
                    <span class="badge bg-primary ms-2"><?php echo $totalTechnologies; ?> Learnings</span>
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
<section class="learning-section py-4">
    <div class="container">
        <div class="row">
            <!-- Filters Sidebar -->
            <div class="col-lg-3 mb-4">
                <div class="card shadow-sm sticky-lg-top" style="top: 80px;">
                    <div class="card-body">
                        <h5 class="card-title fw-bold mb-3">
                            <i class="bi bi-funnel me-2"></i>Filters
                        </h5>
                        
                        <!-- Category Filter -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Category</label>
                            <select class="form-select" onchange="filterTechnologies('category', this.value)">
                                <option value="">All Categories</option>
                                <?php foreach ($allCategories as $cat): ?>
                                    <option value="<?php echo htmlspecialchars($cat['category']); ?>" <?php echo $currentCategory === $cat['category'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['category']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Active Filters Display -->
                        <?php if ($currentCategory): ?>
                            <div class="active-filters mb-3">
                                <label class="form-label fw-semibold">Active Filters</label>
                                <div class="d-flex flex-wrap gap-2">
                                    <?php if ($currentCategory): ?>
                                        <span class="badge bg-primary">
                                            <?php echo htmlspecialchars($currentCategory); ?>
                                            <a href="learning.php" class="text-white ms-1">&times;</a>
                                        </span>
                                    <?php endif; ?>
                                    <a href="learning.php" class="badge bg-secondary text-decoration-none">Clear All</a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Learning Path Grid -->
            <div class="col-lg-9">
                <!-- Learning Path Grid -->
                <?php if (count($learning_path) > 0): ?>
                    <div class="row g-4">
                        <?php foreach ($learning_path as $tech): ?>
                            <div class="col-md-6 col-lg-4">
                                <div class="card tech-card h-100 shadow-sm hover-shadow <?php echo !empty($tech['is_premium']) ? 'border-warning' : ''; ?>">
                                    <div class="position-relative">
                                        <img src="<?php echo htmlspecialchars($tech['image_url']); ?>" 
                                             class="card-img-top" alt="<?php echo htmlspecialchars($tech['title']); ?>" 
                                             style="height: 160px; object-fit: cover;">
                                        <?php if (!empty($tech['is_premium'])): ?>
                                            <span class="position-absolute top-0 end-0 m-2 badge bg-warning text-dark">
                                                <i class="bi bi-star-fill me-1"></i>Premium
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="card-body">
                                        <div class="d-flex flex-wrap gap-1 mb-2">
                                            <span class="badge bg-primary"><?php echo htmlspecialchars($tech['category']); ?></span>
                                            <?php if (!empty($tech['is_premium'])): ?>
                                                <span class="badge bg-warning text-dark">
                                                    <i class="bi bi-star-fill me-1"></i>Premium
                                                </span>
                                            <?php endif; ?>
                                            <?php if ($tech['is_trending']): ?>
                                                <span class="badge bg-danger">
                                                    <i class="bi bi-fire me-1"></i>Trending
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <h5 class="card-title text-truncate" title="<?php echo htmlspecialchars($tech['title']); ?>">
                                            <?php echo htmlspecialchars($tech['title']); ?>
                                        </h5>
                                        <p class="card-text text-muted small">
                                            <?php echo htmlspecialchars(substr($tech['description'], 0, 100)); ?>...
                                        </p>
                                        <div class="tech-stats d-flex justify-content-between text-muted small mb-2">
                                            <span><i class="bi bi-book me-1"></i><?php echo $tech['resources_count']; ?> Resources</span>
                                            <span><i class="bi bi-eye me-1"></i><?php echo number_format($tech['views_count']); ?></span>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <?php if (!empty($tech['is_premium']) && !$isPremiumUser): ?>
                                                <a href="upgrade.php" class="btn btn-sm btn-warning"  style="height:35px;">
                                                    <i class="bi bi-lock me-1"></i>Upgrade
                                                </a>
                                            <?php else: ?>
                                                <a href="learn-tech.php?id=<?php echo $tech['id']; ?>" class="btn btn-sm btn-primary" style="height:35px;">
                                                    Start Learning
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
                        <nav aria-label="Technology pagination" class="mt-4">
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
                        <i class="bi bi-book display-1 text-muted"></i>
                        <h3 class="mt-3">No Learning Found</h3>
                        <p class="text-muted">Try adjusting your filters or check back later for new content.</p>
                        <a href="learning.php" class="btn btn-primary">Clear Filters</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<script>
function filterTechnologies(type, value) {
    const url = new URL(window.location.href);
    if (value) {
        url.searchParams.set(type, value);
    } else {
        url.searchParams.delete(type);
    }
    url.searchParams.delete('page');
    window.location.href = url.toString();
}
</script>

<?php require_once 'includes/footer.php'; ?>