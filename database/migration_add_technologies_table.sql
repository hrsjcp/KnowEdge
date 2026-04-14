-- ==========================================
-- Learning Path Table
-- ==========================================
DROP TABLE IF EXISTS learning_path;

CREATE TABLE learning_path (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    category VARCHAR(100) NOT NULL,
    image_url VARCHAR(500),
    is_premium BOOLEAN DEFAULT FALSE,
    is_trending BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    views_count INT DEFAULT 0,
    resources_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_category (category),
    INDEX idx_premium (is_premium),
    INDEX idx_trending (is_trending),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert sample data for learning_path
INSERT INTO learning_path (title, description, category, image_url, is_premium, is_trending, views_count, resources_count) VALUES
('JavaScript', 'JavaScript is a high-level, interpreted programming language that is a core technology of the World Wide Web.', 'Programming', 'https://via.placeholder.com/300x200/007bff/ffffff?text=JavaScript', FALSE, TRUE, 1500, 25),
('Python', 'Python is a high-level, interpreted programming language known for its simplicity and readability.', 'Programming', 'https://via.placeholder.com/300x200/28a745/ffffff?text=Python', FALSE, TRUE, 1200, 20),
('React.js', 'React is a JavaScript library for building user interfaces, particularly single-page applications.', 'Web Development', 'https://via.placeholder.com/300x200/6f42c1/ffffff?text=React', TRUE, TRUE, 1800, 15),
('Node.js', 'Node.js is an open-source, cross-platform, JavaScript runtime environment that executes JavaScript code outside a web browser.', 'Programming', 'https://via.placeholder.com/300x200/20c997/ffffff?text=Node.js', FALSE, FALSE, 720, 12),
('HTML5', 'HTML5 is the latest evolution of the standard that defines HTML. It includes new features like semantic tags and multimedia support.', 'Web Development', 'https://via.placeholder.com/300x200/fd7e14/ffffff?text=HTML5', FALSE, TRUE, 850, 18),
('CSS3', 'CSS3 is the latest version of the Cascading Style Sheets language, featuring new selectors, properties, and animations.', 'Web Development', 'https://via.placeholder.com/300x200/ffc107/ffffff?text=CSS3', FALSE, FALSE, 650, 16),
('MySQL', 'MySQL is an open-source relational database management system based on SQL.', 'Database', 'https://via.placeholder.com/300x200/4479a1/ffffff?text=MySQL', FALSE, TRUE, 980, 22),
('MongoDB', 'MongoDB is a source-available cross-platform document-oriented database program.', 'Database', 'https://via.placeholder.com/300x200/47a248/ffffff?text=MongoDB', TRUE, FALSE, 540, 14),
('Git', 'Git is a distributed version control system for tracking changes in source code during software development.', 'Tools', 'https://via.placeholder.com/300x200/f05032/ffffff?text=Git', FALSE, TRUE, 1350, 30),
('Docker', 'Docker is a set of platform as a service products that use OS-level virtualization to deliver software in packages called containers.', 'DevOps', 'https://via.placeholder.com/300x200/2496ed/ffffff?text=Docker', TRUE, TRUE, 1650, 18);