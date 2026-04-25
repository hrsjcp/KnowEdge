<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

$pdo = getDbConnection();
$isPremiumUser = isPremiumUser();

$learningId = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;
if ($learningId <= 0) {
    header('Location: learning.php');
    exit;
}

$learningStmt = $pdo->prepare("
    SELECT id, title, description, category, is_premium, is_active
    FROM learning_path
    WHERE id = ?
    LIMIT 1
");
$learningStmt->execute([$learningId]);
$learning = $learningStmt->fetch();

if (!$learning || (int)$learning['is_active'] !== 1) {
    $pageTitle = 'Learning Not Found';
    require_once 'includes/header.php';
    ?>
    <section class="py-5">
        <div class="container text-center">
            <i class="bi bi-journal-x display-1 text-muted"></i>
            <h2 class="mt-3">Learning Not Found</h2>
            <p class="text-muted">The requested learning item is unavailable.</p>
            <a href="learning.php" class="btn btn-primary">Back to Learning Center</a>
        </div>
    </section>
    <?php
    require_once 'includes/footer.php';
    exit;
}

if (!empty($learning['is_premium']) && !$isPremiumUser) {
    header('Location: upgrade.php');
    exit;
}

$updateViewsStmt = $pdo->prepare("UPDATE learning_path SET views_count = views_count + 1 WHERE id = ?");
$updateViewsStmt->execute([$learningId]);

$qaStmt = $pdo->prepare("
    SELECT id, question, answer, difficulty, order_num
    FROM learning_questions_answers
    WHERE learning_path_id = ? AND is_active = 1
    ORDER BY
        FIELD(COALESCE(difficulty, 'Beginner'), 'Beginner', 'Intermidiate', 'Advanced'),
        order_num ASC,
        id ASC
");
$qaStmt->execute([$learningId]);
$qaList = $qaStmt->fetchAll();

$difficultyCounts = [
    'Beginner' => 0,
    'Intermidiate' => 0,
    'Advanced' => 0
];

foreach ($qaList as $qaItem) {
    $level = $qaItem['difficulty'] ?? 'Beginner';
    if (!isset($difficultyCounts[$level])) {
        $level = 'Beginner';
    }
    $difficultyCounts[$level]++;
}

$pageTitle = $learning['title'] . ' - Interview Q&A';
require_once 'includes/header.php';
?>

<section class="page-header bg-light py-4">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-2">
                <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Home</a></li>
                <li class="breadcrumb-item"><a href="learning.php" class="text-decoration-none">Learning Center</a></li>
                <li class="breadcrumb-item active" aria-current="page">Interview Q&A</li>
            </ol>
        </nav>

        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
            <div>
                <h1 class="h3 fw-bold mb-2"><?php echo htmlspecialchars($learning['title']); ?></h1>
                <div class="d-flex flex-wrap gap-2 mb-2">
                    <span class="badge bg-primary"><?php echo htmlspecialchars($learning['category']); ?></span>
                    <?php if (!empty($learning['is_premium'])): ?>
                        <span class="badge bg-warning text-dark"><i class="bi bi-star-fill me-1"></i>Premium</span>
                    <?php endif; ?>
                    <span class="badge bg-secondary"><?php echo count($qaList); ?> Questions</span>
                    <span class="badge bg-success">Beginner: <?php echo $difficultyCounts['Beginner']; ?></span>
                    <span class="badge bg-info text-dark">Intermidiate: <?php echo $difficultyCounts['Intermidiate']; ?></span>
                    <span class="badge bg-danger">Advanced: <?php echo $difficultyCounts['Advanced']; ?></span>
                </div>
                <p class="text-muted mb-0"><?php echo htmlspecialchars($learning['description']); ?></p>
            </div>
            <a href="learning.php" class="btn btn-outline-primary">
                <i class="bi bi-arrow-left me-1"></i>Back
            </a>
        </div>
    </div>
</section>

<section class="py-4">
    <div class="container">
        <?php if (!empty($qaList)): ?>
            <div class="row g-3">
                <?php $currentDifficulty = null; ?>
                <?php foreach ($qaList as $index => $item): ?>
                    <?php
                    $itemDifficulty = $item['difficulty'] ?? 'Beginner';
                    if (!in_array($itemDifficulty, ['Beginner', 'Intermidiate', 'Advanced'], true)) {
                        $itemDifficulty = 'Beginner';
                    }
                    ?>
                    <?php if ($itemDifficulty !== $currentDifficulty): ?>
                        <?php $currentDifficulty = $itemDifficulty; ?>
                        <div class="col-12 mt-4">
                            <?php
                            $sectionBadgeClass = $currentDifficulty === 'Advanced'
                                ? 'bg-danger'
                                : ($currentDifficulty === 'Intermidiate' ? 'bg-info text-dark' : 'bg-success');
                            ?>
                            <h4 class="fw-bold mb-1 d-flex align-items-center gap-2">
                                <?php echo htmlspecialchars($currentDifficulty); ?> Level
                                <span class="badge <?php echo $sectionBadgeClass; ?>"><?php echo htmlspecialchars($currentDifficulty); ?></span>
                            </h4>
                            <p class="text-muted mb-0">Questions tailored for <?php echo strtolower(htmlspecialchars($currentDifficulty)); ?> preparation.</p>
                        </div>
                    <?php endif; ?>
                    <div class="col-12">
                        <div class="card shadow-sm h-100">
                            <div class="card-body">
                                <h5 class="card-title mb-3">
                                    <span class="badge bg-light text-dark border me-2">Q<?php echo $index + 1; ?></span>
                                    <?php echo htmlspecialchars($item['question']); ?>
                                </h5>
                                <p class="card-text text-muted mb-0">
                                    <?php echo nl2br(htmlspecialchars($item['answer'])); ?>
                                </p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="bi bi-chat-square-text display-1 text-muted"></i>
                <h3 class="mt-3">No Questions Added Yet</h3>
                <p class="text-muted">Interview questions and paragraph answers for this learning will appear here.</p>
                <a href="learning.php" class="btn btn-primary">Browse Other Learnings</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
