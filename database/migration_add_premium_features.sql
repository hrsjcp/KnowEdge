-- Migration to add premium features support
-- Run this SQL in your MySQL database to enable premium/paid tests

-- Add is_premium column to tests table (0 = free, 1 = premium)
ALTER TABLE tests ADD COLUMN is_premium TINYINT(1) DEFAULT 0;

-- Add subscription columns to users table
ALTER TABLE users ADD COLUMN is_premium TINYINT(1) DEFAULT 0;
ALTER TABLE users ADD COLUMN subscription_expires_at DATETIME NULL;

-- Mark some existing tests as premium (you can adjust which tests are premium)
-- For example, let's mark tests with id > 5 as premium (adjust based on your needs)
UPDATE tests SET is_premium = 1 WHERE id > 5;

-- Create subscription history table for tracking
CREATE TABLE IF NOT EXISTS subscription_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    started_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME NOT NULL,
    amount DECIMAL(10,2),
    status ENUM('active', 'expired', 'cancelled') DEFAULT 'active',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
