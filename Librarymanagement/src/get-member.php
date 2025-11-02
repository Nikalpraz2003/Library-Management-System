<?php
// filepath: c:\xampp2\htdocs\Librarymanagement\src\get-member.php
session_start();

// Check if this is an AJAX request for member data
if (isset($_GET['ajax']) && $_GET['ajax'] === 'true') {
    header('Content-Type: application/json');
    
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

    try {
        if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
            throw new Exception('Invalid member ID');
        }

        $dsn = "mysql:host={$config['host']};dbname={$config['dbname']};charset={$config['charset']}";
        $pdo = new PDO($dsn, $config['username'], $config['password'], $config['options']);
        
        $stmt = $pdo->prepare("SELECT * FROM members WHERE id = ?");
        $stmt->execute([$_GET['id']]);
        $member = $stmt->fetch();
        
        if ($member) {
            echo json_encode([
                'success' => true,
                'data' => $member
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Member not found'
            ]);
        }
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
    exit;
}

// If not AJAX, show the member details page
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

$member = null;
$error = '';

try {
    $dsn = "mysql:host={$config['host']};dbname={$config['dbname']};charset={$config['charset']}";
    $pdo = new PDO($dsn, $config['username'], $config['password'], $config['options']);
    
    if (isset($_GET['id']) && is_numeric($_GET['id'])) {
        $stmt = $pdo->prepare("SELECT * FROM members WHERE id = ?");
        $stmt->execute([$_GET['id']]);
        $member = $stmt->fetch();
        
        if (!$member) {
            $error = 'Member not found';
        }
    } else {
        $error = 'Invalid member ID';
    }
} catch (Exception $e) {
    $error = $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Details - Library Management System</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #333;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .main-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 24px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 32px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
        }
        
        .header h1 {
            font-size: 2rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .header-actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 14px;
        }
        
        .btn-secondary {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 2px solid rgba(255, 255, 255, 0.3);
        }
        
        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(16, 185, 129, 0.25);
        }
        
        .btn-warning {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: white;
        }
        
        .btn-warning:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(245, 158, 11, 0.25);
        }
        
        .content {
            padding: 32px;
        }
        
        .member-details {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 32px;
            margin-bottom: 32px;
        }
        
        .member-avatar {
            text-align: center;
            padding: 24px;
        }
        
        .avatar-circle {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            margin: 0 auto 16px;
            box-shadow: 0 8px 32px rgba(102, 126, 234, 0.3);
        }
        
        .member-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
            text-transform: uppercase;
            margin-top: 12px;
        }
        
        .status-active {
            background: #d1fae5;
            color: #065f46;
        }
        
        .status-inactive {
            background: #f3f4f6;
            color: #6b7280;
        }
        
        .status-suspended {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .member-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 24px;
        }
        
        .info-card {
            background: #f8fafc;
            padding: 20px;
            border-radius: 12px;
            border-left: 4px solid #667eea;
        }
        
        .info-label {
            font-size: 12px;
            font-weight: 600;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }
        
        .info-value {
            font-size: 16px;
            font-weight: 600;
            color: #374151;
        }
        
        .alert {
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
            animation: slideIn 0.3s ease;
        }
        
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .alert-error {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            color: #991b1b;
            border: 1px solid #ef4444;
        }
        
        .stats-section {
            background: #f8fafc;
            padding: 24px;
            border-radius: 16px;
            margin-bottom: 32px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 20px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            border-left: 4px solid;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }
        
        .stat-card.books { border-left-color: #667eea; }
        .stat-card.active { border-left-color: #10b981; }
        .stat-card.overdue { border-left-color: #ef4444; }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 4px;
        }
        
        .stat-label {
            color: #6b7280;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                text-align: center;
            }
            
            .member-details {
                grid-template-columns: 1fr;
            }
            
            .member-info {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="main-card">
            <div class="header">
                <h1><i class="fas fa-user"></i> Member Details</h1>
                <div class="header-actions">
                    <a href="members.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Members
                    </a>
                    <?php if ($member): ?>
                        <button class="btn btn-primary" onclick="editMember(<?= $member['id'] ?>)">
                            <i class="fas fa-edit"></i> Edit Member
                        </button>
                        <button class="btn btn-warning" onclick="toggleStatus(<?= $member['id'] ?>, '<?= $member['status'] ?>')">
                            <i class="fas <?= $member['status'] === 'active' ? 'fa-pause' : 'fa-play' ?>"></i>
                            <?= $member['status'] === 'active' ? 'Suspend' : 'Activate' ?>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="content">
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-triangle"></i>
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php elseif ($member): ?>
                    <!-- Member Statistics -->
                    <div class="stats-section">
                        <h3 style="margin-bottom: 16px; color: #374151;">
                            <i class="fas fa-chart-bar"></i> Member Statistics
                        </h3>
                        <div class="stats-grid">
                            <div class="stat-card books">
                                <div class="stat-number" style="color: #667eea;">0</div>
                                <div class="stat-label">Total Books</div>
                            </div>
                            <div class="stat-card active">
                                <div class="stat-number" style="color: #10b981;">0</div>
                                <div class="stat-label">Active Loans</div>
                            </div>
                            <div class="stat-card overdue">
                                <div class="stat-number" style="color: #ef4444;">0</div>
                                <div class="stat-label">Overdue</div>
                            </div>
                        </div>
                    </div>

                    <div class="member-details">
                        <div class="member-avatar">
                            <div class="avatar-circle">
                                <?= strtoupper(substr($member['name'], 0, 2)) ?>
                            </div>
                            <h2><?= htmlspecialchars($member['name']) ?></h2>
                            <p style="color: #6b7280; margin: 8px 0;">ID: <?= htmlspecialchars($member['member_id']) ?></p>
                            <div class="member-status status-<?= $member['status'] ?>">
                                <i class="fas <?= $member['status'] === 'active' ? 'fa-check' : ($member['status'] === 'suspended' ? 'fa-ban' : 'fa-pause') ?>"></i>
                                <?= ucfirst($member['status']) ?>
                            </div>
                        </div>
                        
                        <div class="member-info">
                            <div class="info-card">
                                <div class="info-label">Email Address</div>
                                <div class="info-value"><?= htmlspecialchars($member['email']) ?></div>
                            </div>
                            
                            <?php if (!empty($member['phone'])): ?>
                            <div class="info-card">
                                <div class="info-label">Phone Number</div>
                                <div class="info-value"><?= htmlspecialchars($member['phone']) ?></div>
                            </div>
                            <?php endif; ?>
                            
                            <div class="info-card">
                                <div class="info-label">Membership Type</div>
                                <div class="info-value" style="text-transform: capitalize;"><?= htmlspecialchars($member['membership_type']) ?></div>
                            </div>
                            
                            <?php if (!empty($member['date_of_birth'])): ?>
                            <div class="info-card">
                                <div class="info-label">Date of Birth</div>
                                <div class="info-value"><?= date('F j, Y', strtotime($member['date_of_birth'])) ?></div>
                            </div>
                            <?php endif; ?>
                            
                            <div class="info-card">
                                <div class="info-label">Member Since</div>
                                <div class="info-value"><?= date('F j, Y', strtotime($member['created_at'])) ?></div>
                            </div>
                            
                            <div class="info-card">
                                <div class="info-label">Last Updated</div>
                                <div class="info-value"><?= date('F j, Y g:i A', strtotime($member['updated_at'])) ?></div>
                            </div>
                        </div>
                    </div>
                    
                    <?php if (!empty($member['address'])): ?>
                    <div class="info-card" style="margin-top: 24px;">
                        <div class="info-label">Address</div>
                        <div class="info-value"><?= nl2br(htmlspecialchars($member['address'])) ?></div>
                    </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Handle AJAX requests for modal
        async function getMemberData(memberId) {
            try {
                const response = await fetch(`get-member.php?id=${memberId}&ajax=true`);
                return await response.json();
            } catch (error) {
                console.error('Error:', error);
                return { success: false, message: 'Failed to load member data' };
            }
        }
        
        // Edit member function
        function editMember(memberId) {
            // Redirect to edit page or open modal
            window.location.href = `edit-member.php?id=${memberId}`;
        }
        
        // Toggle member status
        function toggleStatus(memberId, currentStatus) {
            const newStatus = currentStatus === 'active' ? 'suspended' : 'active';
            const action = newStatus === 'suspended' ? 'suspend' : 'activate';
            
            if (confirm(`Are you sure you want to ${action} this member?`)) {
                // Create a form and submit
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'members.php';
                
                const csrfToken = document.createElement('input');
                csrfToken.type = 'hidden';
                csrfToken.name = 'csrf_token';
                csrfToken.value = '<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>';
                
                const memberIdInput = document.createElement('input');
                memberIdInput.type = 'hidden';
                memberIdInput.name = 'member_id';
                memberIdInput.value = memberId;
                
                const statusInput = document.createElement('input');
                statusInput.type = 'hidden';
                statusInput.name = 'new_status';
                statusInput.value = newStatus;
                
                const submitInput = document.createElement('input');
                submitInput.type = 'hidden';
                submitInput.name = 'update_status';
                submitInput.value = '1';
                
                form.appendChild(csrfToken);
                form.appendChild(memberIdInput);
                form.appendChild(statusInput);
                form.appendChild(submitInput);
                
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        // Export function for use in other pages
        if (typeof window !== 'undefined') {
            window.getMemberData = getMemberData;
        }
        
        // Auto-hide alerts
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-10px)';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
    </script>
</body>
</html>