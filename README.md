# KnowEdge - Test Application

A PHP-based test application built with Bootstrap for responsive design. Users can browse, filter, and take tests across various categories.

## Features

- **Home Page**: Displays trending tests, test categories, statistics, and recently added tests
- **Tests Listing**: Browse all available tests with filtering by category, difficulty, and search
- **Test Details**: View detailed information about each test before starting
- **Responsive Design**: Works seamlessly on desktop, tablet, and mobile devices
- **Database Integration**: MySQL database with PDO for secure connections

## Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- XAMPP, WAMP, or similar local development environment

## Installation

### 1. Database Setup

1. Start your MySQL server (via XAMPP/WAMP)
2. Open phpMyAdmin or your preferred MySQL client
3. Create a new database named `knowedge`:
   ```sql
   CREATE DATABASE knowedge;
   ```
4. Import the schema file `database/schema.sql` into the database:
   ```bash
   mysql -u root -p knowedge < database/schema.sql
   ```
   Or import via phpMyAdmin by selecting the database and using the Import feature.

### 2. Application Setup

1. Copy the project files to your web server directory:
   - XAMPP: `C:\xampp\htdocs\dashboard\KnowEdge`
   - WAMP: `C:\wamp64\www\KnowEdge`

2. Update database configuration if needed in `config/database.php`:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'knowedge');
   define('DB_USER', 'root');
   define('DB_PASS', ''); // Your MySQL password
   ```

3. Access the application in your browser:
   - `http://localhost/dashboard/KnowEdge/`

## Project Structure

```
KnowEdge/
├── assets/
│   ├── css/
│   │   └── style.css          # Custom CSS styles
│   └── js/
│       └── main.js            # Custom JavaScript
├── config/
│   └── database.php           # Database configuration
├── database/
│   └── schema.sql             # Database schema and sample data
├── includes/
│   ├── header.php             # Header template with navigation
│   └── footer.php             # Footer template
├── index.php                  # Home page
├── tests.php                  # Tests listing page
├── test-details.php           # Test details page
├── about.php                  # About page
└── README.md                  # Documentation
```

## Database Schema

### Table: `tests`

| Column | Type | Description |
|--------|------|-------------|
| id | INT (Primary Key) | Unique test identifier |
| title | VARCHAR(255) | Test title |
| description | TEXT | Test description |
| category | VARCHAR(100) | Test category |
| duration_minutes | INT | Time limit in minutes |
| difficulty_level | ENUM | Beginner/Intermediate/Advanced |
| questions_count | INT | Number of questions |
| passing_score | INT | Required passing percentage |
| image_url | VARCHAR(500) | Test thumbnail image |
| is_trending | BOOLEAN | Featured on home page |
| is_active | BOOLEAN | Test availability |
| views_count | INT | Number of views |
| attempts_count | INT | Number of attempts |
| avg_score | DECIMAL | Average score |
| created_at | TIMESTAMP | Creation date |
| updated_at | TIMESTAMP | Last update date |

## Features Overview

### Home Page (`index.php`)
- Hero section with call-to-action
- Platform statistics (total tests, categories, attempts)
- Trending tests section
- Category browsing
- Recently added tests
- Call-to-action banner

### Tests Page (`tests.php`)
- Search functionality
- Category filter
- Difficulty level filter
- Sort options (Newest, Popular, Trending, Rating, A-Z)
- Pagination
- Responsive grid layout

### Test Details Page (`test-details.php`)
- Full test information
- Statistics (views, attempts, average score)
- Overview and details tabs
- Quick facts sidebar
- Tips for success
- Related tests

### About Page (`about.php`)
- Mission statement
- Features overview
- Platform statistics
- Company values
- Contact information

## Technologies Used

- **PHP**: Server-side scripting
- **MySQL**: Database management
- **Bootstrap 5**: Responsive CSS framework
- **Bootstrap Icons**: Icon library
- **Google Fonts**: Inter & Poppins fonts
- **PDO**: Secure database connections

## Browser Support

- Chrome (latest)
- Firefox (latest)
- Safari (latest)
- Edge (latest)
- Mobile browsers

## License

This project is open source and available for educational purposes.

## Support

For questions or issues, please contact: contact@knowedge.com