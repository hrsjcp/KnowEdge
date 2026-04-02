<?php
session_start();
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

// Check if this is a premium test and user has access
$isPremiumTest = !empty($test['is_premium']);
$isPremiumUser = isPremiumUser();
$isLoggedIn = isLoggedIn();

// If test is premium and user doesn't have access, redirect
if ($isPremiumTest && !$isPremiumUser) {
    if (!$isLoggedIn) {
        // User not logged in, redirect to login
        $_SESSION['redirect_after_login'] = 'take-test.php?id=' . $testId;
        header('Location: login.php');
        exit;
    } else {
        // User is logged in but not premium
        header('Location: upgrade.php');
        exit;
    }
}

// Increment view count when user starts the test
$viewStmt = $pdo->prepare("UPDATE tests SET views_count = views_count + 1 WHERE id = ?");
$viewStmt->execute([$testId]);

// Refresh test data to get updated view count
$stmt = $pdo->prepare("SELECT * FROM tests WHERE id = ?");
$stmt->execute([$testId]);
$test = $stmt->fetch();

// Fetch random questions for this test
$questionsCount = $test['questions_count'];

// Check if we have enough questions
$countStmt = $pdo->prepare("SELECT COUNT(*) as total FROM questions WHERE test_id = ?");
$countStmt->execute([$testId]);
$totalQuestions = $countStmt->fetch()['total'];

// If not enough questions, get all; otherwise, randomly select
if ($totalQuestions <= $questionsCount) {
    // Not enough questions, get all
    $questionsStmt = $pdo->prepare("
        SELECT * FROM questions 
        WHERE test_id = ? 
        ORDER BY order_num ASC, id ASC
    ");
    $questionsStmt->execute([$testId]);
    $questions = $questionsStmt->fetchAll();
} else {
    // Randomly select questions using MySQL's RAND()
    $questionsStmt = $pdo->prepare("
        SELECT * FROM questions 
        WHERE test_id = ? 
        ORDER BY RAND() 
        LIMIT ?
    ");
    $questionsStmt->execute([$testId, $questionsCount]);
    $questions = $questionsStmt->fetchAll();
    
    // Re-index for consistent display
    $questions = array_values($questions);
}

// Generate consistent IDs for all questions (using index-based IDs for JavaScript navigation)
foreach ($questions as $index => $q) {
    // Use index-based IDs for consistent JavaScript navigation
    $questions[$index]['display_id'] = $index + 1;
    if (!isset($q['marks'])) {
        $questions[$index]['marks'] = 1;
    }
}

$pageTitle = 'Take Test: ' . $test['title'];

// If no questions found in database, show error and exit
if (count($questions) === 0) {
    require_once 'includes/header.php';
    ?>
    <div class="container py-5">
        <div class="text-center py-5">
            <i class="bi bi-exclamation-triangle display-1 text-warning"></i>
            <h2 class="mt-3">No Questions Available</h2>
            <p class="text-muted">This test currently has no questions. Please check back later or contact the administrator.</p>
            <a href="tests.php" class="btn btn-primary">Browse All Tests</a>
        </div>
    </div>
    <?php
    require_once 'includes/footer.php';
    exit;
}

require_once 'includes/header.php';
?>

<style>
    .question-card {
        transition: all 0.3s ease;
        border-left: 4px solid transparent;
    }
    
    .question-card.active {
        border-left-color: #0d6efd;
        background-color: #f8f9fa;
    }
    
    .question-card.answered {
        border-left-color: #198754;
    }
    
    .question-card.unanswered {
        border-left-color: #dc3545;
    }
    
    .option-label {
        cursor: pointer;
        transition: all 0.2s ease;
        border-radius: 8px;
    }
    
    .option-label:hover {
        background-color: #e9ecef;
    }
    
    .option-label.selected {
        background-color: #0d6efd;
        color: white;
    }
    
    .option-label.selected .option-letter {
        background-color: rgba(255, 255, 255, 0.3);
        color: white;
    }
    
    .option-letter {
        width: 32px;
        height: 32px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background-color: #e9ecef;
        border-radius: 50%;
        font-weight: 600;
        margin-right: 12px;
        flex-shrink: 0;
    }
    
    .timer-box {
        position: sticky;
        top: 80px;
    }
    
    .timer-display {
        font-size: 2rem;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
    }
    
    .timer-warning {
        color: #ffc107;
        animation: pulse 1s infinite;
    }
    
    .timer-danger {
        color: #dc3545;
        animation: pulse 0.5s infinite;
    }
    
    @keyframes pulse {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.5; }
    }
    
    .question-palette {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }
    
    .palette-btn {
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 2px solid #dee2e6;
        border-radius: 8px;
        background: white;
        cursor: pointer;
        font-weight: 600;
        transition: all 0.2s ease;
    }
    
    .palette-btn:hover {
        border-color: #0d6efd;
        transform: scale(1.1);
    }
    
    .palette-btn.current {
        border-color: #0d6efd;
        background-color: #0d6efd;
        color: white;
    }
    
    .palette-btn.answered {
        border-color: #198754;
        background-color: #198754;
        color: white;
    }
    
    .palette-btn.unanswered {
        border-color: #dc3545;
        background-color: #dc3545;
        color: white;
    }
    
    .question-number {
        font-size: 1.1rem;
        font-weight: 600;
        color: #0d6efd;
    }
    
    .progress-bar {
        height: 6px;
    }
    
    .test-content {
        min-height: calc(100vh - 200px);
    }
    
    /* Hide radio button default styling */
    .option-input {
        display: none;
    }
</style>

<!-- Test Header -->
<div class="bg-primary text-white py-3">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h5 class="mb-0"><?php echo htmlspecialchars($test['title']); ?></h5>
                <small class="opacity-75">
                    <i class="bi bi-tag me-1"></i><?php echo htmlspecialchars($test['category']); ?> |
                    <i class="bi bi-list-task me-1"></i><?php echo count($questions); ?> Questions | 
                    <i class="bi bi-clock me-1"></i><?php echo $test['duration_minutes']; ?> Minutes |
                    <i class="bi bi-eye me-1"></i><?php echo number_format($test['views_count']); ?> Views
                </small>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="timer-box d-flex align-items-center">
                    <i class="bi bi-alarm me-2 fs-5"></i>
                    <span id="timer" class="timer-display">--:--</span>
                </div>
                <button class="btn btn-light" onclick="confirmSubmit()">
                    <i class="bi bi-check-circle me-1"></i>Submit Test
                </button>
            </div>
        </div>
        <div class="mt-2">
            <div class="progress" style="height: 6px;">
                <div id="progressBar" class="progress-bar bg-warning" role="progressbar" style="width: 0%"></div>
            </div>
            <small class="opacity-75" id="progressText">0 of <?php echo count($questions); ?> answered</small>
        </div>
    </div>
</div>

<!-- Main Content -->
<div class="container py-4 test-content">
    <div class="row">
        <!-- Questions Area -->
        <div class="col-lg-8">
            <div id="questionsContainer">
                <?php foreach ($questions as $index => $question): ?>
                <div class="card question-card mb-4 <?php echo $index === 0 ? 'active' : ''; ?>" 
                     id="question-<?php echo $question['display_id']; ?>" 
                     data-index="<?php echo $index; ?>"
                     data-question-id="<?php echo $question['id']; ?>">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <span class="question-number">
                                Question <?php echo $index + 1; ?> of <?php echo count($questions); ?>
                            </span>
                            <span class="badge bg-secondary">
                                <?php echo $question['marks']; ?> mark<?php echo $question['marks'] > 1 ? 's' : ''; ?>
                            </span>
                        </div>
                        
                        <p class="fs-6 mb-4"><?php echo nl2br(htmlspecialchars($question['question_text'])); ?></p>
                        
                        <div class="options-list">
                            <?php 
                            $options = [
                                'A' => $question['option_a'],
                                'B' => $question['option_b'],
                                'C' => $question['option_c'],
                                'D' => $question['option_d']
                            ];
                            foreach ($options as $letter => $optionText): 
                            ?>
                            <label class="option-label d-flex align-items-center p-3 mb-2 border" 
                                   data-question="<?php echo $question['display_id']; ?>" 
                                   data-option="<?php echo $letter; ?>">
                                <input type="radio" 
                                       name="question_<?php echo $question['display_id']; ?>" 
                                       value="<?php echo $letter; ?>" 
                                       class="option-input">
                                <span class="option-letter"><?php echo $letter; ?></span>
                                <span class="flex-grow-1"><?php echo htmlspecialchars($optionText); ?></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Navigation Buttons -->
                        <div class="d-flex justify-content-between mt-4">
                            <button class="btn btn-outline-secondary" onclick="navigateQuestion(-1)" id="prevBtn" <?php echo $index === 0 ? 'disabled' : ''; ?>>
                                <i class="bi bi-arrow-left me-1"></i>Previous
                            </button>
                            <button class="btn btn-primary" onclick="navigateQuestion(1)" id="nextBtn" <?php echo $index === count($questions) - 1 ? 'style="display:none;"' : ''; ?>>
                                Next<i class="bi bi-arrow-right me-1"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- All Questions Completed Message -->
            <div class="card text-center py-5 d-none" id="completedCard">
                <div class="card-body">
                    <i class="bi bi-check-circle-fill text-success display-4 mb-3"></i>
                    <h3>You've reached the end!</h3>
                    <p class="text-muted mb-4">Review your answers and submit the test when ready.</p>
                    <button class="btn btn-success btn-lg" onclick="confirmSubmit()">
                        <i class="bi bi-flag-checkered me-2"></i>Submit Test
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Sidebar - Question Palette -->
        <div class="col-lg-4">
            <div class="card shadow-sm" style="position: sticky; top: 100px;">
                <div class="card-body">
                    <h6 class="card-title fw-bold mb-3">
                        <i class="bi bi-grid me-2"></i>Question Palette
                    </h6>
                    
                    <div class="question-palette mb-4" id="questionPalette">
                        <?php foreach ($questions as $index => $question): ?>
                        <button class="palette-btn <?php echo $index === 0 ? 'current' : ''; ?>" 
                                data-index="<?php echo $index; ?>"
                                onclick="goToQuestion(<?php echo $index; ?>)"
                                title="Question <?php echo $index + 1; ?>">
                            <?php echo $index + 1; ?>
                        </button>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="legend">
                        <h6 class="fw-bold mb-2">Legend:</h6>
                        <div class="d-flex flex-column gap-2">
                            <div class="d-flex align-items-center">
                                <span class="palette-btn me-2" style="width: 24px; height: 24px; cursor: default; border-color: #0d6efd; background-color: #0d6efd; color: white;"></span>
                                <small>Current Question</small>
                            </div>
                            <div class="d-flex align-items-center">
                                <span class="palette-btn answered me-2" style="width: 24px; height: 24px; cursor: default;"></span>
                                <small>Answered</small>
                            </div>
                            <div class="d-flex align-items-center">
                                <span class="palette-btn unanswered me-2" style="width: 24px; height: 24px; cursor: default;"></span>
                                <small>Not Answered</small>
                            </div>
                        </div>
                    </div>
                    
                    <hr class="my-4">
                    
                    <div class="d-grid gap-2">
                        <button class="btn btn-outline-danger" onclick="confirmSubmit()">
                            <i class="bi bi-flag-checkered me-2"></i>Submit Test
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Submit Confirmation Modal -->
<div class="modal fade" id="submitModal" tabindex="-1" aria-labelledby="submitModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="submitModalLabel">
                    <i class="bi bi-exclamation-triangle me-2"></i>Submit Test
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to submit your test?</p>
                <div class="alert alert-info">
                    <div class="d-flex justify-content-between mb-1">
                        <span>Answered:</span>
                        <strong id="modalAnswered">0</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span>Unanswered:</span>
                        <strong id="modalUnanswered">0</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Time Remaining:</span>
                        <strong id="modalTime">--:--</strong>
                    </div>
                </div>
                <p class="text-muted small mb-0">Once submitted, you cannot change your answers.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Continue Test</button>
                <button type="button" class="btn btn-success" onclick="handleTestSubmission()">
                    <i class="bi bi-check-circle me-2"></i>Yes, Submit
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Time's Up Modal -->
<div class="modal fade" id="timeUpModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">
                    <i class="bi bi-alarm me-2"></i>Time's Up!
                </h5>
            </div>
            <div class="modal-body text-center py-4">
                <i class="bi bi-clock-history display-1 text-danger mb-3"></i>
                <h4>Your time has expired!</h4>
                <p class="text-muted">Your test will be automatically submitted.</p>
            </div>
        </div>
    </div>
</div>

<script>
// Test data
const testId = <?php echo $testId; ?>;
const totalQuestions = <?php echo count($questions); ?>;
const durationMinutes = <?php echo $test['duration_minutes']; ?>;
let timeRemaining = durationMinutes * 60; // in seconds
let currentQuestionIndex = 0;
let answers = {};
let questionStatus = {}; // Track question status: 'answered', 'unanswered', or null (not visited)
let timerInterval;

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    startTimer();
    setupOptionListeners();
    updateProgress();
    showQuestion(0);
});

// Timer Functions
function startTimer() {
    updateTimerDisplay();
    timerInterval = setInterval(function() {
        timeRemaining--;
        updateTimerDisplay();
        
        if (timeRemaining <= 0) {
            clearInterval(timerInterval);
            timeUp();
        }
    }, 1000);
}

function updateTimerDisplay() {
    const minutes = Math.floor(timeRemaining / 60);
    const seconds = timeRemaining % 60;
    const display = `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
    
    const timerElement = document.getElementById('timer');
    timerElement.textContent = display;
    
    // Change color based on time remaining
    timerElement.classList.remove('timer-warning', 'timer-danger');
    if (timeRemaining <= 300) { // 5 minutes
        timerElement.classList.add('timer-danger');
    } else if (timeRemaining <= 600) { // 10 minutes
        timerElement.classList.add('timer-warning');
    }
}

function timeUp() {
    const modal = new bootstrap.Modal(document.getElementById('timeUpModal'));
    modal.show();
    
    setTimeout(function() {
        handleTestSubmission();
    }, 2000);
}

// Question Navigation
function showQuestion(index) {
    // When leaving current question, mark its status (skip if staying on same question)
    if (index !== currentQuestionIndex) {
        markQuestionStatusOnLeave(currentQuestionIndex);
    }
    
    // Hide all question cards and remove active class
    document.querySelectorAll('.question-card').forEach(card => {
        card.style.display = 'none';
        card.classList.remove('active');
    });
    
    // Show current question with active class (blue border)
    const currentCard = document.getElementById('question-' + (index + 1));
    if (currentCard) {
        currentCard.style.display = 'block';
        currentCard.classList.add('active');
    }
    
    // Update palette - current question gets 'current' class
    document.querySelectorAll('.palette-btn').forEach(btn => {
        btn.classList.remove('current');
    });
    const currentPaletteBtn = document.querySelector(`.palette-btn[data-index="${index}"]`);
    if (currentPaletteBtn) {
        currentPaletteBtn.classList.add('current');
    }
    
    // Update navigation buttons
    const prevBtn = document.getElementById('prevBtn');
    const nextBtn = document.getElementById('nextBtn');
    
    if (prevBtn) prevBtn.disabled = index === 0;
    
    // Show/hide next button or completed card
    if (index === totalQuestions - 1) {
        if (nextBtn) nextBtn.style.display = 'none';
        document.getElementById('completedCard').classList.remove('d-none');
    } else {
        if (nextBtn) nextBtn.style.display = 'inline-block';
        document.getElementById('completedCard').classList.add('d-none');
    }
    
    currentQuestionIndex = index;
}

// Mark question status when user leaves it (navigates away)
function markQuestionStatusOnLeave(index) {
    const questionId = (index + 1).toString();
    const card = document.querySelector(`.question-card[data-index="${index}"]`);
    const btn = document.querySelector(`.palette-btn[data-index="${index}"]`);
    
    if (!card || !btn) return;
    
    // Remove active class since we're leaving
    card.classList.remove('active');
    
    // Check if question was answered
    if (answers[questionId]) {
        // Answered - mark green
        questionStatus[index] = 'answered';
        card.classList.remove('unanswered');
        card.classList.add('answered');
        btn.classList.remove('unanswered');
        btn.classList.add('answered');
    } else {
        // Not answered - mark red (visited but skipped)
        questionStatus[index] = 'unanswered';
        card.classList.remove('answered');
        card.classList.add('unanswered');
        btn.classList.remove('answered');
        btn.classList.add('unanswered');
    }
}

function navigateQuestion(direction) {
    const newIndex = currentQuestionIndex + direction;
    if (newIndex >= 0 && newIndex < totalQuestions) {
        showQuestion(newIndex);
    }
}

function goToQuestion(index) {
    if (index >= 0 && index < totalQuestions) {
        showQuestion(index);
    }
}

// Option Selection
function setupOptionListeners() {
    document.querySelectorAll('.option-label').forEach(label => {
        label.addEventListener('click', function() {
            const questionId = this.dataset.question;
            const option = this.dataset.option;
            
            // Store answer
            answers[questionId] = option;
            
            // Update UI
            updateOptionUI(questionId);
            updateProgress();
        });
    });
}

function updateOptionUI(questionId) {
    // Remove selected class from all options for this question
    document.querySelectorAll(`.option-label[data-question="${questionId}"]`).forEach(label => {
        label.classList.remove('selected');
    });
    
    // Add selected class to chosen option
    if (answers[questionId]) {
        const selectedLabel = document.querySelector(`.option-label[data-question="${questionId}"][data-option="${answers[questionId]}"]`);
        if (selectedLabel) {
            selectedLabel.classList.add('selected');
        }
    }
    
    // Update card and palette for this question
    const card = document.querySelector(`#question-${questionId}`);
    if (card) {
        const index = parseInt(card.dataset.index);
        
        // If this is the current question, just update the answered status
        // The active (blue) border should remain
        if (answers[questionId]) {
            card.classList.add('answered');
            card.classList.remove('unanswered');
            questionStatus[index] = 'answered';
        }
    }
    
    // Update palette button
    updatePaletteButton(questionId);
}

function updatePaletteButton(questionId) {
    const card = document.querySelector(`#question-${questionId}`);
    if (!card) return;
    
    const index = parseInt(card.dataset.index);
    const btn = document.querySelector(`.palette-btn[data-index="${index}"]`);
    if (!btn) return;
    
    // Don't change 'current' class - that's handled by showQuestion
    btn.classList.remove('answered', 'unanswered');
    
    if (answers[questionId]) {
        btn.classList.add('answered');
    } else if (questionStatus[index] === 'unanswered') {
        // Only show red if user has left this question without answering
        btn.classList.add('unanswered');
    }
    // If not answered and not yet left (status is not 'unanswered'), keep default style
}

// Progress
function updateProgress() {
    const answeredCount = Object.keys(answers).length;
    const percentage = (answeredCount / totalQuestions) * 100;
    
    document.getElementById('progressBar').style.width = percentage + '%';
    document.getElementById('progressText').textContent = `${answeredCount} of ${totalQuestions} answered`;
}

// Submit Functions
function confirmSubmit() {
    const answeredCount = Object.keys(answers).length;
    const unansweredCount = totalQuestions - answeredCount;
    
    document.getElementById('modalAnswered').textContent = answeredCount;
    document.getElementById('modalUnanswered').textContent = unansweredCount;
    
    const minutes = Math.floor(timeRemaining / 60);
    const seconds = timeRemaining % 60;
    document.getElementById('modalTime').textContent = `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
    
    const modal = new bootstrap.Modal(document.getElementById('submitModal'));
    modal.show();
}

function handleTestSubmission() {
    // Close any open modals
    const submitModal = bootstrap.Modal.getInstance(document.getElementById('submitModal'));
    if (submitModal) submitModal.hide();
    
    const timeUpModal = bootstrap.Modal.getInstance(document.getElementById('timeUpModal'));
    if (timeUpModal) timeUpModal.hide();
    
    // Calculate time taken
    const timeTaken = durationMinutes * 60 - timeRemaining;
    const timeTakenMinutes = Math.floor(timeTaken / 60);
    
    // Prepare answers data
    const answersData = {
        testId: testId,
        answers: answers,
        timeTaken: timeTakenMinutes
    };
    
    // Send to server
    fetch('submit-test.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(answersData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            window.location.href = 'test-result.php?attemptId=' + data.attemptId;
        } else {
            alert('Error submitting test: ' + (data.error || 'Unknown error'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error submitting test. Please try again.');
    });
}

// Save progress to database periodically (every 30 seconds)
function saveProgress() {
    if (Object.keys(answers).length === 0) return;
    
    const timeElapsed = durationMinutes * 60 - timeRemaining;
    
    fetch('save-progress.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            testId: testId,
            answers: answers,
            currentQuestion: currentQuestionIndex + 1,
            timeElapsed: timeElapsed
        })
    }).catch(error => console.log('Progress save failed:', error));
}

// Auto-save progress every 30 seconds
setInterval(saveProgress, 30000);

// Warn before leaving page
window.addEventListener('beforeunload', function(e) {
    if (Object.keys(answers).length > 0) {
        // Save progress before leaving
        saveProgress();
        e.preventDefault();
        e.returnValue = 'You have unsaved answers. Are you sure you want to leave?';
        return e.returnValue;
    }
});

// Keyboard navigation
document.addEventListener('keydown', function(e) {
    if (e.key === 'ArrowLeft' || e.key === 'Previous') {
        navigateQuestion(-1);
    } else if (e.key === 'ArrowRight' || e.key === 'Next') {
        navigateQuestion(1);
    } else if (e.key >= '1' && e.key <= '4') {
        const options = ['A', 'B', 'C', 'D'];
        const optionIndex = parseInt(e.key) - 1;
        const currentCard = document.querySelector(`.question-card[data-index="${currentQuestionIndex}"]`);
        if (currentCard) {
            const questionId = currentCard.id.replace('question-', '');
            const label = document.querySelector(`.option-label[data-question="${questionId}"][data-option="${options[optionIndex]}"]`);
            if (label) label.click();
        }
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>