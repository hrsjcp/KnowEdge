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

// If no questions in database, use sample questions count
$totalQuestions = count($questions) > 0 ? count($questions) : $test['questions_count'];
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

// If no questions in database, calculate based on sample questions
if (count($questions) === 0) {
    // For sample questions, we need to match against the generated sample questions
    // The frontend generates sample questions in the same order as our sample bank
    $sampleQuestions = getSampleQuestionsForScoring($test);
    $totalMarks = $totalQuestions;
    
    foreach ($sampleQuestions as $index => $sample) {
        $displayId = $index + 1;
        $correctOption = $sample['correct'];
        $marks = 1; // Default 1 mark for sample questions
        $negativeMarks = 0;
        
        if (isset($answers[$displayId])) {
            if ($answers[$displayId] === $correctOption) {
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

/**
 * Get sample questions for scoring when no database questions exist
 * This must match the same sample questions generated in take-test.php
 */
function getSampleQuestionsForScoring($test) {
    $questionsCount = $test['questions_count'];
    $category = strtolower($test['category']);
    $questions = [];
    
    $questionBanks = [
        'programming' => [
            ['question' => '', 'options' => [], 'correct' => 'A'],
            ['question' => '', 'options' => [], 'correct' => 'C'],
            ['question' => '', 'options' => [], 'correct' => 'A'],
            ['question' => '', 'options' => [], 'correct' => 'B'],
            ['question' => '', 'options' => [], 'correct' => 'C'],
            ['question' => '', 'options' => [], 'correct' => 'B'],
            ['question' => '', 'options' => [], 'correct' => 'B'],
            ['question' => '', 'options' => [], 'correct' => 'C'],
            ['question' => '', 'options' => [], 'correct' => 'A'],
            ['question' => '', 'options' => [], 'correct' => 'A']
        ],
        'database' => [
            ['question' => '', 'options' => [], 'correct' => 'B'],
            ['question' => '', 'options' => [], 'correct' => 'A'],
            ['question' => '', 'options' => [], 'correct' => 'C'],
            ['question' => '', 'options' => [], 'correct' => 'B'],
            ['question' => '', 'options' => [], 'correct' => 'C']
        ],
        'web development' => [
            ['question' => '', 'options' => [], 'correct' => 'B'],
            ['question' => '', 'options' => [], 'correct' => 'C'],
            ['question' => '', 'options' => [], 'correct' => 'C'],
            ['question' => '', 'options' => [], 'correct' => 'C'],
            ['question' => '', 'options' => [], 'correct' => 'B']
        ],
        'computer science' => [
            ['question' => '', 'options' => [], 'correct' => 'B'],
            ['question' => '', 'options' => [], 'correct' => 'B'],
            ['question' => '', 'options' => [], 'correct' => 'D'],
            ['question' => '', 'options' => [], 'correct' => 'C'],
            ['question' => '', 'options' => [], 'correct' => 'B']
        ],
        'cloud computing' => [
            ['question' => '', 'options' => [], 'correct' => 'A'],
            ['question' => '', 'options' => [], 'correct' => 'D'],
            ['question' => '', 'options' => [], 'correct' => 'B'],
            ['question' => '', 'options' => [], 'correct' => 'B'],
            ['question' => '', 'options' => [], 'correct' => 'B']
        ],
        'security' => [
            ['question' => '', 'options' => [], 'correct' => 'A'],
            ['question' => '', 'options' => [], 'correct' => 'B'],
            ['question' => '', 'options' => [], 'correct' => 'B'],
            ['question' => '', 'options' => [], 'correct' => 'B'],
            ['question' => '', 'options' => [], 'correct' => 'A']
        ],
        'data science' => [
            ['question' => '', 'options' => [], 'correct' => 'B'],
            ['question' => '', 'options' => [], 'correct' => 'B'],
            ['question' => '', 'options' => [], 'correct' => 'B'],
            ['question' => '', 'options' => [], 'correct' => 'B'],
            ['question' => '', 'options' => [], 'correct' => 'B']
        ],
        'devops' => [
            ['question' => '', 'options' => [], 'correct' => 'A'],
            ['question' => '', 'options' => [], 'correct' => 'B'],
            ['question' => '', 'options' => [], 'correct' => 'B'],
            ['question' => '', 'options' => [], 'correct' => 'B'],
            ['question' => '', 'options' => [], 'correct' => 'B']
        ]
    ];
    
    // Get the sample questions for this category
    $categoryQuestions = [];
    foreach ($questionBanks as $key => $qs) {
        if (strpos($category, $key) !== false) {
            $categoryQuestions = $qs;
            break;
        }
    }
    
    // Default to programming if no match
    if (empty($categoryQuestions)) {
        $categoryQuestions = $questionBanks['programming'];
    }
    
    // Generate the correct answers in order (cycling through sample questions)
    $sampleQuestions = [];
    for ($i = 0; $i < $questionsCount; $i++) {
        $sampleIndex = $i % count($categoryQuestions);
        $sampleQuestions[] = [
            'correct' => $categoryQuestions[$sampleIndex]['correct']
        ];
    }
    
    return $sampleQuestions;
}
