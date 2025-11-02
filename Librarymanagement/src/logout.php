<?php
// Start the session if it hasn't been started already
session_start();

// Store the user name temporarily for the goodbye message
$userName = isset($_SESSION['name']) ? $_SESSION['name'] : 'User';

// Unset all session variables
$_SESSION = array();

// If a session cookie is used, destroy that too
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Finally, destroy the session
session_destroy();

// Redirect with a brief message
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logged Out - Digital Library</title>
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
        }

        .logout-container {
            max-width: 500px;
            width: 90%;
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            text-align: center;
        }

        .logout-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px 20px;
        }

        .logout-icon {
            font-size: 3rem;
            margin-bottom: 15px;
        }

        .logout-header h1 {
            font-size: 1.8rem;
            font-weight: 700;
        }

        .logout-body {
            padding: 30px 20px;
        }

        .logout-message {
            font-size: 1.1rem;
            margin-bottom: 30px;
            color: #4b5563;
        }

        .logout-buttons {
            display: flex;
            justify-content: center;
            gap: 15px;
        }

        .btn {
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.25);
        }

        .btn-secondary {
            background: #f3f4f6;
            color: #4b5563;
        }

        .btn-secondary:hover {
            background: #e5e7eb;
            transform: translateY(-3px);
        }

        @media (max-width: 480px) {
            .logout-buttons {
                flex-direction: column;
                gap: 10px;
            }
        }
    </style>
    <meta http-equiv="refresh" content="3;url=login.php">
</head>
<body>
    <div class="logout-container">
        <div class="logout-header">
            <div class="logout-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h1>Successfully Logged Out</h1>
        </div>
        <div class="logout-body">
            <p class="logout-message">
                Goodbye, <?= htmlspecialchars($userName) ?>! You have been successfully logged out of your account.
            </p>
            <div class="logout-buttons">
                <a href="login.php" class="btn btn-primary">
                    <i class="fas fa-sign-in-alt"></i> Log In Again
                </a>
                <a href="../frontend/front.php" class="btn btn-secondary">
                    <i class="fas fa-home"></i> Back to Home
                </a>
            </div>
        </div>
    </div>
</body>
</html>