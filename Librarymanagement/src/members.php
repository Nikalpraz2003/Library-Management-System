<?php
// filepath: c:\xampp2\htdocs\Librarymanagement\src\members.php
// Start session for authentication
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'superadmin')) {
    header('Location: login.php');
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

// Initialize variables
$members = [];
$searchTerm = '';
$statusFilter = '';
$roleFilter = '';
$currentPage = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$itemsPerPage = 10;
$totalMembers = 0;
$error = '';
$success = '';

// Handle search and filtering
if (isset($_GET['search'])) {
    $searchTerm = trim($_GET['search']);
}

if (isset($_GET['status']) && in_array($_GET['status'], ['active', 'inactive'])) {
    $statusFilter = $_GET['status'];
}

if (isset($_GET['role']) && in_array($_GET['role'], ['member', 'admin', 'superadmin'])) {
    $roleFilter = $_GET['role'];
}

// Handle member activation/deactivation
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    if ($_GET['action'] === 'activate') {
        try {
            $stmt = $pdo->prepare("UPDATE members SET status = 'active' WHERE id = ?");
            $stmt->execute([$id]);
            $success = "Member activated successfully.";
        } catch(PDOException $e) {
            $error = "Failed to activate member: " . $e->getMessage();
        }
    } elseif ($_GET['action'] === 'deactivate') {
        try {
            $stmt = $pdo->prepare("UPDATE members SET status = 'inactive' WHERE id = ?");
            $stmt->execute([$id]);
            $success = "Member deactivated successfully.";
        } catch(PDOException $e) {
            $error = "Failed to deactivate member: " . $e->getMessage();
        }
    }
}

// Handle member editing
if (isset($_POST['edit_member']) && isset($_POST['member_id'])) {
    $memberId = (int)$_POST['member_id'];
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $role = trim($_POST['role']);
    
    try {
        // Check if email already exists (excluding current member)
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM members WHERE email = ? AND id != ?");
        $stmt->execute([$email, $memberId]);
        
        if ($stmt->fetchColumn() > 0) {
            $error = "Email already exists for another member.";
        } else {
            $stmt = $pdo->prepare("UPDATE members SET name = ?, email = ?, phone = ?, address = ?, role = ? WHERE id = ?");
            $stmt->execute([$name, $email, $phone, $address, $role, $memberId]);
            $success = "Member updated successfully.";
        }
    } catch(PDOException $e) {
        $error = "Failed to update member: " . $e->getMessage();
    }
}

// Handle member deletion
if (isset($_POST['delete_member']) && isset($_POST['member_id'])) {
    $memberId = (int)$_POST['member_id'];
    
    try {
        // Check if member has borrowed books
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM book_loans WHERE member_id = ? AND return_date IS NULL");
        $stmt->execute([$memberId]);
        $hasBorrowedBooks = $stmt->fetchColumn() > 0;
        
        if ($hasBorrowedBooks) {
            $error = "Cannot delete member with borrowed books. Please ensure all books are returned first.";
        } else {
            $stmt = $pdo->prepare("DELETE FROM members WHERE id = ?");
            $stmt->execute([$memberId]);
            $success = "Member deleted successfully.";
            
            // Refresh the page to show updated member list
            header("Location: members.php");
            exit;
        }
    } catch(PDOException $e) {
        $error = "Failed to delete member: " . $e->getMessage();
    }
}

// Fetch members from database with pagination, search, and filtering
try {
    // Build query
    $query = "SELECT * FROM members WHERE 1=1";
    $countQuery = "SELECT COUNT(*) FROM members WHERE 1=1";
    $params = [];
    
    if ($searchTerm) {
        $searchWildcard = "%$searchTerm%";
        $query .= " AND (name LIKE ? OR email LIKE ? OR member_id LIKE ? OR phone LIKE ?)";
        $countQuery .= " AND (name LIKE ? OR email LIKE ? OR member_id LIKE ? OR phone LIKE ?)";
        $params = array_merge($params, [$searchWildcard, $searchWildcard, $searchWildcard, $searchWildcard]);
    }
    
    if ($statusFilter) {
        $query .= " AND status = ?";
        $countQuery .= " AND status = ?";
        $params[] = $statusFilter;
    }
    
    if ($roleFilter) {
        $query .= " AND role = ?";
        $countQuery .= " AND role = ?";
        $params[] = $roleFilter;
    }
    
    // Get total count for pagination
    $stmt = $pdo->prepare($countQuery);
    $stmt->execute($params);
    $totalMembers = $stmt->fetchColumn();
    
    // Calculate pagination
    $totalPages = ceil($totalMembers / $itemsPerPage);
    $currentPage = max(1, min($currentPage, $totalPages));
    $offset = ($currentPage - 1) * $itemsPerPage;
    
    // Get members for current page
    $query .= " ORDER BY created_at DESC LIMIT $itemsPerPage OFFSET $offset";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $error = "Failed to fetch members: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Members - Library Management System</title>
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

        .page-header {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .page-title {
            font-size: 2rem;
            color: #333;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .page-title i {
            color: #667eea;
        }

        .btn {
            padding: 0.5rem 1rem;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .btn:hover {
            background: #5a6fd8;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
            text-decoration: none;
            color: white;
        }

        .btn-small {
            padding: 0.3rem 0.8rem;
            font-size: 0.9rem;
        }

        .btn-success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }

        .btn-success:hover {
            background: linear-gradient(135deg, #218838 0%, #1dd1a1 100%);
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
        }

        .btn-info {
            background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%);
        }

        .btn-info:hover {
            background: linear-gradient(135deg, #138496 0%, #59359a 100%);
            box-shadow: 0 4px 12px rgba(23, 162, 184, 0.3);
        }

        .btn-warning {
            background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);
            color: #212529;
        }

        .btn-warning:hover {
            background: linear-gradient(135deg, #e0a800 0%, #dc6502 100%);
            box-shadow: 0 4px 12px rgba(255, 193, 7, 0.3);
            color: #212529;
        }

        .btn-danger {
            background: linear-gradient(135deg, #dc3545 0%, #fd7e14 100%);
        }

        .btn-danger:hover {
            background: linear-gradient(135deg, #c82333 0%, #dc6502 100%);
            box-shadow: 0 4px 12px rgba(220, 53, 69, 0.3);
        }

        .dashboard-section {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 1.5rem;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #eee;
        }

        .filters-container {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            align-items: center;
        }

        .search-box {
            flex: 1;
            min-width: 250px;
            position: relative;
        }

        .search-input {
            width: 100%;
            padding: 0.75rem 1rem 0.75rem 2.5rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
        }

        .search-icon {
            position: absolute;
            top: 50%;
            left: 1rem;
            transform: translateY(-50%);
            color: #666;
        }

        .filter-dropdown {
            padding: 0.75rem 1rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
            background: white;
            cursor: pointer;
            min-width: 150px;
        }

        .table-responsive {
            overflow-x: auto;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            background: white;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th,
        .table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #eee;
            vertical-align: middle;
        }

        .table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #495057;
        }

        .table tr:hover {
            background: #f8f9fa;
        }

        .member-id {
            font-weight: 600;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
            color: #667eea;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.875rem;
        }

        .member-name {
            font-weight: 600;
            color: #333;
        }

        .member-email {
            color: #666;
            font-size: 0.9rem;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .badge-success {
            background: rgba(40, 167, 69, 0.1);
            color: #28a745;
        }

        .badge-danger {
            background: rgba(220, 53, 69, 0.1);
            color: #dc3545;
        }

        .badge-admin {
            background: rgba(255, 193, 7, 0.1);
            color: #ffc107;
        }

        .badge-superadmin {
            background: rgba(102, 126, 234, 0.1);
            color: #667eea;
        }

        .badge-member {
            background: rgba(23, 162, 184, 0.1);
            color: #17a2b8;
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
            justify-content: flex-end;
            flex-wrap: wrap;
        }

        .btn-icon {
            width: 2rem;
            height: 2rem;
            padding: 0;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .alert {
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
            border-radius: 5px;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .alert-success {
            background: rgba(40, 167, 69, 0.1);
            color: #28a745;
            border-left: 4px solid #28a745;
        }

        .alert-danger {
            background: rgba(220, 53, 69, 0.1);
            color: #dc3545;
            border-left: 4px solid #dc3545;
        }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.25rem;
            margin-top: 2rem;
        }

        .pagination a,
        .pagination span {
            padding: 0.5rem 1rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            background: white;
            color: #333;
            text-decoration: none;
            transition: all 0.3s;
        }

        .pagination a:hover {
            background: #f8f9fa;
            transform: translateY(-1px);
        }

        .pagination .current {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .empty-state i {
            font-size: 4rem;
            color: #ddd;
            margin-bottom: 1rem;
        }

        .empty-state h3 {
            font-size: 1.5rem;
            margin-bottom: 1rem;
            color: #333;
        }

        .empty-state p {
            color: #666;
            max-width: 500px;
            margin: 0 auto 1.5rem;
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.5);
        }

        .modal-content {
            background-color: white;
            margin: 5% auto;
            max-width: 600px;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.3);
        }

        .modal-header {
            padding: 1.5rem;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #f8f9fa;
            border-radius: 10px 10px 0 0;
        }

        .modal-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #333;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #666;
            transition: color 0.3s;
        }

        .modal-close:hover {
            color: #dc3545;
        }

        .modal-body {
            padding: 1.5rem;
        }

        .modal-footer {
            padding: 1rem 1.5rem;
            border-top: 1px solid #eee;
            display: flex;
            justify-content: flex-end;
            gap: 0.75rem;
            background: #f8f9fa;
            border-radius: 0 0 10px 10px;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #333;
        }

        .form-control {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
        }

        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 2px rgba(102, 126, 234, 0.2);
        }

        .tooltip {
            position: relative;
            display: inline-block;
        }

        .tooltip .tooltip-text {
            visibility: hidden;
            width: 120px;
            background-color: #333;
            color: white;
            text-align: center;
            border-radius: 4px;
            padding: 5px;
            position: absolute;
            z-index: 1;
            bottom: 125%;
            left: 50%;
            margin-left: -60px;
            opacity: 0;
            transition: opacity 0.3s;
            font-size: 0.75rem;
        }

        .tooltip:hover .tooltip-text {
            visibility: visible;
            opacity: 1;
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
                transition: transform 0.3s;
            }
            
            .main-content {
                margin-left: 0;
                margin-top: 70px;
            }
            
            .page-header {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }

            .filters-container {
                flex-direction: column;
                gap: 1rem;
            }

            .search-box {
                width: 100%;
            }

            .table th:nth-child(4),
            .table td:nth-child(4),
            .table th:nth-child(7),
            .table td:nth-child(7) {
                display: none;
            }

            .action-buttons {
                flex-direction: column;
                gap: 0.25rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <h1><i class="fas fa-book"></i> Library Management System</h1>
        <div class="user-info">
            <i class="fas fa-user-circle"></i> Welcome, <?= htmlspecialchars($_SESSION['name'] ?? 'Admin') ?>
            <a href="../frontend/front.php" class="btn btn-small" style="margin-left: 10px;" target="_blank">
                <i class="fas fa-eye"></i> View Frontend
            </a>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="sidebar">
        <ul>
            <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="books.php"><i class="fas fa-book"></i> Manage Books</a></li>
            <li><a href="members.php" class="active"><i class="fas fa-users"></i> Manage Members</a></li>
            <li><a href="issue-book.php"><i class="fas fa-hand-holding"></i> Issue Book</a></li>
            <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
            <li><a href="categories.php"><i class="fas fa-tags"></i> Categories</a></li>
            <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Page Header -->
        <div class="page-header">
            <div>
                <h1 class="page-title">
                    <i class="fas fa-users"></i>
                    Manage Members
                </h1>
                <p style="color: #666; margin-top: 0.5rem;">View, edit, and manage library member accounts and their roles</p>
            </div>
            <a href="add-member.php" class="btn btn-success">
                <i class="fas fa-plus"></i> Add New Member
            </a>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-danger" id="error-alert">
                <i class="fas fa-exclamation-circle"></i>
                <div>
                    <strong>Error!</strong>
                    <p><?= htmlspecialchars($error) ?></p>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success" id="success-alert">
                <i class="fas fa-check-circle"></i>
                <div>
                    <strong>Success!</strong>
                    <p><?= htmlspecialchars($success) ?></p>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Filters Section -->
        <div class="dashboard-section">
            <div class="section-header">
                <h2><i class="fas fa-filter"></i> Filter Members</h2>
                <a href="members.php" class="btn btn-info">
                    <i class="fas fa-sync-alt"></i> Reset Filters
                </a>
            </div>
            
            <div class="filters-container">
                <form action="" method="GET" class="search-box">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" name="search" class="search-input" placeholder="Search members by name, email, or ID..." value="<?= htmlspecialchars($searchTerm) ?>">
                </form>
                
                <form action="" method="GET">
                    <select name="status" class="filter-dropdown" onchange="this.form.submit()">
                        <option value="">All Statuses</option>
                        <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                    <?php if ($searchTerm): ?>
                        <input type="hidden" name="search" value="<?= htmlspecialchars($searchTerm) ?>">
                    <?php endif; ?>
                    <?php if ($roleFilter): ?>
                        <input type="hidden" name="role" value="<?= htmlspecialchars($roleFilter) ?>">
                    <?php endif; ?>
                </form>
                
                <form action="" method="GET">
                    <select name="role" class="filter-dropdown" onchange="this.form.submit()">
                        <option value="">All Roles</option>
                        <option value="member" <?= $roleFilter === 'member' ? 'selected' : '' ?>>Member</option>
                        <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Admin</option>
                        <option value="superadmin" <?= $roleFilter === 'superadmin' ? 'selected' : '' ?>>Super Admin</option>
                    </select>
                    <?php if ($searchTerm): ?>
                        <input type="hidden" name="search" value="<?= htmlspecialchars($searchTerm) ?>">
                    <?php endif; ?>
                    <?php if ($statusFilter): ?>
                        <input type="hidden" name="status" value="<?= htmlspecialchars($statusFilter) ?>">
                    <?php endif; ?>
                </form>
            </div>
        </div>
        
        <?php if (count($members) > 0): ?>
            <!-- Members Table -->
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Member ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Registered</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($members as $member): ?>
                            <tr>
                                <td><span class="member-id"><?= htmlspecialchars($member['member_id']) ?></span></td>
                                <td class="member-name"><?= htmlspecialchars($member['name']) ?></td>
                                <td class="member-email"><?= htmlspecialchars($member['email']) ?></td>
                                <td><?= htmlspecialchars($member['phone'] ?: 'N/A') ?></td>
                                <td>
                                    <?php 
                                    $role = $member['role'];
                                    $badgeClass = 'badge-member';
                                    $icon = 'fas fa-user';
                                    
                                    if ($role === 'admin') {
                                        $badgeClass = 'badge-admin';
                                        $icon = 'fas fa-user-shield';
                                    } elseif ($role === 'superadmin') {
                                        $badgeClass = 'badge-superadmin';
                                        $icon = 'fas fa-crown';
                                    }
                                    ?>
                                    <span class="badge <?= $badgeClass ?>">
                                        <i class="<?= $icon ?>"></i> 
                                        <?= ucfirst($role) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($member['status'] === 'active'): ?>
                                        <span class="badge badge-success"><i class="fas fa-check-circle"></i> Active</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger"><i class="fas fa-times-circle"></i> Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= date('M d, Y', strtotime($member['created_at'])) ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <div class="tooltip">
                                            <a href="javascript:void(0)" class="btn btn-info btn-icon btn-small view-member" 
                                               data-id="<?= $member['id'] ?>" 
                                               data-name="<?= htmlspecialchars($member['name']) ?>" 
                                               data-email="<?= htmlspecialchars($member['email']) ?>"
                                               data-phone="<?= htmlspecialchars($member['phone'] ?: 'N/A') ?>"
                                               data-address="<?= htmlspecialchars($member['address'] ?: 'N/A') ?>"
                                               data-memberid="<?= htmlspecialchars($member['member_id']) ?>"
                                               data-role="<?= htmlspecialchars($member['role']) ?>"
                                               data-status="<?= htmlspecialchars($member['status']) ?>"
                                               data-created="<?= date('M d, Y', strtotime($member['created_at'])) ?>">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <span class="tooltip-text">View Details</span>
                                        </div>

                                        <div class="tooltip">
                                            <a href="javascript:void(0)" class="btn btn-warning btn-icon btn-small edit-member" 
                                               data-id="<?= $member['id'] ?>"
                                               data-name="<?= htmlspecialchars($member['name']) ?>" 
                                               data-email="<?= htmlspecialchars($member['email']) ?>"
                                               data-phone="<?= htmlspecialchars($member['phone'] ?: '') ?>"
                                               data-address="<?= htmlspecialchars($member['address'] ?: '') ?>"
                                               data-role="<?= htmlspecialchars($member['role']) ?>">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <span class="tooltip-text">Edit Member</span>
                                        </div>
                                        
                                        <?php if ($member['status'] === 'active'): ?>
                                            <div class="tooltip">
                                                <a href="javascript:void(0)" class="btn btn-danger btn-icon btn-small deactivate-member" 
                                                   data-id="<?= $member['id'] ?>" 
                                                   data-name="<?= htmlspecialchars($member['name']) ?>">
                                                    <i class="fas fa-user-slash"></i>
                                                </a>
                                                <span class="tooltip-text">Deactivate</span>
                                            </div>
                                        <?php else: ?>
                                            <div class="tooltip">
                                                <a href="javascript:void(0)" class="btn btn-success btn-icon btn-small activate-member" 
                                                   data-id="<?= $member['id'] ?>" 
                                                   data-name="<?= htmlspecialchars($member['name']) ?>">
                                                    <i class="fas fa-user-check"></i>
                                                </a>
                                                <span class="tooltip-text">Activate</span>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div class="tooltip">
                                            <a href="javascript:void(0)" class="btn btn-danger btn-icon btn-small delete-member" 
                                               data-id="<?= $member['id'] ?>" 
                                               data-name="<?= htmlspecialchars($member['name']) ?>">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                            <span class="tooltip-text">Delete</span>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($currentPage > 1): ?>
                        <a href="?page=<?= $currentPage - 1 ?><?= $searchTerm ? '&search=' . urlencode($searchTerm) : '' ?><?= $statusFilter ? '&status=' . urlencode($statusFilter) : '' ?><?= $roleFilter ? '&role=' . urlencode($roleFilter) : '' ?>">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $currentPage - 2); $i <= min($totalPages, $currentPage + 2); $i++): ?>
                        <?php if ($i == $currentPage): ?>
                            <span class="current"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?page=<?= $i ?><?= $searchTerm ? '&search=' . urlencode($searchTerm) : '' ?><?= $statusFilter ? '&status=' . urlencode($statusFilter) : '' ?><?= $roleFilter ? '&role=' . urlencode($roleFilter) : '' ?>">
                                <?= $i ?>
                            </a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($currentPage < $totalPages): ?>
                        <a href="?page=<?= $currentPage + 1 ?><?= $searchTerm ? '&search=' . urlencode($searchTerm) : '' ?><?= $statusFilter ? '&status=' . urlencode($statusFilter) : '' ?><?= $roleFilter ? '&role=' . urlencode($roleFilter) : '' ?>">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
        <?php else: ?>
            <!-- Empty State -->
            <div class="empty-state">
                <i class="fas fa-users"></i>
                <h3>No Members Found</h3>
                <p>
                    <?php if ($searchTerm || $statusFilter || $roleFilter): ?>
                        No members match your search criteria. Try adjusting your filters.
                    <?php else: ?>
                        There are no members in the system yet. Members will appear here once registered.
                    <?php endif; ?>
                </p>
                <a href="members.php" class="btn btn-info">
                    <i class="fas fa-sync-alt"></i> Reset Filters
                </a>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- View Member Modal -->
    <div id="viewMemberModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title"><i class="fas fa-user"></i> Member Details</h2>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Member ID</label>
                    <div class="member-id" id="viewMemberId" style="display: inline-block;"></div>
                </div>
                <div class="form-group">
                    <label class="form-label">Name</label>
                    <p id="viewName"></p>
                </div>
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <p id="viewEmail"></p>
                </div>
                <div class="form-group">
                    <label class="form-label">Phone</label>
                    <p id="viewPhone"></p>
                </div>
                <div class="form-group">
                    <label class="form-label">Address</label>
                    <p id="viewAddress"></p>
                </div>
                <div class="form-group">
                    <label class="form-label">Role</label>
                    <p id="viewRole"></p>
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <p id="viewStatus"></p>
                </div>
                <div class="form-group">
                    <label class="form-label">Registration Date</label>
                    <p id="viewCreated"></p>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-info modal-close">Close</button>
            </div>
        </div>
    </div>
    
    <!-- Edit Member Modal -->
    <div id="editMemberModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title"><i class="fas fa-edit"></i> Edit Member</h2>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <form id="editMemberForm" method="POST">
                    <input type="hidden" id="editMemberId" name="member_id">
                    <input type="hidden" name="edit_member" value="1">
                    
                    <div class="form-group">
                        <label class="form-label" for="editName">Name *</label>
                        <input type="text" id="editName" name="name" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="editEmail">Email *</label>
                        <input type="email" id="editEmail" name="email" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="editPhone">Phone</label>
                        <input type="tel" id="editPhone" name="phone" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="editAddress">Address</label>
                        <textarea id="editAddress" name="address" class="form-control" rows="3"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="editRole">Role *</label>
                        <select id="editRole" name="role" class="form-control" required>
                            <option value="member">Member</option>
                            <option value="admin">Admin</option>
                            <option value="superadmin">Super Admin</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-danger modal-close">Cancel</button>
                <button class="btn btn-success" id="saveEditButton">
                    <i class="fas fa-save"></i> Save Changes
                </button>
            </div>
        </div>
    </div>
    
    <!-- Delete Confirmation Modal -->
    <div id="deleteConfirmModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title"><i class="fas fa-trash"></i> Delete Member</h2>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete <strong id="deleteMemberName"></strong>?</p>
                <p>This action cannot be undone, and all member data will be permanently removed from the system.</p>
                <form id="deleteMemberForm" method="POST">
                    <input type="hidden" id="deleteMemberId" name="member_id">
                    <input type="hidden" name="delete_member" value="1">
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-info modal-close">Cancel</button>
                <button class="btn btn-danger" id="confirmDeleteButton">
                    <i class="fas fa-trash"></i> Delete Member
                </button>
            </div>
        </div>
    </div>
    
    <!-- Activate Confirmation Modal -->
    <div id="activateConfirmModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title"><i class="fas fa-user-check"></i> Activate Member</h2>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to activate <strong id="activateMemberName"></strong>?</p>
                <p>This will allow the member to log in and use the library services.</p>
            </div>
            <div class="modal-footer">
                <button class="btn btn-info modal-close">Cancel</button>
                <a href="#" class="btn btn-success" id="confirmActivateButton">
                    <i class="fas fa-user-check"></i> Activate Member
                </a>
            </div>
        </div>
    </div>
    
    <!-- Deactivate Confirmation Modal -->
    <div id="deactivateConfirmModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title"><i class="fas fa-user-slash"></i> Deactivate Member</h2>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to deactivate <strong id="deactivateMemberName"></strong>?</p>
                <p>This will prevent the member from logging in and using the library services.</p>
            </div>
            <div class="modal-footer">
                <button class="btn btn-info modal-close">Cancel</button>
                <a href="#" class="btn btn-danger" id="confirmDeactivateButton">
                    <i class="fas fa-user-slash"></i> Deactivate Member
                </a>
            </div>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-hide alerts after 5 seconds
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                setTimeout(function() {
                    alert.style.opacity = '0';
                    alert.style.transition = 'opacity 0.5s ease';
                    setTimeout(function() {
                        alert.style.display = 'none';
                    }, 500);
                }, 5000);
            });
            
            // Modal functionality
            const modals = document.querySelectorAll('.modal');
            const modalCloseButtons = document.querySelectorAll('.modal-close');
            
            modalCloseButtons.forEach(button => {
                button.addEventListener('click', function() {
                    modals.forEach(modal => {
                        modal.style.display = 'none';
                    });
                });
            });

            // Close modal when clicking outside
            modals.forEach(modal => {
                modal.addEventListener('click', function(e) {
                    if (e.target === modal) {
                        modal.style.display = 'none';
                    }
                });
            });

            // View member modal
            document.querySelectorAll('.view-member').forEach(button => {
                button.addEventListener('click', function() {
                    document.getElementById('viewMemberId').textContent = this.dataset.memberid;
                    document.getElementById('viewName').textContent = this.dataset.name;
                    document.getElementById('viewEmail').textContent = this.dataset.email;
                    document.getElementById('viewPhone').textContent = this.dataset.phone;
                    document.getElementById('viewAddress').textContent = this.dataset.address;
                    document.getElementById('viewRole').textContent = this.dataset.role.charAt(0).toUpperCase() + this.dataset.role.slice(1);
                    document.getElementById('viewStatus').textContent = this.dataset.status.charAt(0).toUpperCase() + this.dataset.status.slice(1);
                    document.getElementById('viewCreated').textContent = this.dataset.created;
                    document.getElementById('viewMemberModal').style.display = 'block';
                });
            });

            // Edit member modal
            document.querySelectorAll('.edit-member').forEach(button => {
                button.addEventListener('click', function() {
                    document.getElementById('editMemberId').value = this.dataset.id;
                    document.getElementById('editName').value = this.dataset.name;
                    document.getElementById('editEmail').value = this.dataset.email;
                    document.getElementById('editPhone').value = this.dataset.phone;
                    document.getElementById('editAddress').value = this.dataset.address;
                    document.getElementById('editRole').value = this.dataset.role;
                    document.getElementById('editMemberModal').style.display = 'block';
                });
            });

            // Save edit button
            document.getElementById('saveEditButton').addEventListener('click', function() {
                document.getElementById('editMemberForm').submit();
            });

            // Delete member modal
            document.querySelectorAll('.delete-member').forEach(button => {
                button.addEventListener('click', function() {
                    document.getElementById('deleteMemberId').value = this.dataset.id;
                    document.getElementById('deleteMemberName').textContent = this.dataset.name;
                    document.getElementById('deleteConfirmModal').style.display = 'block';
                });
            });

            // Confirm delete button
            document.getElementById('confirmDeleteButton').addEventListener('click', function() {
                document.getElementById('deleteMemberForm').submit();
            });

            // Activate member modal
            document.querySelectorAll('.activate-member').forEach(button => {
                button.addEventListener('click', function() {
                    document.getElementById('activateMemberName').textContent = this.dataset.name;
                    document.getElementById('confirmActivateButton').href = `members.php?action=activate&id=${this.dataset.id}`;
                    document.getElementById('activateConfirmModal').style.display = 'block';
                });
            });

            // Deactivate member modal
            document.querySelectorAll('.deactivate-member').forEach(button => {
                button.addEventListener('click', function() {
                    document.getElementById('deactivateMemberName').textContent = this.dataset.name;
                    document.getElementById('confirmDeactivateButton').href = `members.php?action=deactivate&id=${this.dataset.id}`;
                    document.getElementById('deactivateConfirmModal').style.display = 'block';
                });
            });
        });
    </script>
</body>
</html>