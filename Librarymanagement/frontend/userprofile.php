<?php
// filepath: c:\xampp2\htdocs\Librarymanagement\frontend\userprofile.php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../src/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$isLoggedIn = isset($_SESSION['user_id']) && isset($_SESSION['role']);
$isAdmin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
$userName = $_SESSION['name'] ?? '';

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

// Initialize user data with default values to prevent offset errors
$user = [
    'name' => $userName,
    'email' => '',
    'phone' => '',
    'address' => '',
    'member_id' => '',
    'created_at' => date('Y-m-d H:i:s'),
    'status' => 'active'
];

try {
    $dsn = "mysql:host={$config['host']};dbname={$config['dbname']};charset={$config['charset']}";
    $pdo = new PDO($dsn, $config['username'], $config['password'], $config['options']);
    
    // Get user profile data
    $stmt = $pdo->prepare("SELECT * FROM members WHERE id = ?");
    $stmt->execute([$user_id]);
    $userData = $stmt->fetch();
    
    if ($userData) {
        $user = array_merge($user, $userData);
    }
    
    // Handle profile update
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        $errors = [];
        
        // Basic validation
        if (empty($name)) {
            $errors[] = "Name is required";
        }
        
        if (empty($email)) {
            $errors[] = "Email is required";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Email is invalid";
        }
        
        // Check if email is already taken by another user
        if ($email !== $user['email']) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM members WHERE email = ? AND id != ?");
            $stmt->execute([$email, $user_id]);
            if ($stmt->fetchColumn() > 0) {
                $errors[] = "Email is already taken";
            }
        }
        
        // Password validation
        if (!empty($newPassword)) {
            if (empty($currentPassword)) {
                $errors[] = "Current password is required to set a new password";
            } else {
                // Verify current password
                $stmt = $pdo->prepare("SELECT password FROM members WHERE id = ?");
                $stmt->execute([$user_id]);
                $currentHashedPassword = $stmt->fetchColumn();
                
                if (!password_verify($currentPassword, $currentHashedPassword)) {
                    $errors[] = "Current password is incorrect";
                }
                
                if (strlen($newPassword) < 6) {
                    $errors[] = "New password must be at least 6 characters";
                }
                
                if ($newPassword !== $confirmPassword) {
                    $errors[] = "New password and confirmation do not match";
                }
            }
        }
        
        // If no errors, update profile
        if (empty($errors)) {
            try {
                if (!empty($newPassword)) {
                    // Update with new password
                    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("
                        UPDATE members SET 
                        name = ?, 
                        email = ?, 
                        phone = ?, 
                        address = ?,
                        password = ? 
                        WHERE id = ?
                    ");
                    $stmt->execute([
                        $name, 
                        $email, 
                        $phone, 
                        $address,
                        $hashedPassword, 
                        $user_id
                    ]);
                } else {
                    // Update without changing password
                    $stmt = $pdo->prepare("
                        UPDATE members SET 
                        name = ?, 
                        email = ?, 
                        phone = ?, 
                        address = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([
                        $name, 
                        $email, 
                        $phone, 
                        $address,
                        $user_id
                    ]);
                }
                
                // Update session name
                $_SESSION['name'] = $name;
                
                // Refresh user data
                $stmt = $pdo->prepare("SELECT * FROM members WHERE id = ?");
                $stmt->execute([$user_id]);
                $userData = $stmt->fetch();
                if ($userData) {
                    $user = array_merge($user, $userData);
                }
                
                $successMessage = "Profile updated successfully!";
                
            } catch (PDOException $e) {
                $errors[] = "Error updating profile: " . $e->getMessage();
            }
        }
    }
    
    // Get borrowed books count
    $borrowedCount = 0;
    $currentBorrowedCount = 0;
    
    // Check if book_loans table exists before querying
    $stmt = $pdo->query("SHOW TABLES LIKE 'book_loans'");
    if ($stmt->rowCount() > 0) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM book_loans WHERE member_id = ?");
        $stmt->execute([$user_id]);
        $borrowedCount = $stmt->fetchColumn() ?: 0;
        
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM book_loans WHERE member_id = ? AND return_date IS NULL");
        $stmt->execute([$user_id]);
        $currentBorrowedCount = $stmt->fetchColumn() ?: 0;
    }
    
} catch (PDOException $e) {
    $errorMessage = "Database error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Profile - Digital Library</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            line-height: 1.6;
            color: #333;
            background: #f8fafc;
        }

        /* Header */
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 0;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.1);
        }

        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 1.8rem;
            font-weight: 800;
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: white;
        }

        .nav-menu {
            display: flex;
            list-style: none;
            gap: 1.5rem;
            align-items: center;
        }

        .nav-link {
            color: white;
            text-decoration: none;
            font-weight: 500;
            padding: 8px 16px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .nav-link:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
        }

        .nav-link.active {
            background: rgba(255, 255, 255, 0.3);
        }

        /* Main container */
        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .profile-heading {
            text-align: center;
            margin-bottom: 30px;
        }

        .profile-title {
            font-size: 2rem;
            color: #374151;
            margin-bottom: 5px;
        }

        .profile-subtitle {
            color: #6b7280;
        }

        /* Profile grid layout */
        .profile-grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 30px;
        }

        @media (max-width: 768px) {
            .profile-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Left sidebar */
        .profile-sidebar {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            overflow: hidden;
        }

        .profile-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            height: 80px;
            position: relative;
        }

        .profile-avatar {
            width: 100px;
            height: 100px;
            background-color: #764ba2;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
            position: absolute;
            left: 50%;
            transform: translateX(-50%) translateY(50%);
            border: 4px solid white;
        }

        .profile-info {
            margin-top: 60px;
            padding: 20px;
            text-align: center;
        }

        .profile-name {
            font-size: 1.5rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 5px;
        }

        .profile-email {
            color: #6b7280;
            margin-bottom: 20px;
        }

        .profile-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            border-top: 1px solid #f3f4f6;
            padding-top: 20px;
        }

        .stat-item {
            text-align: center;
            padding: 10px;
        }

        .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: #667eea;
        }

        .stat-label {
            color: #6b7280;
            font-size: 0.9rem;
        }

        .profile-links {
            margin-top: 20px;
        }

        .profile-link {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            text-decoration: none;
            color: #4b5563;
            transition: all 0.3s ease;
        }

        .profile-link:hover {
            background-color: #f9fafb;
            color: #667eea;
            transform: translateX(5px);
        }

        .profile-link i {
            margin-right: 10px;
            color: #6b7280;
        }

        .profile-link:hover i {
            color: #667eea;
        }

        /* Right content - Edit form */
        .profile-form {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            overflow: hidden;
        }

        .form-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
        }

        .form-title {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 600;
        }

        .form-body {
            padding: 30px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            color: #374151;
            font-weight: 500;
        }

        .form-control {
            width: 100%;
            padding: 12px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            font-family: inherit;
            font-size: 1rem;
            transition: border-color 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-text {
            margin-top: 5px;
            font-size: 0.875rem;
            color: #6b7280;
        }

        .form-divider {
            margin: 30px 0;
            border-top: 1px solid #f3f4f6;
            position: relative;
        }

        .form-divider-text {
            position: absolute;
            top: -12px;
            left: 50%;
            transform: translateX(-50%);
            background: white;
            padding: 0 10px;
            color: #6b7280;
            font-size: 0.875rem;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .btn i {
            margin-right: 8px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.25);
        }

        /* Alerts */
        .alert {
            padding: 12px 16px;
            margin-bottom: 20px;
            border-radius: 8px;
            display: flex;
            align-items: center;
        }

        .alert i {
            margin-right: 12px;
            font-size: 1.2rem;
        }

        .alert-success {
            background-color: #d1fae5;
            color: #065f46;
        }

        .alert-danger {
            background-color: #fee2e2;
            color: #b91c1c;
        }

        /* Footer */
        .footer {
            background: #1f2937;
            color: #e5e7eb;
            padding: 40px 0;
            margin-top: 60px;
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .nav-menu {
                position: fixed;
                top: 60px;
                left: 0;
                right: 0;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                flex-direction: column;
                gap: 0;
                max-height: 0;
                overflow: hidden;
                transition: max-height 0.3s ease;
                z-index: 100;
            }

            .nav-menu.active {
                max-height: 400px;
            }

            .nav-link {
                width: 100%;
                padding: 15px 20px;
                border-radius: 0;
                border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            }
        }

        .member-id {
            background: #e0e7ff;
            color: #4f46e5;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
            display: inline-block;
            margin-top: 5px;
        }
        
        .mobile-menu-button {
            display: none;
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
        }
        
        @media (max-width: 768px) {
            .mobile-menu-button {
                display: block;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="nav-container">
            <a href="front.php" class="logo">
                <i class="fas fa-book-reader"></i>
                Digital Library
            </a>
            <button class="mobile-menu-button" id="mobile-menu-button">
                <i class="fas fa-bars"></i>
            </button>
            <nav>
                <ul class="nav-menu" id="nav-menu">
                    <li><a href="front.php" class="nav-link">Home</a></li>
                    <li><a href="front.php#books" class="nav-link">Books</a></li>
                    <li><a href="front.php#categories" class="nav-link">Categories</a></li>
                    <li><a href="my-books.php" class="nav-link">My Books</a></li>
                    <li><a href="userprofile.php" class="nav-link active">Profile</a></li>
                    <?php if($isAdmin): ?>
                        <li><a href="../src/dashboard.php" class="nav-link">Admin</a></li>
                    <?php endif; ?>
                    <li><a href="../src/logout.php" class="nav-link">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <div class="container">
        <div class="profile-heading">
            <h1 class="profile-title">My Profile</h1>
            <p class="profile-subtitle">Manage your personal information and account settings</p>
        </div>

        <?php if(isset($errorMessage)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <?= htmlspecialchars($errorMessage) ?>
            </div>
        <?php endif; ?>

        <div class="profile-grid">
            <!-- Left Sidebar -->
            <div class="profile-sidebar">
                <div class="profile-header">
                    <div class="profile-avatar">
                        <?php 
                            $initial = strtoupper(substr($user['name'], 0, 1));
                            echo $initial;
                        ?>
                    </div>
                </div>
                <div class="profile-info">
                    <h2 class="profile-name"><?= htmlspecialchars($user['name']) ?></h2>
                    <p class="profile-email"><?= htmlspecialchars($user['email']) ?></p>
                    <?php if(!empty($user['member_id'])): ?>
                        <div class="member-id">Member ID: <?= htmlspecialchars($user['member_id']) ?></div>
                    <?php endif; ?>
                    
                    <div class="profile-stats">
                        <div class="stat-item">
                            <div class="stat-value"><?= $currentBorrowedCount ?></div>
                            <div class="stat-label">Currently Borrowed</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-value"><?= $borrowedCount ?></div>
                            <div class="stat-label">Total Borrows</div>
                        </div>
                    </div>

                    <div class="profile-links">
                        <a href="my-books.php" class="profile-link">
                            <i class="fas fa-book"></i> My Books
                        </a>
                        <a href="front.php" class="profile-link">
                            <i class="fas fa-search"></i> Browse Library
                        </a>
                        <a href="../src/logout.php" class="profile-link">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </div>
                </div>
            </div>

            <!-- Right Content - Edit Form -->
            <div class="profile-form">
                <div class="form-header">
                    <h2 class="form-title">Edit Profile</h2>
                </div>
                <div class="form-body">
                    <?php if(isset($successMessage)): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i>
                            <?= htmlspecialchars($successMessage) ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if(isset($errors) && !empty($errors)): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle"></i>
                            <ul style="margin: 0; padding-left: 20px;">
                                <?php foreach($errors as $error): ?>
                                    <li><?= htmlspecialchars($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="POST">
                        <!-- Personal Information Section -->
                        <div class="form-divider">
                            <span class="form-divider-text">Personal Information</span>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="name">Full Name</label>
                            <input type="text" class="form-control" id="name" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="email">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="phone">Phone Number</label>
                            <input type="text" class="form-control" id="phone" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                            <div class="form-text">Include country code if applicable</div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="address">Address</label>
                            <textarea class="form-control" id="address" name="address" rows="3"><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                        </div>

                        <!-- Password Change Section -->
                        <div class="form-divider">
                            <span class="form-divider-text">Change Password</span>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="current_password">Current Password</label>
                            <input type="password" class="form-control" id="current_password" name="current_password">
                            <div class="form-text">Leave blank if you don't want to change your password</div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="new_password">New Password</label>
                                <input type="password" class="form-control" id="new_password" name="new_password">
                                <div class="form-text">Minimum 6 characters</div>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="confirm_password">Confirm New Password</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password">
                            </div>
                        </div>

                        <button type="submit" name="update_profile" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Profile
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Mobile menu toggle
        document.addEventListener('DOMContentLoaded', function() {
            const mobileMenuButton = document.getElementById('mobile-menu-button');
            const navMenu = document.getElementById('nav-menu');
            
            if (mobileMenuButton && navMenu) {
                mobileMenuButton.addEventListener('click', function() {
                    navMenu.classList.toggle('active');
                    this.innerHTML = navMenu.classList.contains('active') 
                        ? '<i class="fas fa-times"></i>' 
                        : '<i class="fas fa-bars"></i>';
                });
            }
            
            // Form validation
            const form = document.querySelector('form');
            if (form) {
                form.addEventListener('submit', function(e) {
                    const newPassword = document.getElementById('new_password').value;
                    const confirmPassword = document.getElementById('confirm_password').value;
                    const currentPassword = document.getElementById('current_password').value;
                    
                    if (newPassword || confirmPassword) {
                        if (!currentPassword) {
                            e.preventDefault();
                            alert('Please enter your current password to change to a new password.');
                            return;
                        }
                        
                        if (newPassword !== confirmPassword) {
                            e.preventDefault();
                            alert('New password and confirmation do not match.');
                            return;
                        }
                        
                        if (newPassword.length < 6) {
                            e.preventDefault();
                            alert('New password must be at least 6 characters.');
                            return;
                        }
                    }
                });
            }
        });
    </script>
</body>
</html>