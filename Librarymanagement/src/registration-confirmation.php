<?php
session_start();

// Check if user has registration info in session
if (!isset($_SESSION['registration_success']) || !isset($_SESSION['registration_info'])) {
    header('Location: register.php');
    exit;
}

// Get registration information from session
$registration_info = $_SESSION['registration_info'];

// Clear the registration info from session after displaying it
// But keep it for this page view
$clearSession = true;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Successful - Digital Library</title>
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

        .confirmation-container {
            max-width: 600px;
            width: 100%;
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .confirmation-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .confirmation-header h1 {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .confirmation-header p {
            opacity: 0.9;
        }

        .confirmation-icon {
            font-size: 4rem;
            margin-bottom: 20px;
        }

        .confirmation-body {
            padding: 30px;
        }

        .confirmation-body h2 {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 20px;
            color: #4b5563;
        }

        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
        }

        .info-table th, .info-table td {
            padding: 12px 16px;
            border: 1px solid #e5e7eb;
        }

        .info-table th {
            background-color: #f9fafb;
            text-align: left;
            font-weight: 600;
            width: 35%;
            color: #4b5563;
        }

        .member-id {
            font-weight: 700;
            color: #667eea;
            background: rgba(102, 126, 234, 0.1);
            padding: 6px 12px;
            border-radius: 8px;
            display: inline-block;
        }

        .status-active {
            color: #10b981;
            font-weight: 600;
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

        .note {
            margin-top: 20px;
            background-color: #f9fafb;
            border-left: 4px solid #667eea;
            padding: 15px;
            border-radius: 4px;
        }

        .note p {
            color: #4b5563;
            font-size: 0.9rem;
        }

        .countdown {
            text-align: center;
            margin-top: 20px;
            color: #6b7280;
            font-size: 0.9rem;
        }

        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 25px;
        }

        .action-buttons .btn {
            flex: 1;
        }

        .btn-secondary {
            background: #f9fafb;
            color: #4b5563;
            border: 1px solid #e5e7eb;
        }

        .btn-secondary:hover {
            background: #f3f4f6;
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.05);
        }

        @media print {
            .no-print {
                display: none;
            }
            body {
                background: white;
            }
            .confirmation-container {
                box-shadow: none;
            }
        }
    </style>
</head>
<body>
    <div class="confirmation-container">
        <div class="confirmation-header">
            <div class="confirmation-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h1>Registration Successful!</h1>
            <p>Your account has been created successfully</p>
        </div>
        
        <div class="confirmation-body">
            <h2>Your Registration Information</h2>
            
            <table class="info-table">
                <tr>
                    <th>Member ID</th>
                    <td><span class="member-id"><?= htmlspecialchars($registration_info['member_id']) ?></span></td>
                </tr>
                <tr>
                    <th>Full Name</th>
                    <td><?= htmlspecialchars($registration_info['name']) ?></td>
                </tr>
                <tr>
                    <th>Email Address</th>
                    <td><?= htmlspecialchars($registration_info['email']) ?></td>
                </tr>
                <?php if (!empty($registration_info['phone'])): ?>
                <tr>
                    <th>Phone Number</th>
                    <td><?= htmlspecialchars($registration_info['phone']) ?></td>
                </tr>
                <?php endif; ?>
                <?php if (!empty($registration_info['address'])): ?>
                <tr>
                    <th>Address</th>
                    <td><?= htmlspecialchars($registration_info['address']) ?></td>
                </tr>
                <?php endif; ?>
                <tr>
                    <th>Registration Date</th>
                    <td><?= date('F j, Y g:i A', strtotime($registration_info['created_at'])) ?></td>
                </tr>
                <tr>
                    <th>Account Status</th>
                    <td><span class="status-active">Active</span></td>
                </tr>
            </table>
            
            <div class="note">
                <p><strong>Important:</strong> Please save your Member ID for future reference. You will need it when borrowing books from our library.</p>
            </div>
            
            <div class="action-buttons no-print">
                <a href="login.php" class="btn btn-primary">
                    <i class="fas fa-sign-in-alt"></i> Login Now
                </a>
                <button onclick="window.print()" class="btn btn-secondary">
                    <i class="fas fa-print"></i> Print
                </button>
            </div>
            
            <div class="countdown no-print">
                <p>You will be redirected to the login page in <span id="countdown">10</span> seconds...</p>
            </div>
        </div>
    </div>
    
    <script>
        // Countdown timer
        let seconds = 10;
        const countdownElement = document.getElementById('countdown');
        
        const interval = setInterval(function() {
            seconds--;
            countdownElement.textContent = seconds;
            
            if (seconds <= 0) {
                clearInterval(interval);
                window.location.href = 'login.php';
            }
        }, 1000);
        
        // Clear session data after the page has loaded
        window.addEventListener('load', function() {
            setTimeout(function() {
                fetch('clear-registration-session.php', {
                    method: 'POST'
                });
            }, 1000);
        });
    </script>
</body>
</html>