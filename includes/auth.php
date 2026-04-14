<?php
/**
 * Authentication Helper
 * 
 * Handles user authentication, session management, and related functions.
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

/**
 * Register a new user
 * 
 * @param string $username Username
 * @param string $email Email address
 * @param string $password Plain text password
 * @param string $full_name Full name (optional)
 * @return array ['success' => bool, 'message' => string, 'user_id' => int|null]
 */
function registerUser($username, $email, $password, $full_name = '') {
    try {
        $pdo = getDbConnection();
        
        // Check if username already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'Username already taken. Please choose another.'];
        }
        
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'Email already registered. Please login or use another email.'];
        }
        
        // Validate username format
        if (!preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username)) {
            return ['success' => false, 'message' => 'Username must be 3-20 characters, containing only letters, numbers, and underscores.'];
        }
        
        // Validate email format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Please enter a valid email address.'];
        }
        
        // Validate password strength
        if (strlen($password) < 6) {
            return ['success' => false, 'message' => 'Password must be at least 6 characters long.'];
        }
        
        // Hash password
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        
        // Generate avatar URL based on username
        $avatar_url = 'https://ui-avatars.com/api/?name=' . urlencode($full_name ?: $username) . '&background=0d6efd&color=fff&size=200';
        
        // Insert user
        $stmt = $pdo->prepare("
            INSERT INTO users (username, email, password_hash, full_name, avatar_url) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$username, $email, $password_hash, $full_name, $avatar_url]);
        
        $user_id = $pdo->lastInsertId();
        
        return ['success' => true, 'message' => 'Registration successful!', 'user_id' => $user_id];
        
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'An error occurred. Please try again later.'];
    }
}

/**
 * Authenticate user login
 * 
 * @param string $username_email Username or email
 * @param string $password Plain text password
 * @return array ['success' => bool, 'message' => string, 'user' => array|null]
 */
function loginUser($username_email, $password) {
    try {
        $pdo = getDbConnection();
        
// First check if user exists regardless of active status
        $stmt = $pdo->prepare("
            SELECT id, username, email, password_hash, full_name, avatar_url, is_active
            FROM users
            WHERE username = ? OR email = ?
        ");
        $stmt->execute([$username_email, $username_email]);
        $user = $stmt->fetch();

        if (!$user) {
            return ['success' => false, 'message' => 'User not found. Please check your credentials.'];
        }

        // Check if user is active
        if (!$user['is_active']) {
            return ['success' => false, 'message' => 'Your account is not active. Please contact admin at admin@gmail.com.'];
        }
        
        // Verify password
        if (!password_verify($password, $user['password_hash'])) {
            return ['success' => false, 'message' => 'Invalid password. Please try again.'];
        }
        
        // Update last login
        $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
        $stmt->execute([$user['id']]);
        
        // Set session variables
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['avatar_url'] = $user['avatar_url'];
        $_SESSION['logged_in'] = true;
        
        return [
            'success' => true, 
            'message' => 'Login successful! Welcome back, ' . htmlspecialchars($user['username']) . '!',
            'user' => $user
        ];
        
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'An error occurred. Please try again later.'];
    }
}

/**
 * Logout user
 */
function logoutUser() {
    // Unset all session variables
    $_SESSION = [];
    
    // Destroy the session cookie
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    // Destroy the session
    session_destroy();
}

/**
 * Check if user is logged in
 * 
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
}

/**
 * Get current user ID
 * 
 * @return int|null
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user data
 * 
 * @return array|null
 */
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    try {
        $pdo = getDbConnection();
        $stmt = $pdo->prepare("
            SELECT id, username, email, full_name, avatar_url, bio, phone, 
                   date_of_birth, gender, country, city, is_email_verified, 
                   last_login, created_at, is_premium, subscription_expires_at
            FROM users 
            WHERE id = ?
        ");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        return null;
    }
}

/**
 * Check if current user has premium subscription
 * 
 * @return bool
 */
function isPremiumUser() {
    if (!isLoggedIn()) {
        return false;
    }
    
    try {
        $pdo = getDbConnection();
        $stmt = $pdo->prepare("
            SELECT is_premium, subscription_expires_at 
            FROM users 
            WHERE id = ?
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        
        if (!$user) {
            return false;
        }
        
        // If is_premium is true, check if subscription has expired
        if ($user['is_premium']) {
            if ($user['subscription_expires_at']) {
                $expiresAt = strtotime($user['subscription_expires_at']);
                $now = time();
                
                // If subscription has expired, update the status
                if ($expiresAt < $now) {
                    $updateStmt = $pdo->prepare("UPDATE users SET is_premium = 0 WHERE id = ?");
                    $updateStmt->execute([$_SESSION['user_id']]);
                    return false;
                }
                
                return true;
            }
            // If is_premium is set but no expiration, treat as lifetime premium
            return true;
        }
        
        return false;
    } catch (PDOException $e) {
        return false;
    }
}

/**
 * Refresh premium status in session
 */
function refreshPremiumStatus() {
    global $premiumUser;
    $premiumUser = isPremiumUser();
}

/**
 * Check if user can access a test
 * 
 * @param int $testId Test ID
 * @return array ['can_access' => bool, 'is_premium_test' => bool, 'reason' => string]
 */
function canAccessTest($testId) {
    try {
        $pdo = getDbConnection();
        
        // Get test premium status
        $stmt = $pdo->prepare("SELECT is_premium FROM tests WHERE id = ?");
        $stmt->execute([$testId]);
        $test = $stmt->fetch();
        
        if (!$test) {
            return ['can_access' => false, 'is_premium_test' => false, 'reason' => 'Test not found'];
        }
        
        $isPremiumTest = (bool)$test['is_premium'];
        
        // If test is free, anyone can access
        if (!$isPremiumTest) {
            return ['can_access' => true, 'is_premium_test' => false, 'reason' => ''];
        }
        
        // If test is premium, user must be logged in and have premium subscription
        if (!isLoggedIn()) {
            return ['can_access' => false, 'is_premium_test' => true, 'reason' => 'login_required'];
        }
        
        if (!isPremiumUser()) {
            return ['can_access' => false, 'is_premium_test' => true, 'reason' => 'premium_required'];
        }
        
        return ['can_access' => true, 'is_premium_test' => true, 'reason' => ''];
        
    } catch (PDOException $e) {
        return ['can_access' => false, 'is_premium_test' => false, 'reason' => 'error'];
    }
}

/**
 * Update user profile
 * 
 * @param int $user_id User ID
 * @param array $data Profile data
 * @return array ['success' => bool, 'message' => string]
 */
function updateProfile($user_id, $data) {
    try {
        $pdo = getDbConnection();
        
        $allowed_fields = ['full_name', 'bio', 'phone', 'date_of_birth', 'gender', 'country', 'city'];
        $updates = [];
        $values = [];
        
        foreach ($allowed_fields as $field) {
            if (array_key_exists($field, $data)) {
                $updates[] = "$field = ?";
                $values[] = $data[$field] ?: null;
            }
        }
        
        // Update avatar URL if full_name changed
        if (isset($data['full_name']) && !empty($data['full_name'])) {
            $avatar_url = 'https://ui-avatars.com/api/?name=' . urlencode($data['full_name']) . '&background=0d6efd&color=fff&size=200';
            $updates[] = "avatar_url = ?";
            $values[] = $avatar_url;
        }
        
        if (empty($updates)) {
            return ['success' => false, 'message' => 'No changes to update.'];
        }
        
        $values[] = $user_id;
        $sql = "UPDATE users SET " . implode(', ', $updates) . " WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($values);
        
        // Update session if full_name was changed
        if (isset($data['full_name'])) {
            $_SESSION['full_name'] = $data['full_name'];
            if (isset($avatar_url)) {
                $_SESSION['avatar_url'] = $avatar_url;
            }
        }
        
        return ['success' => true, 'message' => 'Profile updated successfully!'];
        
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'An error occurred. Please try again later.'];
    }
}

/**
 * Change user password
 * 
 * @param int $user_id User ID
 * @param string $current_password Current password
 * @param string $new_password New password
 * @return array ['success' => bool, 'message' => string]
 */
function changePassword($user_id, $current_password, $new_password) {
    try {
        $pdo = getDbConnection();
        
        // Get current password hash
        $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        if (!$user) {
            return ['success' => false, 'message' => 'User not found.'];
        }
        
        // Verify current password
        if (!password_verify($current_password, $user['password_hash'])) {
            return ['success' => false, 'message' => 'Current password is incorrect.'];
        }
        
        // Validate new password
        if (strlen($new_password) < 6) {
            return ['success' => false, 'message' => 'New password must be at least 6 characters long.'];
        }
        
        // Update password
        $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
        $stmt->execute([$new_hash, $user_id]);
        
        return ['success' => true, 'message' => 'Password changed successfully!'];
        
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'An error occurred. Please try again later.'];
    }
}

/**
 * Get user statistics
 * 
 * @param int $user_id User ID
 * @return array
 */
function getUserStats($user_id) {
    try {
        $pdo = getDbConnection();
        
        $stats = [];
        
        // Total attempts
        $stmt = $pdo->prepare("SELECT COUNT(*) as total_attempts FROM user_attempts WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $stats['total_attempts'] = $stmt->fetch()['total_attempts'] ?? 0;
        
        // Passed tests
        $stmt = $pdo->prepare("SELECT COUNT(*) as passed_tests FROM user_attempts WHERE user_id = ? AND passed = 1");
        $stmt->execute([$user_id]);
        $stats['passed_tests'] = $stmt->fetch()['passed_tests'] ?? 0;
        
        // Average score
        $stmt = $pdo->prepare("SELECT AVG(percentage) as avg_score FROM user_attempts WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $stats['avg_score'] = round($stmt->fetch()['avg_score'] ?? 0, 2);
        
        // Recent attempts
        $stmt = $pdo->prepare("
            SELECT ua.*, t.title, t.category 
            FROM user_attempts ua 
            JOIN tests t ON ua.test_id = t.id 
            WHERE ua.user_id = ? 
            ORDER BY ua.completed_at DESC 
            LIMIT 5
        ");
        $stmt->execute([$user_id]);
        $stats['recent_attempts'] = $stmt->fetchAll();
        
        return $stats;
        
    } catch (PDOException $e) {
        return ['total_attempts' => 0, 'passed_tests' => 0, 'avg_score' => 0, 'recent_attempts' => []];
    }
}

/**
 * Require login - redirect to login page if not logged in
 */
function requireLogin() {
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header('Location: login.php');
        exit;
    }
}

/**
 * Admin Authentication Functions
 */

/**
 * Authenticate admin login
 * 
 * @param string $email Admin email
 * @param string $password Admin password
 * @return array ['success' => bool, 'message' => string]
 */
function loginAdmin($email, $password) {
    // Static admin credentials (can be moved to database later)
    $admin_email = 'admin@gmail.com';
    $admin_password = 'admin@123';
    
    if ($email === $admin_email && $password === $admin_password) {
        // Set admin session variables
        $_SESSION['admin_id'] = 1;
        $_SESSION['admin_email'] = $admin_email;
        $_SESSION['admin_name'] = 'Administrator';
        $_SESSION['admin_logged_in'] = true;
        
        return [
            'success' => true, 
            'message' => 'Admin login successful! Welcome back, Administrator!'
        ];
    }
    
    return ['success' => false, 'message' => 'Invalid admin credentials.'];
}

/**
 * Check if admin is logged in
 * 
 * @return bool
 */
function isAdminLoggedIn() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

/**
 * Logout admin
 */
function logoutAdmin() {
    // Unset admin session variables
    unset($_SESSION['admin_id']);
    unset($_SESSION['admin_email']);
    unset($_SESSION['admin_name']);
    unset($_SESSION['admin_logged_in']);
}

/**
 * Require admin login - redirect to admin login page if not logged in
 */
function requireAdminLogin() {
    if (!isAdminLoggedIn()) {
        $_SESSION['redirect_after_admin_login'] = $_SERVER['REQUEST_URI'];
        header('Location: admin-login.php');
        exit;
    }
}

/**
 * Get admin statistics
 * 
 * @return array
 */
function getAdminStats() {
    try {
        $pdo = getDbConnection();
        
        $stats = [];
        
        // Total users
        $stmt = $pdo->query("SELECT COUNT(*) as total_users FROM users");
        $stats['total_users'] = $stmt->fetch()['total_users'] ?? 0;
        
        // Total tests
        $stmt = $pdo->query("SELECT COUNT(*) as total_tests FROM tests");
        $stats['total_tests'] = $stmt->fetch()['total_tests'] ?? 0;
        
        // Total attempts
        $stmt = $pdo->query("SELECT COUNT(*) as total_attempts FROM user_attempts");
        $stats['total_attempts'] = $stmt->fetch()['total_attempts'] ?? 0;
        
        // Premium users
        $stmt = $pdo->query("SELECT COUNT(*) as premium_users FROM users WHERE is_premium = 1");
        $stats['premium_users'] = $stmt->fetch()['premium_users'] ?? 0;
        
        // Active tests
        $stmt = $pdo->query("SELECT COUNT(*) as active_tests FROM tests WHERE is_active = 1");
        $stats['active_tests'] = $stmt->fetch()['active_tests'] ?? 0;
        
        // Recent users (last 7 days)
        $stmt = $pdo->query("SELECT COUNT(*) as recent_users FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
        $stats['recent_users'] = $stmt->fetch()['recent_users'] ?? 0;
        
        return $stats;
        
    } catch (PDOException $e) {
        return [
            'total_users' => 0, 
            'total_tests' => 0, 
            'total_attempts' => 0,
            'premium_users' => 0,
            'active_tests' => 0,
            'recent_users' => 0
        ];
    }
}
