<?php
/**
 * Admin Header
 * 
 * Common header for admin pages with navigation.
 */

require_once __DIR__ . '/../../includes/auth.php';

// Require admin login for all admin pages
requireAdminLogin();

// Get admin stats for sidebar
$adminStats = getAdminStats();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle ?? 'Admin Panel'); ?> - KnowEdge Admin</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    
    <style>
        :root {
            --admin-primary: #1e3a5f;
            --admin-secondary: #2c5282;
            --admin-dark: #0d2137;
            --sidebar-width: 280px;
        }
        
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        /* Sidebar Styles */
        .admin-sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: var(--sidebar-width);
            background: linear-gradient(180deg, var(--admin-primary) 0%, var(--admin-dark) 100%);
            color: white;
            overflow-y: auto;
            z-index: 1000;
            transition: transform 0.3s ease;
        }
        
        .admin-sidebar .sidebar-header {
            padding: 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .admin-sidebar .sidebar-header h4 {
            margin: 0;
            font-weight: 700;
        }
        
        .admin-sidebar .sidebar-header small {
            opacity: 0.7;
        }
        
        .admin-sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 0.75rem 1.5rem;
            border-left: 3px solid transparent;
            transition: all 0.2s ease;
        }
        
        .admin-sidebar .nav-link:hover,
        .admin-sidebar .nav-link.active {
            color: white;
            background-color: rgba(255, 255, 255, 0.1);
            border-left-color: #fff;
        }
        
        .admin-sidebar .nav-link i {
            width: 24px;
            margin-right: 10px;
        }
        
        .sidebar-stats {
            padding: 1rem 1.5rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            margin-top: auto;
        }
        
        .stat-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
            font-size: 0.875rem;
        }
        
        .stat-item span:last-child {
            font-weight: 600;
        }
        
        /* Main Content */
        .admin-content {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            padding-right: 1.5rem;
            padding-bottom: 2rem;
        }
        
        /* Top Navbar */
        .admin-navbar {
            background: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            padding: 1rem 1.5rem;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .admin-navbar .page-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--admin-primary);
            margin: 0;
        }
        
        .admin-navbar .admin-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .admin-navbar .admin-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--admin-primary);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }
        
        /* Cards */
        .admin-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            border: none;
        }
        
        .admin-card .card-header {
            background: transparent;
            border-bottom: 1px solid #eee;
            padding: 1rem 1.5rem;
            font-weight: 600;
        }
        
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            transition: transform 0.2s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-2px);
        }
        
        .stat-card .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }
        
        .stat-card .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--admin-primary);
        }
        
        .stat-card .stat-label {
            color: #6c757d;
            font-size: 0.875rem;
        }
        
        /* Tables */
        .admin-table th {
            background-color: #f8f9fa;
            font-weight: 600;
            border-bottom: 2px solid #dee2e6;
        }
        
        .admin-table td {
            vertical-align: middle;
        }
        
        /* Buttons */
        .btn-admin {
            background: var(--admin-primary);
            color: white;
            border: none;
        }
        
        .btn-admin:hover {
            background: var(--admin-secondary);
            color: white;
        }
        
        /* Mobile Responsive */
        @media (max-width: 991.98px) {
            .admin-sidebar {
                transform: translateX(-100%);
            }
            
            .admin-sidebar.show {
                transform: translateX(0);
            }
            
            .admin-content {
                margin-left: 0;
                padding-left: 1rem;
                padding-right: 1rem;
            }
            
            .sidebar-toggle {
                display: block !important;
            }
        }
        
        /* Tablet adjustments */
        @media (min-width: 992px) and (max-width: 1199.98px) {
            .admin-content {
                padding-right: 1rem;
            }
        }
        
        /* Badge styles */
        .badge-premium {
            background-color: #ffc107;
            color: #212529;
        }
        
        .badge-active {
            background-color: #28a745;
        }
        
        .badge-inactive {
            background-color: #6c757d;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <nav class="admin-sidebar" id="adminSidebar">
        <div class="sidebar-header">
            <h4><i class="bi bi-shield-lock-fill me-2"></i>KnowEdge</h4>
            <small>Administration Panel</small>
        </div>
        
        <ul class="nav flex-column mt-3">
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>" 
                   href="<?php echo $basePath ?? ''; ?>index.php">
                    <i class="bi bi-speedometer2"></i>Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'tests.php' ? 'active' : ''; ?>" 
                   href="<?php echo $basePath ?? ''; ?>tests.php">
                    <i class="bi bi-list-check"></i>Manage Tests
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>" 
                   href="<?php echo $basePath ?? ''; ?>users.php">
                    <i class="bi bi-people"></i>Manage Users
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'categories.php' ? 'active' : ''; ?>" 
                   href="<?php echo $basePath ?? ''; ?>categories.php">
                    <i class="bi bi-tags"></i>Categories
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'questions.php' ? 'active' : ''; ?>" 
                   href="<?php echo $basePath ?? ''; ?>questions.php">
                    <i class="bi bi-question-circle"></i>Questions
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>" 
                   href="<?php echo $basePath ?? ''; ?>reports.php">
                    <i class="bi bi-bar-chart"></i>Reports
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'bulk-add.php' ? 'active' : ''; ?>" 
                   href="<?php echo $basePath ?? ''; ?>bulk-add.php">
                    <i class="bi bi-cloud-upload"></i>Bulk Add
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'contact-queries.php' ? 'active' : ''; ?>" 
                   href="<?php echo $basePath ?? ''; ?>contact-queries.php">
                    <i class="bi bi-envelope"></i>Contact Queries
                </a>
            </li>
            <li class="nav-item mt-4">
                <a class="nav-link" href="<?php echo $basePath ?? '../'; ?>index.php" target="_blank">
                    <i class="bi bi-box-arrow-up-right"></i>View Site
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-danger" href="<?php echo $basePath ?? ''; ?>logout.php">
                    <i class="bi bi-box-arrow-right"></i>Logout
                </a>
            </li>
        </ul>
        
        <!-- Sidebar Stats -->
        <div class="sidebar-stats">
            <div class="stat-item">
                <span>Total Users</span>
                <span><?php echo number_format($adminStats['total_users']); ?></span>
            </div>
            <div class="stat-item">
                <span>Total Tests</span>
                <span><?php echo number_format($adminStats['total_tests']); ?></span>
            </div>
            <div class="stat-item">
                <span>Total Attempts</span>
                <span><?php echo number_format($adminStats['total_attempts']); ?></span>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="admin-content">
        <!-- Top Navbar -->
        <div class="admin-navbar d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-link d-lg-none p-0 sidebar-toggle" onclick="toggleSidebar()">
                    <i class="bi bi-list fs-4"></i>
                </button>
                <h1 class="page-title"><?php echo htmlspecialchars($pageTitle ?? 'Dashboard'); ?></h1>
            </div>
            <div class="admin-info">
                <span class="text-muted d-none d-md-inline">Welcome, <?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?></span>
                <div class="admin-avatar">
                    <i class="bi bi-person-fill"></i>
                </div>
            </div>
        </div>
        
        <!-- Page Content -->
        <div class="container-fluid py-4">