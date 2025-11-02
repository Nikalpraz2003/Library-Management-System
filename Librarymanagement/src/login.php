<?php
// filepath: c:\xampp2\htdocs\Librarymanagement\src\login.php
session_start();

// If already logged in, redirect to appropriate dashboard
if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'superadmin') {
        header('Location: dashboard.php');
    } else {
        header('Location: ../frontend/front.php'); // Updated path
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
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

$error = '';
$debug_info = ''; // Add debug information variable

// Process login form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        $error = "Please enter both email and password";
    } else {
        try {
            // Check for user in members table with direct role column
            $stmt = $pdo->prepare("
                SELECT * FROM members
                WHERE email = ? AND status = 'active'
            ");
            $stmt->execute([$email]);
            $member = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Debug info - store what's being retrieved from database
            if ($member) {
                $debug_info = "Found user: ID={$member['id']}, Name={$member['name']}, Role=" . 
                             (isset($member['role']) ? $member['role'] : 'No role found');
            }
            
            if ($member && password_verify($password, $member['password'])) {
                // Login successful
                $_SESSION['user_id'] = $member['id'];
                $_SESSION['name'] = $member['name'];
                $_SESSION['member_id'] = $member['member_id'] ?? null;
                
                // Check if role column exists and set it
                if (isset($member['role'])) {
                    $_SESSION['role'] = trim(strtolower($member['role'])); // Normalize the role value
                } else if (isset($member['user_type'])) {
                    // Fallback to user_type if role doesn't exist
                    $_SESSION['role'] = trim(strtolower($member['user_type']));
                } else {
                    // Default to member if no role information found
                    $_SESSION['role'] = 'member';
                }
                
                // Add debug info about what's being set in session
                $debug_info .= "<br>Session role set to: {$_SESSION['role']}";
                
                // Redirect based on role - with explicit string comparison
                if ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'superadmin') {
                    header('Location: dashboard.php');
                } else {
                    header('Location: ../frontend/front.php');
                }
                exit;
            } else {
                $error = "Invalid email or password, or your account is not active";
                
                // Add additional debug info if login failed
                if ($member) {
                    $debug_info = "Password verification failed for user {$member['name']}";
                } else {
                    $debug_info = "No active user found with email: $email";
                }
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// Create dashboard.php if it doesn't exist
$dashboard_file = __DIR__ . '/dashboard.php';
if (!file_exists($dashboard_file)) {
    $dashboard_content = <<<'EOD'
<?php
session_start();
// Check if user is logged in and is admin
if (!isset($_SESSION['role']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'superadmin')) {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Library Management</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Nunito', sans-serif;
            background-color: #f8f9fc;
        }
        .sidebar {
            background: linear-gradient(to bottom, #4e73df, #224abe);
            min-height: 100vh;
            color: white;
        }
        .sidebar-brand {
            padding: 1.5rem 1rem;
            text-align: center;
            font-size: 1.2rem;
            font-weight: 700;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar-menu {
            padding: 1rem;
        }
        .menu-item {
            padding: 0.8rem 1rem;
            border-radius: 5px;
            margin-bottom: 0.5rem;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            display: flex;
            align-items: center;
            transition: all 0.3s;
        }
        .menu-item:hover, .menu-item.active {
            background-color: rgba(255,255,255,0.1);
            color: white;
        }
        .menu-item i {
            margin-right: 0.8rem;
        }
        .content-header {
            padding: 1.5rem;
            background-color: white;
            border-bottom: 1px solid #e3e6f0;
        }
        .content-body {
            padding: 1.5rem;
        }
        .card {
            border: none;
            border-radius: 5px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            margin-bottom: 1.5rem;
        }
        .card-header {
            background-color: #f8f9fc;
            border-bottom: 1px solid #e3e6f0;
            padding: 1rem;
            font-weight: 700;
        }
        .card-body {
            padding: 1rem;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <div class="sidebar-brand">
                    <i class="fas fa-book-reader mr-2"></i> Library Management
                </div>
                <div class="sidebar-menu">
                    <a href="#" class="menu-item active">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                    <a href="#" class="menu-item">
                        <i class="fas fa-book"></i> Books
                    </a>
                    <a href="#" class="menu-item">
                        <i class="fas fa-users"></i> Members
                    </a>
                    <a href="#" class="menu-item">
                        <i class="fas fa-exchange-alt"></i> Loans
                    </a>
                    <a href="#" class="menu-item">
                        <i class="fas fa-cog"></i> Settings
                    </a>
                    <a href="logout.php" class="menu-item">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="content-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h1 class="h3 mb-0 text-gray-800">Dashboard</h1>
                        <div>
                            <span class="mr-2">Welcome, <?= htmlspecialchars($_SESSION['name']) ?></span>
                        </div>
                    </div>
                </div>

                <div class="content-body">
                    <div class="row">
                        <div class="col-xl-3 col-md-6">
                            <div class="card bg-primary text-white mb-4">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-3">
                                            <i class="fas fa-book fa-3x"></i>
                                        </div>
                                        <div class="col-9 text-end">
                                            <h1>0</h1>
                                            <div>Total Books</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-footer d-flex align-items-center justify-content-between">
                                    <a href="#" class="small text-white stretched-link">View Details</a>
                                    <div><i class="fas fa-angle-right"></i></div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6">
                            <div class="card bg-success text-white mb-4">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-3">
                                            <i class="fas fa-users fa-3x"></i>
                                        </div>
                                        <div class="col-9 text-end">
                                            <h1>0</h1>
                                            <div>Members</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-footer d-flex align-items-center justify-content-between">
                                    <a href="#" class="small text-white stretched-link">View Details</a>
                                    <div><i class="fas fa-angle-right"></i></div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6">
                            <div class="card bg-warning text-white mb-4">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-3">
                                            <i class="fas fa-exchange-alt fa-3x"></i>
                                        </div>
                                        <div class="col-9 text-end">
                                            <h1>0</h1>
                                            <div>Active Loans</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-footer d-flex align-items-center justify-content-between">
                                    <a href="#" class="small text-white stretched-link">View Details</a>
                                    <div><i class="fas fa-angle-right"></i></div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6">
                            <div class="card bg-danger text-white mb-4">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-3">
                                            <i class="fas fa-exclamation-triangle fa-3x"></i>
                                        </div>
                                        <div class="col-9 text-end">
                                            <h1>0</h1>
                                            <div>Overdue Books</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-footer d-flex align-items-center justify-content-between">
                                    <a href="#" class="small text-white stretched-link">View Details</a>
                                    <div><i class="fas fa-angle-right"></i></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <i class="fas fa-chart-area mr-1"></i>
                            Recent Activity
                        </div>
                        <div class="card-body">
                            <p>Welcome to the admin dashboard. This is a basic template that you can expand according to your requirements.</p>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
EOD;
    file_put_contents($dashboard_file, $dashboard_content);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library Management - Login</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fc;
            font-family: 'Nunito', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .login-container {
            max-width: 400px;
            width: 100%;
            padding: 20px;
        }
        
        .card {
            border: none;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
        }
        
        .card-header {
            background: linear-gradient(to right, #4e73df, #224abe);
            color: white;
            text-align: center;
            padding: 1.5rem;
            border-bottom: none;
        }
        
        .card-header i {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .card-body {
            padding: 2rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .input-group-text {
            background-color: #4e73df;
            color: white;
            border: none;
        }
        
        .btn-primary {
            background-color: #4e73df;
            border: none;
            width: 100%;
            padding: 0.75rem;
            font-size: 1rem;
        }
        
        .btn-primary:hover {
            background-color: #2e59d9;
        }
        
        .register-link {
            text-align: center;
            margin-top: 1rem;
        }
        
        .alert {
            margin-bottom: 1.5rem;
        }
        
        .debug-info {
            background-color: #f8f9fc;
            border: 1px solid #d1d3e2;
            border-radius: 5px;
            padding: 10px;
            margin-bottom: 1.5rem;
            font-size: 0.85rem;
            color: #3a3b45;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-book-reader"></i>
                <h4>Library Management System</h4>
                <p class="mb-0">Sign in to your account</p>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i> <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($debug_info) && isset($_GET['debug'])): ?>
                    <div class="debug-info">
                        <strong>Debug Info:</strong><br>
                        <?= $debug_info ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="login.php<?= isset($_GET['debug']) ? '?debug=1' : '' ?>">
                    <div class="form-group">
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fas fa-envelope"></i>
                            </span>
                            <input type="email" class="form-control" name="email" placeholder="Email Address" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fas fa-lock"></i>
                            </span>
                            <input type="password" class="form-control" name="password" placeholder="Password" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-sign-in-alt me-2"></i> Login
                        </button>
                    </div>
                </form>
                
                <div class="register-link">
                    Don't have an account? <a href="register.php">Register here</a>
                </div>
                
                <div class="text-center mt-3">
                    <a href="../frontend/front.php" class="btn btn-link">
                        <i class="fas fa-home me-1"></i> Back to Homepage
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>