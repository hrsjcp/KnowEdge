-- Migration script to add new columns and tables for test submission tracking
-- Run this if you already have an existing database

USE knowedge;

-- Add new columns to user_attempts table if they don't exist
ALTER TABLE user_attempts 
ADD COLUMN IF NOT EXISTS correct_answers INT DEFAULT 0 AFTER answers,
ADD COLUMN IF NOT EXISTS incorrect_answers INT DEFAULT 0 AFTER correct_answers,
ADD COLUMN IF NOT EXISTS unanswered INT DEFAULT 0 AFTER incorrect_answers;

-- Create test_sessions table if it doesn't exist
CREATE TABLE IF NOT EXISTS test_sessions (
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