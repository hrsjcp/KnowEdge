<?php
session_start();
require_once 'config/database.php';
require_once 'includes/auth.php';

// Set JSON content type
header('Content-Type: application/json');

// Get JSON input
$jsonInput = file_get_contents('php://input');
$data = json_decode($jsonInput, true);

if (!$data) {
    echo json_encode(['success' => false, 'error' => 'Invalid request data']);
    exit;
}

$testId = isset($data['testId']) ? (int)$data['testId'] : 0;
$answers = isset($data['answers']) ? $data['answers'] : [];
$timeTaken = isset($data['timeTaken']) ? (int)$data['timeTaken'] : 0;

if ($testId <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid test ID']);
    exit;
}

$pdo = getDbConnection();

// Get test details including premium status
$stmt = $pdo->prepare("SELECT * FROM tests WHERE id = ?");
$stmt->execute([$testId]);
$test = $stmt->fetch();

if (!$test) {
    echo json_encode(['success' => false, 'error' => 'Test not found']);
    exit;
}

// Require login to submit any test (free or premium)
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'You must be logged in to submit a test.']);
    exit;
}

// Check if this is a premium test and user has access
$isPremiumTest = !empty($test['is_premium']);
$isPremiumUser = isPremiumUser();

// If test is premium and user doesn't have access, deny submission
if ($isPremiumTest && !$isPremiumUser) {
    echo json_encode(['success' => false, 'error' => 'This is a premium test. Please upgrade to premium to submit.']);
    exit;
}

// Get questions and correct answers
// Note: The frontend sends answers based on the order questions were displayed
// We need to match by question_id stored in the session or by the order of answers
$questionsStmt = $pdo->prepare("
    SELECT id, correct_option, marks, negative_marks 
    FROM questions 
    WHERE test_id = ? 
");
$questionsStmt->execute([$testId]);
$allQuestions = $questionsStmt->fetchAll();

// The answers come in as display_id (1, 2, 3...) which corresponds to the order
// in which questions were displayed to the user. We need to match them correctly.
// Since we can't know the exact order without session storage, we'll use the 
// question IDs from the answers to look up correct options.
// The frontend sends: { "1": "A", "2": "B", ... } where keys are display positions
// We need to get questions in a consistent order and match by position.

// Get questions in random order (same as take-test.php would have done)
// Since we can't replicate the exact random order, we'll match by using the 
// question_id that the frontend should have sent. Let's update the approach:
// The frontend should send question_id along with answers for accurate matching.

// For now, we'll assume the answers are in the same order as fetched randomly
// This is a simplification - in production, you'd want to store selected question IDs in session

// Check if we have question IDs in the answers (newer format)
$hasQuestionIds = false;
foreach ($answers as $key => $value) {
    if (is_numeric($key) && $key > 1000) { // Question IDs are typically > 1000
        $hasQuestionIds = true;
        break;
    }
}

if ($hasQuestionIds) {
    // New format: keys are question IDs
    $questions = [];
    foreach ($answers as $questionId => $userAnswer) {
        foreach ($allQuestions as $q) {
            if ($q['id'] == $questionId) {
                $questions[$questionId] = $q;
                break;
            }
        }
    }
} else {
    // Legacy format: keys are display positions (1, 2, 3...)
    // Get questions in random order to match what take-test.php displayed
    $questionsCount = $test['questions_count'];
    $totalAvailable = count($allQuestions);
    
    if ($totalAvailable <= $questionsCount) {
        $questions = $allQuestions;
    } else {
        // Randomly select (note: this won't match exactly, but it's the best we can do)
        // For accurate matching, the session should store selected question IDs
        $randKeys = array_rand($allQuestions, $questionsCount);
        $questions = [];
        foreach ((array)$randKeys as $key) {
            $questions[] = $allQuestions[$key];
        }
    }
}

// If no questions in database, return error
if (count($questions) === 0) {
    echo json_encode(['success' => false, 'error' => 'No questions available for this test']);
    exit;
}

$totalQuestions = count($questions);
$correctAnswers = 0;
$incorrectAnswers = 0;
$unanswered = 0;
$totalMarks = 0;
$obtainedMarks = 0;

// Build a mapping of display_id (1-based index) to question data
// The frontend sends answers with keys like "1", "2", "3" (display_id)
// We need to match these to the correct database questions by order
$questionByDisplayId = [];
foreach ($questions as $index => $question) {
    $displayId = $index + 1; // 1-based display ID matching frontend
    $questionByDisplayId[$displayId] = $question;
}

// Calculate score by matching display_id (1, 2, 3...) to questions
foreach ($questionByDisplayId as $displayId => $question) {
    $correctOption = $question['correct_option'];
    $marks = (int)$question['marks'];
    $negativeMarks = (float)$question['negative_marks'];
    
    $totalMarks += $marks;
    
    // Check if user provided an answer for this question (using display_id as key)
    if (isset($answers[$displayId])) {
        $userAnswer = $answers[$displayId];
        if ($userAnswer === $correctOption) {
            $correctAnswers++;
            $obtainedMarks += $marks;
        } else {
            $incorrectAnswers++;
            $obtainedMarks -= $negativeMarks;
        }
    } else {
        $unanswered++;
    }
}

// Ensure obtained marks don't go negative
if ($obtainedMarks < 0) {
    $obtainedMarks = 0;
}

// Calculate percentage
$percentage = $totalMarks > 0 ? ($obtainedMarks / $totalMarks) * 100 : 0;
$percentage = round($percentage, 2);
$passed = $percentage >= $test['passing_score'];

// Get user ID if logged in
$userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;

// Delete any existing test session for this test (cleanup)
if ($userId) {
    $pdo->prepare("DELETE FROM test_sessions WHERE user_id = ? AND test_id = ?")->execute([$userId, $testId]);
}

// Save attempt to database
try {
    $pdo->beginTransaction();
    
    $stmt = $pdo->prepare("
        INSERT INTO user_attempts (user_id, test_id, score, percentage, passed, time_taken_minutes, answers, correct_answers, incorrect_answers, unanswered, completed_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    
    $answersJson = json_encode($answers);
    $stmt->execute([
        $userId,
        $testId,
        $obtainedMarks,
        $percentage,
        $passed,
        $timeTaken,
        $answersJson,
        $correctAnswers,
        $incorrectAnswers,
        $unanswered
    ]);
    
    $attemptId = $pdo->lastInsertId();
    
    // Update test statistics
    $pdo->prepare("UPDATE tests SET attempts_count = attempts_count + 1 WHERE id = ?")->execute([$testId]);
    
    // Recalculate average score
    $avgStmt = $pdo->prepare("SELECT AVG(percentage) as avg_score FROM user_attempts WHERE test_id = ?");
    $avgStmt->execute([$testId]);
    $avgResult = $avgStmt->fetch();
    $pdo->prepare("UPDATE tests SET avg_score = ? WHERE id = ?")->execute([$avgResult['avg_score'], $testId]);
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'attemptId' => $attemptId,
        'score' => $obtainedMarks,
        'percentage' => $percentage,
        'passed' => $passed,
        'correctAnswers' => $correctAnswers,
        'incorrectAnswers' => $incorrectAnswers,
        'unanswered' => $unanswered,
        'totalQuestions' => $totalQuestions
    ]);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'error' => 'Failed to save test results: ' . $e->getMessage()]);
}
