-- Migration: Add Dynamic View Count to Tests
-- Date: 2026-04-01
-- Description: This migration documents the implementation of dynamic view counting
--              for tests. The views_count column already exists in the tests table.
--              This migration ensures the column is properly configured and documents
--              the view increment logic.

-- The views_count column should already exist in the tests table with default value 0
-- If not, run this ALTER TABLE statement:
-- ALTER TABLE tests ADD COLUMN IF NOT EXISTS views_count INT DEFAULT 0 AFTER is_active;

-- View count is incremented in the following scenarios:
-- 1. When a user views test details (test-details.php)
-- 2. When a user starts/takes a test (take-test.php)

-- SQL to manually verify view counts:
-- SELECT id, title, views_count, attempts_count FROM tests ORDER BY views_count DESC;

-- SQL to reset view counts (if needed for testing):
-- UPDATE tests SET views_count = 0;

-- Note: The view count increment is handled by PHP code using prepared statements:
-- UPDATE tests SET views_count = views_count + 1 WHERE id = ?