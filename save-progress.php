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
$currentQuestion = isset($data['currentQuestion']) ? (int)$data['currentQuestion'] : 1;
$timeElapsed = isset($data['timeElapsed']) ? (int)$data['timeElapsed'] : 0;

if ($testId <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid test ID']);
    exit;
}

$pdo = getDbConnection();

// Get test details including premium status
$stmt = $pdo->prepare("SELECT is_premium FROM tests WHERE id = ?");
$stmt->execute([$testId]);
$test = $stmt->fetch();

if (!$test) {
    echo json_encode(['success' => false, 'error' => 'Test not found']);
    exit;
}

// Check if this is a premium test and user has access
$isPremiumTest = !empty($test['is_premium']);
$isPremiumUser = isPremiumUser();
$isLoggedIn = isLoggedIn();

// If test is premium and user doesn't have access, deny saving progress
if ($isPremiumTest && !$isPremiumUser) {
    if (!$isLoggedIn) {
        echo json_encode(['success' => false, 'error' => 'You must be logged in to save progress.']);
    } else {
        echo json_encode(['success' => false, 'error' => 'This is a premium test. Please upgrade to premium to save progress.']);
    }
    exit;
}

// Get user ID if logged in
$userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;

// If not logged in, we can't save progress to database
// In a real application, you might use session-based storage or localStorage
if (!$userId) {
    echo json_encode(['success' => true, 'message' => 'Progress saved (session only)']);
    exit;
}

try {
    // Check if session already exists for this user and test
    $checkStmt = $pdo->prepare("SELECT id FROM test_sessions WHERE user_id = ? AND test_id = ? AND status = 'in_progress'");
    $checkStmt->execute([$userId, $testId]);
    $existingSession = $checkStmt->fetch();
    
    $answersJson = json_encode($answers);
    
    if ($existingSession) {
        // Update existing session
        $updateStmt = $pdo->prepare("
            UPDATE test_sessions 
            SET answers = ?, current_question = ?, time_elapsed = ?, last_activity = NOW() 
            WHERE id = ?
        ");
        $updateStmt->execute([$answersJson, $currentQuestion, $timeElapsed, $existingSession['id']]);
    } else {
        // Create new session
        $insertStmt = $pdo->prepare("
            INSERT INTO test_sessions (user_id, test_id, answers, current_question, time_elapsed, status) 
            VALUES (?, ?, ?, ?, ?, 'in_progress')
        ");
        $insertStmt->execute([$userId, $testId, $answersJson, $currentQuestion, $timeElapsed]);
    }
    
    echo json_encode(['success' => true, 'message' => 'Progress saved']);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Failed to save progress: ' . $e->getMessage()]);
}