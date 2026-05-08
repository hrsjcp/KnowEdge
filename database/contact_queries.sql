-- Contact queries table
-- Stores messages submitted from contact.php

DROP TABLE IF EXISTS contact_queries;

CREATE TABLE IF NOT EXISTS contact_queries (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('new','read','replied','closed') NOT NULL DEFAULT 'new',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

    INDEX idx_contact_queries_user_id (user_id),
    CONSTRAINT fk_contact_queries_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- If you already created the table earlier, run this once as a migration:
-- ALTER TABLE contact_queries
--   ADD COLUMN user_id INT UNSIGNED NOT NULL AFTER id,
--   ADD INDEX idx_contact_queries_user_id (user_id);

-- If you already created the table with full_name/email earlier, run this migration once:
-- ALTER TABLE contact_queries
--   DROP COLUMN full_name,
--   DROP COLUMN email;
