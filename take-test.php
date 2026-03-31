<?php
session_start();
require_once 'config/database.php';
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

// Fetch questions for this test
$questionsStmt = $pdo->prepare("
    SELECT * FROM questions 
    WHERE test_id = ? 
    ORDER BY order_num ASC, id ASC
");
$questionsStmt->execute([$testId]);
$questions = $questionsStmt->fetchAll();

// If no questions found in database, generate sample questions
if (count($questions) === 0) {
    $questions = generateSampleQuestions($test);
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

/**
 * Generate sample questions based on test category
 * This is used when no questions exist in the database
 */
function generateSampleQuestions($test) {
    $questionsCount = $test['questions_count'];
    $category = strtolower($test['category']);
    $questions = [];
    
    // Sample questions by category
    $sampleQuestions = getSampleQuestionsByCategory($category);
    
    for ($i = 0; $i < $questionsCount; $i++) {
        // Cycle through sample questions if we need more
        $sampleIndex = $i % count($sampleQuestions);
        $sample = $sampleQuestions[$sampleIndex];
        
        $questions[] = [
            'id' => null,
            'question_text' => "Q" . ($i + 1) . ": " . $sample['question'],
            'option_a' => $sample['options'][0],
            'option_b' => $sample['options'][1],
            'option_c' => $sample['options'][2],
            'option_d' => $sample['options'][3],
            'correct_option' => $sample['correct'],
            'marks' => 1,
            'negative_marks' => 0
        ];
    }
    
    return $questions;
}

/**
 * Get sample questions based on category
 */
function getSampleQuestionsByCategory($category) {
    $questionBanks = [
        'programming' => [
            [
                'question' => 'What is the correct way to declare a variable in JavaScript?',
                'options' => ['var myVariable;', 'variable myVariable;', 'v myVariable;', 'declare myVariable;'],
                'correct' => 'A'
            ],
            [
                'question' => 'Which of the following is NOT a data type in Python?',
                'options' => ['int', 'string', 'decimal', 'float'],
                'correct' => 'C'
            ],
            [
                'question' => 'What does HTML stand for?',
                'options' => ['Hyper Text Markup Language', 'High Tech Modern Language', 'Hyper Transfer Markup Language', 'Home Tool Markup Language'],
                'correct' => 'A'
            ],
            [
                'question' => 'Which keyword is used to define a function in JavaScript?',
                'options' => ['func', 'function', 'def', 'funct'],
                'correct' => 'B'
            ],
            [
                'question' => 'What is the correct file extension for Python files?',
                'options' => ['.python', '.pt', '.py', '.pn'],
                'correct' => 'C'
            ],
            [
                'question' => 'Which operator is used for strict equality comparison in JavaScript?',
                'options' => ['==', '===', '=', '!=='],
                'correct' => 'B'
            ],
            [
                'question' => 'What is the purpose of CSS in web development?',
                'options' => ['To create database structures', 'To style and layout web pages', 'To handle server-side logic', 'To manage version control'],
                'correct' => 'B'
            ],
            [
                'question' => 'Which of the following is a JavaScript framework?',
                'options' => ['Django', 'Laravel', 'React', 'Flask'],
                'correct' => 'C'
            ],
            [
                'question' => 'What does SQL stand for?',
                'options' => ['Structured Query Language', 'Simple Question Language', 'System Query Logic', 'Standard Queue Language'],
                'correct' => 'A'
            ],
            [
                'question' => 'Which method is used to add an element to the end of an array in JavaScript?',
                'options' => ['push()', 'append()', 'add()', 'insert()'],
                'correct' => 'A'
            ]
        ],
        'database' => [
            [
                'question' => 'Which SQL statement is used to retrieve data from a database?',
                'options' => ['GET', 'SELECT', 'RETRIEVE', 'FETCH'],
                'correct' => 'B'
            ],
            [
                'question' => 'What does ACID stand for in database transactions?',
                'options' => ['Atomicity, Consistency, Isolation, Durability', 'Access, Control, Information, Data', 'Algorithm, Computation, Interface, Database', 'Application, Code, Integration, Deployment'],
                'correct' => 'A'
            ],
            [
                'question' => 'Which type of join returns all records from both tables?',
                'options' => ['INNER JOIN', 'LEFT JOIN', 'FULL OUTER JOIN', 'RIGHT JOIN'],
                'correct' => 'C'
            ],
            [
                'question' => 'What is a primary key in a database?',
                'options' => ['A foreign key reference', 'A unique identifier for each record', 'A password for database access', 'The first column in any table'],
                'correct' => 'B'
            ],
            [
                'question' => 'Which SQL clause is used to filter records?',
                'options' => ['ORDER BY', 'GROUP BY', 'WHERE', 'HAVING'],
                'correct' => 'C'
            ]
        ],
        'web development' => [
            [
                'question' => 'What does CSS stand for?',
                'options' => ['Computer Style Sheets', 'Cascading Style Sheets', 'Creative Style Sheets', 'Colorful Style Sheets'],
                'correct' => 'B'
            ],
            [
                'question' => 'Which HTML tag is used to define an internal style sheet?',
                'options' => ['<css>', '<script>', '<style>', '<link>'],
                'correct' => 'C'
            ],
            [
                'question' => 'What is the correct HTML element for inserting a line break?',
                'options' => ['<break>', '<lb>', '<br>', '<newline>'],
                'correct' => 'C'
            ],
            [
                'question' => 'Which property is used to change the background color in CSS?',
                'options' => ['color', 'bgcolor', 'background-color', 'background'],
                'correct' => 'C'
            ],
            [
                'question' => 'What does responsive web design mean?',
                'options' => ['Fast loading websites', 'Websites that adapt to different screen sizes', 'Websites with animations', 'Websites with databases'],
                'correct' => 'B'
            ]
        ],
        'computer science' => [
            [
                'question' => 'What is the time complexity of binary search?',
                'options' => ['O(n)', 'O(log n)', 'O(n log n)', 'O(n²)'],
                'correct' => 'B'
            ],
            [
                'question' => 'Which data structure uses LIFO (Last In First Out) principle?',
                'options' => ['Queue', 'Stack', 'Tree', 'Graph'],
                'correct' => 'B'
            ],
            [
                'question' => 'What is the worst-case time complexity of quicksort?',
                'options' => ['O(n)', 'O(log n)', 'O(n log n)', 'O(n²)'],
                'correct' => 'D'
            ],
            [
                'question' => 'Which of the following is NOT a sorting algorithm?',
                'options' => ['Merge Sort', 'Bubble Sort', 'Binary Search', 'Quick Sort'],
                'correct' => 'C'
            ],
            [
                'question' => 'What is a linked list?',
                'options' => ['A type of array', 'A linear data structure with nodes', 'A sorting algorithm', 'A database table'],
                'correct' => 'B'
            ]
        ],
        'cloud computing' => [
            [
                'question' => 'What does AWS stand for?',
                'options' => ['Amazon Web Services', 'American Web Systems', 'Automated Web Services', 'Advanced Web Solutions'],
                'correct' => 'A'
            ],
            [
                'question' => 'Which of the following is NOT a cloud service model?',
                'options' => ['IaaS', 'PaaS', 'SaaS', 'DaaS'],
                'correct' => 'D'
            ],
            [
                'question' => 'What is serverless computing?',
                'options' => ['Computing without any servers', 'Running code without managing servers', 'Using only physical servers', 'Computing in space'],
                'correct' => 'B'
            ],
            [
                'question' => 'Which AWS service is used for object storage?',
                'options' => ['EC2', 'S3', 'Lambda', 'RDS'],
                'correct' => 'B'
            ],
            [
                'question' => 'What is the main benefit of cloud computing?',
                'options' => ['Higher costs', 'Scalability and flexibility', 'Slower performance', 'Limited access'],
                'correct' => 'B'
            ]
        ],
        'security' => [
            [
                'question' => 'What does HTTPS stand for?',
                'options' => ['HyperText Transfer Protocol Secure', 'High Transfer Protocol Secure', 'HyperText Transmission Protocol Secure', 'Home Transfer Protocol Secure'],
                'correct' => 'A'
            ],
            [
                'question' => 'What is a firewall?',
                'options' => ['A physical wall for servers', 'A network security system', 'A type of virus', 'A programming language'],
                'correct' => 'B'
            ],
            [
                'question' => 'What is two-factor authentication?',
                'options' => ['Two passwords', 'Two different authentication methods', 'Two user accounts', 'Two security questions'],
                'correct' => 'B'
            ],
            [
                'question' => 'What is phishing?',
                'options' => ['A type of fish', 'A cyber attack using deceptive emails', 'A security protocol', 'A programming technique'],
                'correct' => 'B'
            ],
            [
                'question' => 'What does VPN stand for?',
                'options' => ['Virtual Private Network', 'Very Private Network', 'Verified Public Network', 'Virtual Public Network'],
                'correct' => 'A'
            ]
        ],
        'data science' => [
            [
                'question' => 'What is machine learning?',
                'options' => ['Teaching machines to code', 'Algorithms that learn from data', 'Robot programming', 'Hardware development'],
                'correct' => 'B'
            ],
            [
                'question' => 'What is a neural network?',
                'options' => ['A computer network', 'A type of algorithm inspired by the human brain', 'A database structure', 'A programming language'],
                'correct' => 'B'
            ],
            [
                'question' => 'What is supervised learning?',
                'options' => ['Learning with a teacher', 'Learning from labeled data', 'Learning without guidance', 'Learning from mistakes'],
                'correct' => 'B'
            ],
            [
                'question' => 'What does NLP stand for in AI?',
                'options' => ['Neural Language Processing', 'Natural Language Processing', 'Network Language Protocol', 'New Learning Paradigm'],
                'correct' => 'B'
            ],
            [
                'question' => 'What is a decision tree?',
                'options' => ['A type of plant', 'A flowchart-like structure for decisions', 'A database index', 'A sorting algorithm'],
                'correct' => 'B'
            ]
        ],
        'devops' => [
            [
                'question' => 'What does CI/CD stand for?',
                'options' => ['Continuous Integration/Continuous Deployment', 'Computer Integration/Computer Deployment', 'Code Integration/Code Deployment', 'Central Integration/Central Deployment'],
                'correct' => 'A'
            ],
            [
                'question' => 'What is Docker?',
                'options' => ['A programming language', 'A containerization platform', 'A database', 'A web framework'],
                'correct' => 'B'
            ],
            [
                'question' => 'What is Kubernetes used for?',
                'options' => ['Database management', 'Container orchestration', 'Code editing', 'Network monitoring'],
                'correct' => 'B'
            ],
            [
                'question' => 'What is Infrastructure as Code (IaC)?',
                'options' => ['Writing code for applications', 'Managing infrastructure through code', 'Coding best practices', 'Hardware programming'],
                'correct' => 'B'
            ],
            [
                'question' => 'What is Git?',
                'options' => ['A programming language', 'A version control system', 'A database', 'A web server'],
                'correct' => 'B'
            ]
        ]
    ];
    
    // Return matching category or default to programming
    foreach ($questionBanks as $key => $questions) {
        if (strpos($category, $key) !== false) {
            return $questions;
        }
    }
    
    // Default to programming questions
    return $questionBanks['programming'];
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
                    <i class="bi bi-list-task me-1"></i><?php echo count($questions); ?> Questions | 
                    <i class="bi bi-clock me-1"></i><?php echo $test['duration_minutes']; ?> Minutes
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
                                <span class="palette-btn current me-2" style="width: 24px; height: 24px; cursor: default;"></span>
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