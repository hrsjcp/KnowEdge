<?php
session_start();
require_once 'config/database.php';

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

// Get test details
$stmt = $pdo->prepare("SELECT * FROM tests WHERE id = ?");
$stmt->execute([$testId]);
$test = $stmt->fetch();

if (!$test) {
    echo json_encode(['success' => false, 'error' => 'Test not found']);
    exit;
}

// Get questions and correct answers ordered by order_num
$questionsStmt = $pdo->prepare("
    SELECT id, correct_option, marks, negative_marks, order_num 
    FROM questions 
    WHERE test_id = ? 
    ORDER BY order_num ASC, id ASC
");
$questionsStmt->execute([$testId]);
$questions = $questionsStmt->fetchAll();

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
