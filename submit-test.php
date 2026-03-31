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

// Get questions and correct answers
$questionsStmt = $pdo->prepare("SELECT id, correct_option, marks, negative_marks FROM questions WHERE test_id = ?");
$questionsStmt->execute([$testId]);
$questions = $questionsStmt->fetchAll();

// If no questions in database, use sample questions count
$totalQuestions = count($questions) > 0 ? count($questions) : $test['questions_count'];
$correctAnswers = 0;
$totalMarks = 0;
$obtainedMarks = 0;

// Calculate score
foreach ($questions as $question) {
    $questionId = $question['id'];
    $correctOption = $question['correct_option'];
    $marks = (int)$question['marks'];
    $negativeMarks = (float)$question['negative_marks'];
    
    $totalMarks += $marks;
    
    if (isset($answers[$questionId])) {
        if ($answers[$questionId] === $correctOption) {
            $correctAnswers++;
            $obtainedMarks += $marks;
        } else {
            $obtainedMarks -= $negativeMarks;
        }
    }
}

// If no questions in database, calculate based on sample
if (count($questions) === 0) {
    // For sample questions, assume random scoring for demo
    $totalMarks = $totalQuestions;
    $correctAnswers = rand(ceil($totalQuestions * 0.4), ceil($totalQuestions * 0.9));
    $obtainedMarks = $correctAnswers;
}

// Calculate percentage
$percentage = $totalMarks > 0 ? ($obtainedMarks / $totalMarks) * 100 : 0;
$percentage = round($percentage, 2);
$passed = $percentage >= $test['passing_score'];

// Get user ID if logged in
$userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;

// Save attempt to database
try {
    $stmt = $pdo->prepare("
        INSERT INTO user_attempts (user_id, test_id, score, percentage, passed, time_taken_minutes, answers, completed_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    
    $answersJson = json_encode($answers);
    $stmt->execute([
        $userId,
        $testId,
        $obtainedMarks,
        $percentage,
        $passed,
        $timeTaken,
        $answersJson
    ]);
    
    $attemptId = $pdo->lastInsertId();
    
    // Update test statistics
    $pdo->prepare("UPDATE tests SET attempts_count = attempts_count + 1 WHERE id = ?")->execute([$testId]);
    
    // Recalculate average score
    $avgStmt = $pdo->prepare("SELECT AVG(percentage) as avg_score FROM user_attempts WHERE test_id = ?");
    $avgStmt->execute([$testId]);
    $avgResult = $avgStmt->fetch();
    $pdo->prepare("UPDATE tests SET avg_score = ? WHERE id = ?")->execute([$avgResult['avg_score'], $testId]);
    
    echo json_encode([
        'success' => true,
        'attemptId' => $attemptId,
        'score' => $obtainedMarks,
        'percentage' => $percentage,
        'passed' => $passed,
        'correctAnswers' => $correctAnswers,
        'totalQuestions' => $totalQuestions
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Failed to save test results: ' . $e->getMessage()]);
}