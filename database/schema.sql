-- KnowEdge Database Schema
-- Database Name: knowedge

-- Create database if not exists
CREATE DATABASE IF NOT EXISTS knowedge;
USE knowedge;

-- ==========================================
-- Users Table
-- ==========================================
DROP TABLE IF EXISTS users;
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100),
    avatar_url VARCHAR(500) DEFAULT 'https://ui-avatars.com/api/?name=User&background=0d6efd&color=fff&size=200',
    bio TEXT,
    phone VARCHAR(20),
    date_of_birth DATE,
    gender ENUM('Male', 'Female', 'Other', 'Prefer not to say') DEFAULT 'Prefer not to say',
    country VARCHAR(50),
    city VARCHAR(50),
    is_email_verified BOOLEAN DEFAULT FALSE,
    verification_token VARCHAR(100),
    reset_token VARCHAR(100),
    reset_token_expires TIMESTAMP NULL,
    is_active BOOLEAN DEFAULT TRUE,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_premium BOOLEAN DEFAULT FALSE,
    subscription_expires_at TIMESTAMP NULL,
    INDEX idx_email (email),
    INDEX idx_username (username),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================
-- User Test Attempts Table
-- ==========================================
DROP TABLE IF EXISTS user_attempts;
CREATE TABLE user_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    test_id INT NOT NULL,
    score DECIMAL(5,2) DEFAULT 0.00,
    percentage DECIMAL(5,2) DEFAULT 0.00,
    passed BOOLEAN DEFAULT FALSE,
    time_taken_minutes INT DEFAULT 0,
    answers TEXT,
    correct_answers INT DEFAULT 0,
    incorrect_answers INT DEFAULT 0,
    unanswered INT DEFAULT 0,
    started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (test_id) REFERENCES tests(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_test (test_id),
    INDEX idx_user_test (user_id, test_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================
-- Test Sessions Table (for tracking in-progress tests)
-- ==========================================
DROP TABLE IF EXISTS test_sessions;
CREATE TABLE test_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    test_id INT NOT NULL,
    answers TEXT,
    current_question INT DEFAULT 1,
    time_elapsed INT DEFAULT 0,
    status ENUM('in_progress', 'abandoned', 'completed') DEFAULT 'in_progress',
    started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (test_id) REFERENCES tests(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_test (test_id),
    INDEX idx_status (status),
    INDEX idx_user_test (user_id, test_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================
-- Questions Table
-- ==========================================
DROP TABLE IF EXISTS questions;
CREATE TABLE questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    test_id INT NOT NULL,
    question_text TEXT NOT NULL,
    option_a VARCHAR(500) NOT NULL,
    option_b VARCHAR(500) NOT NULL,
    option_c VARCHAR(500) NOT NULL,
    option_d VARCHAR(500) NOT NULL,
    correct_option ENUM('A', 'B', 'C', 'D') NOT NULL,
    explanation TEXT,
    marks INT DEFAULT 1,
    negative_marks DECIMAL(3,1) DEFAULT 0.0,
    order_num INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (test_id) REFERENCES tests(id) ON DELETE CASCADE,
    INDEX idx_test (test_id),
    INDEX idx_order (test_id, order_num)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================
-- Tests Table (Existing)
-- ==========================================
DROP TABLE IF EXISTS tests;

-- Create tests table
CREATE TABLE tests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    category VARCHAR(100) NOT NULL,
    duration_minutes INT DEFAULT 30,
    difficulty_level ENUM('Beginner', 'Intermediate', 'Advanced') DEFAULT 'Intermediate',
    questions_count INT DEFAULT 10,
    passing_score INT DEFAULT 60,
    image_url VARCHAR(500),
    is_trending BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    views_count INT DEFAULT 0,
    attempts_count INT DEFAULT 0,
    avg_score DECIMAL(5,2) DEFAULT 0.00,
    is_premium BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_category (category),
    INDEX idx_trending (is_trending),
    INDEX idx_difficulty (difficulty_level),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert sample data for testing
INSERT INTO tests (title, description, category, duration_minutes, difficulty_level, questions_count, passing_score, image_url, is_trending, views_count, attempts_count, avg_score) VALUES
('JavaScript Fundamentals Test', 'Test your knowledge of JavaScript basics including variables, data types, operators, control structures, and functions.', 'Programming', 30, 'Beginner', 20, 60, 'https://via.placeholder.com/300x200/007bff/ffffff?text=JavaScript', TRUE, 1500, 450, 72.50),
('Python Advanced Concepts', 'Deep dive into Python advanced topics like decorators, generators, context managers, and metaclasses.', 'Programming', 45, 'Advanced', 25, 70, 'https://via.placeholder.com/300x200/28a745/ffffff?text=Python', TRUE, 1200, 320, 68.30),
('SQL Database Mastery', 'Comprehensive test on SQL queries, joins, subqueries, indexes, and database optimization techniques.', 'Database', 40, 'Intermediate', 30, 65, 'https://via.placeholder.com/300x200/dc3545/ffffff?text=SQL', TRUE, 980, 280, 75.20),
('HTML5 & CSS3 Essentials', 'Test your skills in modern HTML5 semantic elements and CSS3 features including flexbox and grid layouts.', 'Web Development', 25, 'Beginner', 20, 60, 'https://via.placeholder.com/300x200/fd7e14/ffffff?text=HTML+CSS', FALSE, 850, 310, 78.90),
('React.js Components', 'Evaluate your understanding of React components, hooks, state management, and lifecycle methods.', 'Web Development', 35, 'Intermediate', 20, 65, 'https://via.placeholder.com/300x200/6f42c1/ffffff?text=React', TRUE, 1800, 520, 71.40),
('Node.js Backend Development', 'Test your Node.js skills including Express.js, middleware, REST APIs, and authentication.', 'Programming', 45, 'Advanced', 25, 70, 'https://via.placeholder.com/300x200/20c997/ffffff?text=Node.js', FALSE, 720, 180, 69.80),
('Data Structures & Algorithms', 'Comprehensive test on arrays, linked lists, trees, graphs, sorting, and searching algorithms.', 'Computer Science', 60, 'Advanced', 30, 60, 'https://via.placeholder.com/300x200/17a2b8/ffffff?text=DSA', TRUE, 2100, 620, 64.20),
('PHP Web Development', 'Test your PHP knowledge including OOP, MySQL integration, sessions, and security best practices.', 'Programming', 35, 'Intermediate', 25, 65, 'https://via.placeholder.com/300x200/6c757d/ffffff?text=PHP', FALSE, 650, 195, 73.10),
('AWS Cloud Fundamentals', 'Introduction to AWS services including EC2, S3, Lambda, and basic cloud architecture concepts.', 'Cloud Computing', 30, 'Beginner', 20, 60, 'https://via.placeholder.com/300x200/ff9900/ffffff?text=AWS', TRUE, 1350, 410, 70.60),
('Cybersecurity Basics', 'Test your knowledge of security fundamentals, encryption, authentication, and common vulnerabilities.', 'Security', 30, 'Intermediate', 20, 70, 'https://via.placeholder.com/300x200/343a40/ffffff?text=Security', FALSE, 890, 267, 76.30),
('Machine Learning Intro', 'Basic concepts of machine learning including supervised/unsupervised learning and neural networks.', 'Data Science', 45, 'Intermediate', 25, 65, 'https://via.placeholder.com/300x200/e83e8c/ffffff?text=ML', TRUE, 1650, 495, 67.80),
('DevOps Practices', 'Test your understanding of CI/CD, Docker, Kubernetes, and infrastructure as code.', 'DevOps', 40, 'Advanced', 25, 70, 'https://via.placeholder.com/300x200/007bff/ffffff?text=DevOps', FALSE, 540, 162, 72.90);