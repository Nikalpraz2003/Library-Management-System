<?php
// filepath: c:\xampp2\htdocs\Librarymanagement\src\register.php
// Enable error reporting during development
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start the session
session_start();

// If already logged in, redirect to appropriate dashboard
if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'superadmin') {
        header('Location: dashboard.php');
    } else {
        header('Location: ../frontend/front.php');
    }
    exit;
}

// Database connection setup
$host = 'localhost';
$dbname = 'librarymanagement';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check if members table exists
    $tablesQuery = $pdo->query("SHOW TABLES LIKE 'members'");
    $tableExists = $tablesQuery->rowCount() > 0;
    
    if (!$tableExists) {
        // Create members table if it doesn't exist
        $pdo->exec("CREATE TABLE members (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(100) NOT NULL UNIQUE,
            phone VARCHAR(20),
            address TEXT,
            password VARCHAR(255) NOT NULL,
            member_id VARCHAR(20) UNIQUE,
            role ENUM('member', 'admin', 'superadmin') DEFAULT 'member',
            status ENUM('active', 'inactive') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        
        // Insert default admin
        $adminPassword = password_hash('admin123', PASSWORD_DEFAULT);
        $pdo->exec("INSERT INTO members (name, email, password, role, member_id) 
                    VALUES ('Admin User', 'admin@library.com', '$adminPassword', 'admin', 'LIB-ADMIN-0001')");
    }
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Initialize variables
$name = $email = $phone = $address = '';
$user_type = 'member'; // Default to member
$error = '';
$success = '';

// Process registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get and sanitize form data
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $user_type = trim($_POST['user_type'] ?? 'member');
    
    // Validate form data
    if (empty($name) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = "All required fields must be filled out";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match";
    } else {
        try {
            // Check if email already exists
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM members WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetchColumn() > 0) {
                $error = "Email already exists. Please use a different email or try to login.";
            } else {
                // Generate member ID
                $year = date('Y');
                $randomDigits = mt_rand(1000, 9999);
                $member_id = "LIB-" . $year . "-" . $randomDigits;
                
                // Hash the password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Insert new member
                $stmt = $pdo->prepare("INSERT INTO members (name, email, phone, address, password, status, member_id, created_at, role) 
                                      VALUES (?, ?, ?, ?, ?, 'active', ?, NOW(), ?)");
                $stmt->execute([$name, $email, $phone, $address, $hashed_password, $member_id, $user_type]);
                
                // Store registration info in session for confirmation page
                $_SESSION['registration_success'] = true;
                $_SESSION['registration_info'] = [
                    'name' => $name,
                    'email' => $email,
                    'phone' => $phone,
                    'address' => $address,
                    'member_id' => $member_id,
                    'role' => $user_type,
                    'created_at' => date('Y-m-d H:i:s')
                ];
                
                // Redirect to confirmation page
                header('Location: registration-confirmation.php');
                exit;
            }
        } catch (PDOException $e) {
            $error = "Registration failed: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Digital Library</title>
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
            background: linear-gradient(135deg, #f8fafc 0%, #e5e7eb 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .register-container {
            max-width: 600px;
            width: 100%;
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .register-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .register-header h1 {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .register-header p {
            opacity: 0.9;
        }

        .register-form {
            padding: 30px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            font-weight: 500;
            margin-bottom: 8px;
            color: #4b5563;
        }

        .form-control {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-row {
            display: flex;
            gap: 20px;
        }

        .form-row .form-group {
            flex: 1;
        }

        .form-text {
            font-size: 0.85rem;
            color: #6b7280;
            margin-top: 5px;
        }

        .btn {
            display: inline-block;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            text-align: center;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
            font-size: 16px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            width: 100%;
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.25);
        }

        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
        }

        .alert-danger {
            background-color: #fee2e2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }

        .alert-success {
            background-color: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }

        .register-footer {
            text-align: center;
            padding: 20px 30px;
            background: #f9fafb;
            border-top: 1px solid #f3f4f6;
        }

        .register-footer a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }

        .register-footer a:hover {
            text-decoration: underline;
        }

        .password-toggle {
            position: relative;
        }

        .password-toggle i {
            position: absolute;
            top: 50%;
            right: 15px;
            transform: translateY(-50%);
            cursor: pointer;
            color: #6b7280;
        }

        .required-field::after {
            content: "*";
            color: #ef4444;
            margin-left: 4px;
        }

        .role-options {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
        }

        .role-option {
            flex: 1;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            padding: 15px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }

        .role-option:hover {
            border-color: #cbd5e1;
            background-color: #f8fafc;
        }

        .role-option.selected {
            border-color: #667eea;
            background-color: rgba(102, 126, 234, 0.1);
        }

        .role-option i {
            font-size: 24px;
            color: #667eea;
            margin-bottom: 10px;
            display: block;
        }

        .role-option h3 {
            font-size: 16px;
            margin-bottom: 5px;
        }

        .role-option p {
            font-size: 14px;
            color: #6b7280;
        }

        @media (max-width: 768px) {
            .form-row, .role-options {
                flex-direction: column;
                gap: 0;
            }
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-header">
            <h1><i class="fas fa-user-plus"></i> Create an Account</h1>
            <p>Join our library community and discover amazing books</p>
        </div>
        
        <div class="register-form">
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
                    <div style="margin-top: 15px;">
                        <a href="login.php" class="btn btn-primary">
                            <i class="fas fa-sign-in-alt"></i> Proceed to Login
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <form action="register.php" method="post" id="registerForm">
                    <div class="form-group">
                        <label class="form-label required-field">Select Account Type</label>
                        <div class="role-options">
                            <div class="role-option <?= $user_type == 'member' ? 'selected' : '' ?>" 
                                 data-user-type="member" onclick="selectRole(this)">
                                <i class="fas fa-user"></i>
                                <h3>Member</h3>
                                <p>Standard library member with borrowing privileges</p>
                            </div>
                            <div class="role-option <?= $user_type == 'admin' ? 'selected' : '' ?>" 
                                 data-user-type="admin" onclick="selectRole(this)">
                                <i class="fas fa-user-shield"></i>
                                <h3>Admin</h3>
                                <p>Full access to all system features</p>
                            </div>
                        </div>
                        <input type="hidden" id="user_type" name="user_type" value="<?= $user_type ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="name" class="form-label required-field">Full Name</label>
                        <input type="text" id="name" name="name" class="form-control" value="<?= htmlspecialchars($name) ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email" class="form-label required-field">Email Address</label>
                        <input type="email" id="email" name="email" class="form-control" value="<?= htmlspecialchars($email) ?>" required>
                        <div class="form-text">We'll never share your email with anyone else.</div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="password" class="form-label required-field">Password</label>
                            <div class="password-toggle">
                                <input type="password" id="password" name="password" class="form-control" required>
                                <i class="fas fa-eye-slash toggle-password" data-target="password"></i>
                            </div>
                            <div class="form-text">Must be at least 6 characters long.</div>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password" class="form-label required-field">Confirm Password</label>
                            <div class="password-toggle">
                                <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                                <i class="fas fa-eye-slash toggle-password" data-target="confirm_password"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone" class="form-label">Phone Number</label>
                        <input type="tel" id="phone" name="phone" class="form-control" value="<?= htmlspecialchars($phone) ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="address" class="form-label">Address</label>
                        <textarea id="address" name="address" class="form-control" rows="3"><?= htmlspecialchars($address) ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-user-plus"></i> Register
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
        
        <div class="register-footer">
            Already have an account? <a href="login.php">Login here</a>
        </div>
    </div>

    <script>
        // Toggle password visibility
        document.addEventListener('DOMContentLoaded', function() {
            const toggleButtons = document.querySelectorAll('.toggle-password');
            
            toggleButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const targetId = this.getAttribute('data-target');
                    const targetInput = document.getElementById(targetId);
                    
                    if (targetInput.type === 'password') {
                        targetInput.type = 'text';
                        this.classList.remove('fa-eye-slash');
                        this.classList.add('fa-eye');
                    } else {
                        targetInput.type = 'password';
                        this.classList.remove('fa-eye');
                        this.classList.add('fa-eye-slash');
                    }
                });
            });
        });
        
        // Role selection functionality
        function selectRole(element) {
            // Remove selected class from all options
            document.querySelectorAll('.role-option').forEach(option => {
                option.classList.remove('selected');
            });
            
            // Add selected class to clicked option
            element.classList.add('selected');
            
            // Update hidden input value
            const userType = element.getAttribute('data-user-type');
            document.getElementById('user_type').value = userType;
        }
    </script>
</body>
</html>