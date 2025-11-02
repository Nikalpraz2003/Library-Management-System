<?php
// filepath: c:\xampp2\htdocs\Librarymanagement\src\settings.php
session_start();

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: ../frontend/front.php');
    exit();
}

// CSRF token setup (security)
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function validateCSRF() {
    return isset($_POST['csrf_token']) && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
}

// Database connection
$config = [
    'host' => 'localhost',
    'dbname' => 'librarymanagement',
    'username' => 'root',
    'password' => '',
    'charset' => 'utf8mb4',
    'options' => [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
];

$success_message = '';
$error_message = '';

try {
    $dsn = "mysql:host={$config['host']};dbname={$config['dbname']};charset={$config['charset']}";
    $pdo = new PDO($dsn, $config['username'], $config['password'], $config['options']);
    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
        setting_key VARCHAR(255) PRIMARY KEY,
        setting_value TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL UNIQUE,
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
} catch (PDOException $e) {
    $error_message = "Database connection failed: " . $e->getMessage();
}

// PHP-based backup function
function generatePHPBackup($pdo) {
    $backup = "-- Library Management System Database Backup\n";
    $backup .= "-- Generated on: " . date('Y-m-d H:i:s') . "\n\n";
    $backup .= "SET FOREIGN_KEY_CHECKS = 0;\n\n";
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        $create_table = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch();
        $backup .= "-- Table: {$table}\n";
        $backup .= "DROP TABLE IF EXISTS `{$table}`;\n";
        $backup .= $create_table['Create Table'] . ";\n\n";
        $rows = $pdo->query("SELECT * FROM `{$table}`")->fetchAll();
        if ($rows) {
            $backup .= "-- Data for table: {$table}\n";
            foreach ($rows as $row) {
                $values = array_map(function($v) use ($pdo) {
                    return $v === null ? 'NULL' : $pdo->quote($v);
                }, array_values($row));
                $backup .= "INSERT INTO `{$table}` VALUES (" . implode(', ', $values) . ");\n";
            }
            $backup .= "\n";
        }
    }
    $backup .= "SET FOREIGN_KEY_CHECKS = 1;\n";
    return $backup;
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && validateCSRF() && $pdo) {
    // Update General Settings
    if (isset($_POST['save_general_settings'])) {
        try {
            $library_name = trim($_POST['library_name']);
            $library_address = trim($_POST['library_address']);
            $library_phone = trim($_POST['library_phone']);
            $library_email = trim($_POST['library_email']);
            $max_books_per_member = max(1, intval($_POST['max_books_per_member']));
            $loan_duration_days = max(1, intval($_POST['loan_duration_days']));
            $fine_per_day = max(0, floatval($_POST['fine_per_day']));
            $auto_return_enabled = isset($_POST['auto_return_enabled']) ? '1' : '0';
            $email_notifications = isset($_POST['email_notifications']) ? '1' : '0';
            $library_timezone = $_POST['library_timezone'] ?? 'UTC';

            if (!empty($library_email) && !filter_var($library_email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Please enter a valid email address.");
            }

            $settings = [
                'library_name' => $library_name,
                'library_address' => $library_address,
                'library_phone' => $library_phone,
                'library_email' => $library_email,
                'max_books_per_member' => $max_books_per_member,
                'loan_duration_days' => $loan_duration_days,
                'fine_per_day' => $fine_per_day,
                'auto_return_enabled' => $auto_return_enabled,
                'email_notifications' => $email_notifications,
                'library_timezone' => $library_timezone
            ];
            foreach ($settings as $key => $value) {
                $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) 
                                       ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
                $stmt->execute([$key, $value]);
            }
            $success_message = "General settings updated successfully!";
        } catch (Exception $e) {
            $error_message = "Error updating settings: " . $e->getMessage();
        }
    }

    // Add Category
    if (isset($_POST['add_category'])) {
        try {
            $name = trim($_POST['category_name']);
            $desc = trim($_POST['category_description']);
            if (strlen($name) < 1 || strlen($name) > 255) {
                throw new Exception("Category name is required and must be under 255 characters.");
            }
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE LOWER(name) = LOWER(?)");
            $stmt->execute([$name]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception("Category already exists.");
            }
            $stmt = $pdo->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
            $stmt->execute([$name, $desc]);
            $success_message = "Category '{$name}' added successfully!";
        } catch (Exception $e) {
            $error_message = $e->getMessage();
        }
    }

    // Delete Category
    if (isset($_POST['delete_category'])) {
        try {
            $id = intval($_POST['category_id']);
            $stmt = $pdo->prepare("SELECT name FROM categories WHERE id=?");
            $stmt->execute([$id]);
            $category_name = $stmt->fetchColumn();
            if (!$category_name) {
                throw new Exception("Category not found.");
            }
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM books WHERE category = ?");
            $stmt->execute([$category_name]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception("Cannot delete: This category is used by books.");
            }
            $stmt = $pdo->prepare("DELETE FROM categories WHERE id=?");
            $stmt->execute([$id]);
            $success_message = "Category '{$category_name}' deleted successfully!";
        } catch (Exception $e) {
            $error_message = $e->getMessage();
        }
    }

    // Database Backup
    if (isset($_POST['backup_database'])) {
        try {
            $backup_dir = __DIR__ . '/backups';
            if (!is_dir($backup_dir)) {
                if (!mkdir($backup_dir, 0750, true)) {
                    throw new Exception("Failed to create backup directory.");
                }
            }
            $backup_file = $backup_dir . '/backup_' . date('Ymd_His') . '.sql';
            $mysqldump_path = 'mysqldump';
            if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                $possible_paths = [
                    'C:\\xampp\\mysql\\bin\\mysqldump.exe',
                    'C:\\Program Files\\MySQL\\MySQL Server 8.0\\bin\\mysqldump.exe',
                    'mysqldump.exe'
                ];
                foreach ($possible_paths as $path) {
                    if (file_exists($path)) {
                        $mysqldump_path = $path;
                        break;
                    }
                }
            }
            $password_arg = empty($config['password']) ? '' : '--password=' . escapeshellarg($config['password']);
            $cmd = sprintf(
                '"%s" --user=%s %s --host=%s %s > "%s" 2>&1',
                $mysqldump_path,
                escapeshellarg($config['username']),
                $password_arg,
                escapeshellarg($config['host']),
                escapeshellarg($config['dbname']),
                $backup_file
            );
            exec($cmd, $output, $return_var);
            if ($return_var === 0 && file_exists($backup_file) && filesize($backup_file) > 100) {
                $success_message = "Database backup created successfully!";
            } else {
                $backup_content = generatePHPBackup($pdo);
                if (file_put_contents($backup_file, $backup_content)) {
                    $success_message = "Database backup created successfully (using PHP method)!";
                } else {
                    throw new Exception("Backup failed. Check server permissions.");
                }
            }
        } catch (Exception $e) {
            $error_message = $e->getMessage();
            if (isset($backup_file) && file_exists($backup_file)) {
                unlink($backup_file);
            }
        }
    }

    // Clear System Cache
    if (isset($_POST['clear_cache'])) {
        try {
            $cache_cleared = 0;
            if (function_exists('opcache_reset')) {
                opcache_reset();
                $cache_cleared++;
            }
            $cache_dir = __DIR__ . '/cache';
            if (is_dir($cache_dir)) {
                $files = glob($cache_dir . '/*');
                foreach ($files as $file) {
                    if (is_file($file)) {
                        unlink($file);
                        $cache_cleared++;
                    }
                }
            }
            $success_message = "System cache cleared! ({$cache_cleared} items cleared)";
        } catch (Exception $e) {
            $error_message = "Error clearing cache: " . $e->getMessage();
        }
    }

    // Test Email Configuration
    if (isset($_POST['test_email'])) {
        try {
            $test_email = trim($_POST['test_email_address']);
            if (!filter_var($test_email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Please enter a valid email address.");
            }
            $subject = "Library Management System - Test Email";
            $message = "This is a test email from your Library Management System.\n\nSent at: " . date('Y-m-d H:i:s');
            $headers = "From: " . ($current_settings['library_email'] ?? 'noreply@library.com');
            if (mail($test_email, $subject, $message, $headers)) {
                $success_message = "Test email sent successfully to {$test_email}!";
            } else {
                throw new Exception("Failed to send test email. Check server mail configuration.");
            }
        } catch (Exception $e) {
            $error_message = $e->getMessage();
        }
    }
}

// Fetch settings
$current_settings = [];
if ($pdo) {
    try {
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
        foreach ($stmt as $row) {
            $current_settings[$row['setting_key']] = $row['setting_value'];
        }
    } catch (PDOException $e) {
        $error_message = "Error loading settings: " . $e->getMessage();
    }
}

// Fetch categories
$categories = [];
if ($pdo) {
    try {
        $categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error_message = "Error loading categories: " . $e->getMessage();
    }
}

// Fetch backup files
$backup_files = [];
$backup_dir = __DIR__ . '/backups';
if (is_dir($backup_dir)) {
    $files = array_diff(scandir($backup_dir), ['.', '..']);
    $backup_files = array_filter($files, function($f) use ($backup_dir) {
        return pathinfo($f, PATHINFO_EXTENSION) === 'sql' && is_file($backup_dir . '/' . $f);
    });
    rsort($backup_files);
}

// Get system info
$system_info = [
    'php_version' => PHP_VERSION,
    'mysql_version' => $pdo ? $pdo->query('SELECT VERSION()')->fetchColumn() : 'Unknown',
    'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
    'max_execution_time' => ini_get('max_execution_time'),
    'memory_limit' => ini_get('memory_limit'),
    'upload_max_filesize' => ini_get('upload_max_filesize')
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library Settings - Library Management System</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f5f5;
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            width: 100%;
            z-index: 1000;
            height: 80px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .header h1 {
            margin: 0;
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.9rem;
        }

        .sidebar {
            position: fixed;
            left: 0;
            top: 80px;
            width: 250px;
            height: calc(100vh - 80px);
            background: white;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            overflow-y: auto;
        }

        .sidebar ul {
            list-style: none;
        }

        .sidebar li {
            border-bottom: 1px solid #eee;
        }

        .sidebar a {
            display: block;
            padding: 15px 20px;
            text-decoration: none;
            color: #333;
            transition: background 0.3s;
        }

        .sidebar a:hover, .sidebar a.active {
            background: #f8f9fa;
            color: #667eea;
        }

        .sidebar i {
            margin-right: 10px;
            width: 20px;
        }

        .main-content {
            margin-left: 250px;
            margin-top: 80px;
            padding: 2rem;
        }

        .settings-content {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .page-title {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            text-align: center;
        }

        .page-title h2 {
            font-size: 2.5rem;
            font-weight: 700;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
        }

        .tabs {
            display: flex;
            background: #f8f9fa;
            border-bottom: 1px solid #dee2e6;
        }

        .tab-btn {
            flex: 1;
            padding: 1rem 1.5rem;
            border: none;
            background: transparent;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            color: #6c757d;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .tab-btn.active {
            background: white;
            color: #667eea;
            border-bottom: 3px solid #667eea;
        }

        .tab-btn:hover:not(.active) {
            background: #e9ecef;
            color: #495057;
        }

        .tab-content {
            display: none;
            padding: 2rem;
        }

        .tab-content.active {
            display: block;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px);}
            to { opacity: 1; transform: translateY(0);}
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #333;
            font-size: 0.95rem;
        }

        .form-control {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-check {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 1rem;
        }

        .form-check input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: #667eea;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 0.75rem 1.5rem;
            font-size: 1rem;
            font-weight: 600;
            color: white;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            text-decoration: none;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }

        .btn-success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }

        .btn-success:hover {
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
        }

        .btn-danger {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
        }

        .btn-danger:hover {
            box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3);
        }

        .btn-warning {
            background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%);
            color: #212529;
        }

        .btn-warning:hover {
            box-shadow: 0 4px 15px rgba(255, 193, 7, 0.3);
        }

        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
        }

        .alert-success {
            background: #d4fbd4;
            color: #0f5132;
            border: 1px solid #badbcc;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c2c7;
        }

        .category-list {
            max-height: 400px;
            overflow-y: auto;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            background: #f8f9fa;
        }

        .category-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            border-bottom: 1px solid #dee2e6;
            transition: background 0.3s;
        }

        .category-item:hover {
            background: white;
        }

        .category-item:last-child {
            border-bottom: none;
        }

        .category-info h4 {
            margin: 0 0 5px 0;
            font-size: 1.1rem;
            color: #333;
        }

        .category-info small {
            color: #6c757d;
        }

        .backup-list {
            max-height: 300px;
            overflow-y: auto;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            background: #f8f9fa;
            margin-top: 1rem;
        }

        .backup-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            border-bottom: 1px solid #dee2e6;
        }

        .backup-item:last-child {
            border-bottom: none;
        }

        .system-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
            margin-top: 1.5rem;
        }

        .info-card {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 8px;
            border: 1px solid #dee2e6;
        }

        .info-card h4 {
            margin: 0 0 10px 0;
            color: #333;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .info-card p {
            margin: 0;
            color: #667eea;
            font-weight: 700;
            font-size: 1.1rem;
        }

        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #6c757d;
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        h3 {
            color: #333;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #e9ecef;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        @media (max-width: 768px) {
            .header {
                padding: 0.8rem 1rem;
                height: 70px;
                flex-direction: column;
                justify-content: center;
                align-items: center;
                text-align: center;
            }

            .header h1 {
                font-size: 1.2rem;
                margin-bottom: 5px;
            }

            .user-info {
                font-size: 0.8rem;
            }

            .sidebar {
                top: 70px;
                height: calc(100vh - 70px);
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }
            
            .sidebar.open {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
                margin-top: 70px;
            }
            
            .tabs {
                flex-direction: column;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .system-info {
                grid-template-columns: 1fr;
            }
            
            .category-item, .backup-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <h1><i class="fas fa-book"></i> Library Management System</h1>
        <div class="user-info">
            <i class="fas fa-user-circle"></i> Welcome, Admin
            <a href="?logout=1" class="btn btn-danger" style="margin-left: 10px; padding: 0.5rem 1rem;" onclick="return confirm('Are you sure you want to logout?')">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="sidebar">
        <ul>
            <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="books.php"><i class="fas fa-book"></i> Manage Books</a></li>
            <li><a href="members.php"><i class="fas fa-users"></i> Manage Members</a></li>
            <li><a href="issue-book.php"><i class="fas fa-hand-holding"></i> Issue Book</a></li>
            <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
            <li><a href="categories.php"><i class="fas fa-tags"></i> Categories</a></li>
            <li><a href="settings.php" class="active"><i class="fas fa-cog"></i> Settings</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="settings-content">
            <div class="page-title">
                <h2><i class="fas fa-cogs"></i> Library Settings</h2>
            </div>

            <?php if (!empty($success_message)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?= htmlspecialchars($success_message) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($error_message)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?= htmlspecialchars($error_message) ?>
                </div>
            <?php endif; ?>

            <div class="tabs">
                <button class="tab-btn active" onclick="showTab('tab-general', this)">
                    <i class="fas fa-sliders-h"></i> General
                </button>
                <button class="tab-btn" onclick="showTab('tab-categories', this)">
                    <i class="fas fa-tags"></i> Categories
                </button>
                <button class="tab-btn" onclick="showTab('tab-backup', this)">
                    <i class="fas fa-database"></i> Backup
                </button>
                <button class="tab-btn" onclick="showTab('tab-system', this)">
                    <i class="fas fa-server"></i> System
                </button>
            </div>

            <!-- General Settings Tab -->
            <div class="tab-content active" id="tab-general">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                    
                    <h3><i class="fas fa-building"></i> Library Information</h3>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="library_name"><i class="fas fa-university"></i> Library Name *</label>
                            <input type="text" id="library_name" class="form-control" name="library_name" 
                                   value="<?= htmlspecialchars($current_settings['library_name'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="library_email"><i class="fas fa-envelope"></i> Email Address</label>
                            <input type="email" id="library_email" class="form-control" name="library_email" 
                                   value="<?= htmlspecialchars($current_settings['library_email'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="library_phone"><i class="fas fa-phone"></i> Phone Number</label>
                            <input type="tel" id="library_phone" class="form-control" name="library_phone" 
                                   value="<?= htmlspecialchars($current_settings['library_phone'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label for="library_timezone"><i class="fas fa-clock"></i> Timezone</label>
                            <select id="library_timezone" class="form-control" name="library_timezone">
                                <?php
                                $timezones = timezone_identifiers_list();
                                $current_tz = $current_settings['library_timezone'] ?? 'UTC';
                                foreach ($timezones as $tz) {
                                    $selected = ($tz === $current_tz) ? 'selected' : '';
                                    echo "<option value=\"{$tz}\" {$selected}>{$tz}</option>";
                                }
                                ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="library_address"><i class="fas fa-map-marker-alt"></i> Address</label>
                        <textarea id="library_address" class="form-control" name="library_address" rows="3"><?= htmlspecialchars($current_settings['library_address'] ?? '') ?></textarea>
                    </div>

                    <h3><i class="fas fa-book"></i> Loan Settings</h3>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="max_books_per_member"><i class="fas fa-books"></i> Max Books per Member</label>
                            <input type="number" id="max_books_per_member" class="form-control" name="max_books_per_member" 
                                   min="1" max="50" value="<?= htmlspecialchars($current_settings['max_books_per_member'] ?? '5') ?>">
                        </div>
                        <div class="form-group">
                            <label for="loan_duration_days"><i class="fas fa-calendar-alt"></i> Loan Duration (Days)</label>
                            <input type="number" id="loan_duration_days" class="form-control" name="loan_duration_days" 
                                   min="1" max="365" value="<?= htmlspecialchars($current_settings['loan_duration_days'] ?? '14') ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="fine_per_day"><i class="fas fa-dollar-sign"></i> Fine per Day (Late Return)</label>
                        <input type="number" id="fine_per_day" class="form-control" name="fine_per_day" 
                               step="0.01" min="0" max="100" value="<?= htmlspecialchars($current_settings['fine_per_day'] ?? '2.00') ?>">
                    </div>

                    <h3><i class="fas fa-cog"></i> System Options</h3>
                    <div class="form-check">
                        <input type="checkbox" id="auto_return_enabled" name="auto_return_enabled" 
                               <?= !empty($current_settings['auto_return_enabled']) ? 'checked' : '' ?>>
                        <label for="auto_return_enabled">Enable automatic return processing</label>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" id="email_notifications" name="email_notifications" 
                               <?= !empty($current_settings['email_notifications']) ? 'checked' : '' ?>>
                        <label for="email_notifications">Send email notifications</label>
                    </div>

                    <button class="btn btn-success" type="submit" name="save_general_settings">
                        <i class="fas fa-save"></i> Save Settings
                    </button>
                </form>
            </div>

            <!-- Categories Tab -->
            <div class="tab-content" id="tab-categories">
                <h3><i class="fas fa-plus"></i> Add New Category</h3>
                <form method="POST" style="margin-bottom: 30px;">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="category_name">Category Name *</label>
                            <input type="text" id="category_name" class="form-control" name="category_name" 
                                   placeholder="Enter category name" required maxlength="255">
                        </div>
                        <div class="form-group">
                            <label for="category_description">Description</label>
                            <input type="text" id="category_description" class="form-control" name="category_description" 
                                   placeholder="Optional description">
                        </div>
                    </div>
                    <button class="btn btn-success" type="submit" name="add_category">
                        <i class="fas fa-plus"></i> Add Category
                    </button>
                </form>

                <h3><i class="fas fa-list"></i> Existing Categories</h3>
                <?php if (empty($categories)): ?>
                    <div class="empty-state">
                        <i class="fas fa-tags"></i>
                        <p>No categories found. Add your first category above.</p>
                    </div>
                <?php else: ?>
                    <div class="category-list">
                        <?php foreach ($categories as $category): ?>
                            <div class="category-item">
                                <div class="category-info">
                                    <h4><?= htmlspecialchars($category['name']) ?></h4>
                                    <?php if (!empty($category['description'])): ?>
                                        <small><?= htmlspecialchars($category['description']) ?></small>
                                    <?php endif; ?>
                                </div>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this category? This action cannot be undone.')">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                    <input type="hidden" name="category_id" value="<?= $category['id'] ?>">
                                    <button type="submit" name="delete_category" class="btn btn-danger" style="padding: 0.5rem;">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Backup Tab -->
            <div class="tab-content" id="tab-backup">
                <h3><i class="fas fa-database"></i> Database Backup</h3>
                <form method="POST" style="margin-bottom: 20px;">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                    <p style="margin-bottom: 1rem; color: #6c757d;">Create a backup of your library database for security and data protection.</p>
                    <button class="btn btn-warning" type="submit" name="backup_database">
                        <i class="fas fa-download"></i> Create Backup
                    </button>
                </form>

                <h3><i class="fas fa-list"></i> Backup Files</h3>
                <?php if (empty($backup_files)): ?>
                    <div class="empty-state">
                        <i class="fas fa-file-archive"></i>
                        <p>No backup files found. Create your first backup above.</p>
                    </div>
                <?php else: ?>
                    <div class="backup-list">
                        <?php foreach ($backup_files as $file): ?>
                            <div class="backup-item">
                                <div>
                                    <strong><?= htmlspecialchars($file) ?></strong><br>
                                    <small>Size: <?= number_format(filesize($backup_dir . '/' . $file) / 1024, 2) ?> KB</small>
                                </div>
                                <a href="backups/<?= urlencode($file) ?>" class="btn" download style="padding: 0.5rem;">
                                    <i class="fas fa-download"></i> Download
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <h3><i class="fas fa-broom"></i> System Maintenance</h3>
                <form method="POST" style="margin-bottom: 20px;">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                    <p style="margin-bottom: 1rem; color: #6c757d;">Clear system cache to improve performance and free up space.</p>
                    <button class="btn btn-warning" type="submit" name="clear_cache">
                        <i class="fas fa-broom"></i> Clear Cache
                    </button>
                </form>

                <h3><i class="fas fa-envelope"></i> Test Email</h3>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                    <div class="form-group">
                        <label for="test_email_address">Test Email Address</label>
                        <input type="email" id="test_email_address" class="form-control" name="test_email_address" 
                               placeholder="Enter email to test" required>
                    </div>
                    <button class="btn" type="submit" name="test_email">
                        <i class="fas fa-paper-plane"></i> Send Test Email
                    </button>
                </form>
            </div>

            <!-- System Tab -->
            <div class="tab-content" id="tab-system">
                <h3><i class="fas fa-server"></i> System Information</h3>
                <div class="system-info">
                    <div class="info-card">
                        <h4>PHP Version</h4>
                        <p><?= htmlspecialchars($system_info['php_version']) ?></p>
                    </div>
                    <div class="info-card">
                        <h4>MySQL Version</h4>
                        <p><?= htmlspecialchars($system_info['mysql_version']) ?></p>
                    </div>
                    <div class="info-card">
                        <h4>Server Software</h4>
                        <p><?= htmlspecialchars($system_info['server_software']) ?></p>
                    </div>
                    <div class="info-card">
                        <h4>Max Execution Time</h4>
                        <p><?= htmlspecialchars($system_info['max_execution_time']) ?>s</p>
                    </div>
                    <div class="info-card">
                        <h4>Memory Limit</h4>
                        <p><?= htmlspecialchars($system_info['memory_limit']) ?></p>
                    </div>
                    <div class="info-card">
                        <h4>Upload Max Size</h4>
                        <p><?= htmlspecialchars($system_info['upload_max_filesize']) ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function showTab(tabId, element) {
            // Hide all tab contents
            const tabContents = document.querySelectorAll('.tab-content');
            tabContents.forEach(content => content.classList.remove('active'));
            
            // Remove active class from all tab buttons
            const tabBtns = document.querySelectorAll('.tab-btn');
            tabBtns.forEach(btn => btn.classList.remove('active'));
            
            // Show selected tab content and mark button as active
            document.getElementById(tabId).classList.add('active');
            element.classList.add('active');
        }

        // Mobile responsive
        if (window.innerWidth <= 768) {
            const mobileMenuBtn = document.createElement('button');
            mobileMenuBtn.innerHTML = '<i class="fas fa-bars"></i>';
            mobileMenuBtn.style.cssText = `
                position: fixed;
                top: 20px;
                left: 20px;
                z-index: 1001;
                background: #667eea;
                color: white;
                border: none;
                padding: 10px;
                border-radius: 5px;
                cursor: pointer;
            `;
            mobileMenuBtn.onclick = () => document.querySelector('.sidebar').classList.toggle('open');
            document.body.appendChild(mobileMenuBtn);
        }

        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.transition = 'opacity 0.5s ease';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
    </script>
</body>
</html>