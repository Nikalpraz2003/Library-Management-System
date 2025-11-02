<?php
// filepath: c:\xampp2\htdocs\Librarymanagement\src\dashboard.php
session_start();
// Add authentication check here if needed

// Database connection for dynamic data
$host = 'localhost';
$dbname = 'librarymanagement';
$username = 'root';
$password = '';

$stats = [
    'total_books' => 0,
    'active_members' => 0,
    'books_issued' => 0,
    'overdue_books' => 0
];

$recent_activities = [];
$overdue_books = [];

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Get total books
    $stmt = $pdo->query("SELECT COUNT(*) FROM books");
    $stats['total_books'] = $stmt->fetchColumn();
    
    // Get active members
    $stmt = $pdo->query("SELECT COUNT(*) FROM members WHERE status = 'active'");
    $stats['active_members'] = $stmt->fetchColumn();
    
    // Get books issued
    $stmt = $pdo->query("SELECT COUNT(*) FROM book_issues WHERE return_date IS NULL");
    $stats['books_issued'] = $stmt->fetchColumn();
    
    // Get overdue books
    $stmt = $pdo->query("SELECT COUNT(*) FROM book_issues WHERE return_date IS NULL AND due_date < CURDATE()");
    $stats['overdue_books'] = $stmt->fetchColumn();
    
    // Get recent activities (last 5)
    $stmt = $pdo->query("
        SELECT bi.*, b.title as book_title, m.name as member_name,
               DATE_FORMAT(bi.issue_date, '%Y-%m-%d') as formatted_date,
               CASE 
                   WHEN bi.return_date IS NOT NULL THEN 'returned'
                   WHEN bi.due_date < CURDATE() THEN 'overdue'
                   ELSE 'issued'
               END as status
        FROM book_issues bi
        JOIN books b ON bi.book_id = b.id
        JOIN members m ON bi.member_id = m.id
        ORDER BY bi.issue_date DESC
        LIMIT 5
    ");
    $recent_activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get overdue books (top 5)
    $stmt = $pdo->query("
        SELECT bi.*, b.title as book_title, m.name as member_name,
               DATE_FORMAT(bi.issue_date, '%Y-%m-%d') as issue_date_formatted,
               DATE_FORMAT(bi.due_date, '%Y-%m-%d') as due_date_formatted,
               DATEDIFF(CURDATE(), bi.due_date) as days_overdue
        FROM book_issues bi
        JOIN books b ON bi.book_id = b.id
        JOIN members m ON bi.member_id = m.id
        WHERE bi.return_date IS NULL AND bi.due_date < CURDATE()
        ORDER BY bi.due_date ASC
        LIMIT 5
    ");
    $overdue_books = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    // Use default values if database connection fails
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library Management Dashboard</title>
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

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.3s;
            cursor: pointer;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card i {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .stat-card h3 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }

        .books { color: #4CAF50; }
        .members { color: #2196F3; }
        .issued { color: #FF9800; }
        .overdue { color: #F44336; }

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

        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }

        .table th,
        .table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        .table th {
            background: #f8f9fa;
            font-weight: 600;
        }

        .table tr:hover {
            background: #f8f9fa;
        }

        .status {
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .status-issued {
            background: #fff3cd;
            color: #856404;
        }

        .status-returned {
            background: #d4edda;
            color: #155724;
        }

        .status-overdue {
            background: #f8d7da;
            color: #721c24;
        }

        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .action-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            color: inherit;
            border: 2px solid transparent;
        }

        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.15);
            text-decoration: none;
            color: inherit;
            border: 2px solid #667eea;
        }

        .action-card i {
            font-size: 3rem;
            margin-bottom: 1rem;
            display: block;
        }

        .action-card h4 {
            font-size: 1.3rem;
            margin-bottom: 0.5rem;
            color: #333;
        }

        .action-card p {
            color: #6c757d;
            font-size: 0.95rem;
        }

        .search-bar {
            width: 100%;
            padding: 1rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
            margin-bottom: 1rem;
        }

        .search-results {
            display: none;
            background: white;
            border: 1px solid #ddd;
            border-radius: 5px;
            max-height: 200px;
            overflow-y: auto;
            position: fixed;
            width: calc(100% - 3rem);
            z-index: 1000;
        }

        .search-result-item {
            padding: 0.5rem;
            cursor: pointer;
            border-bottom: 1px solid #eee;
        }

        .search-result-item:hover {
            background: #f8f9fa;
        }

        .no-data {
            text-align: center;
            padding: 2rem;
            color: #6c757d;
            font-style: italic;
        }

        .activity-type {
            font-weight: 600;
            color: #495057;
        }

        .overdue-days {
            font-weight: bold;
            color: #dc3545;
        }

        .btn-group {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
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
            
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .section-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }

            .btn-group {
                width: 100%;
                justify-content: center;
            }

            .quick-actions {
                grid-template-columns: 1fr;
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
            <a href="../frontend/front.php" class="btn btn-small" style="margin-left: 10px;" target="_blank">
                <i class="fas fa-eye"></i> View Frontend
            </a>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="sidebar">
        <ul>
            <li><a href="dashboard.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="books.php"><i class="fas fa-book"></i> Manage Books</a></li>
            <li><a href="members.php"><i class="fas fa-users"></i> Manage Members</a></li>
            <li><a href="issue-book.php"><i class="fas fa-hand-holding"></i> Issue Book</a></li>
            <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
            <li><a href="categories.php"><i class="fas fa-tags"></i> Categories</a></li>
            <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card" onclick="location.href='books.php'">
                <i class="fas fa-book books"></i>
                <h3><?php echo number_format($stats['total_books']); ?></h3>
                <p>Total Books</p>
            </div>
            <div class="stat-card" onclick="location.href='members.php'">
                <i class="fas fa-users members"></i>
                <h3><?php echo number_format($stats['active_members']); ?></h3>
                <p>Active Members</p>
            </div>
            <div class="stat-card" onclick="location.href='issued-books.php'">
                <i class="fas fa-hand-holding issued"></i>
                <h3><?php echo number_format($stats['books_issued']); ?></h3>
                <p>Books Issued</p>
            </div>
            <div class="stat-card" onclick="location.href='overdue-books.php'">
                <i class="fas fa-exclamation-triangle overdue"></i>
                <h3><?php echo number_format($stats['overdue_books']); ?></h3>
                <p>Overdue Books</p>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="dashboard-section">
            <div class="section-header">
                <h2><i class="fas fa-bolt"></i> Quick Actions</h2>
            </div>
            <div class="quick-actions">
                <div class="action-card" onclick="openAddBookModal()">
                    <i class="fas fa-plus-circle books"></i>
                    <h4>Add New Book</h4>
                    <p>Add books to your library collection</p>
                </div>
                <div class="action-card" onclick="openAddMemberModal()">
                    <i class="fas fa-user-plus members"></i>
                    <h4>Add New Member</h4>
                    <p>Register new library members</p>
                </div>
            </div>
        </div>

        <!-- Recent Activities -->
        <div class="dashboard-section">
            <div class="section-header">
                <h2><i class="fas fa-history"></i> Recent Activities</h2>
                <div class="btn-group">
                    <a href="activities.php" class="btn btn-info">
                        <i class="fas fa-list"></i> View All Activities
                    </a>
                    <button onclick="refreshActivities()" class="btn btn-warning">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                </div>
            </div>
            
            <?php if (empty($recent_activities)): ?>
                <div class="no-data">
                    <i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: 1rem; display: block; opacity: 0.3;"></i>
                    No recent activities found
                </div>
            <?php else: ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Activity</th>
                            <th>Book</th>
                            <th>Member</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_activities as $activity): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($activity['formatted_date']); ?></td>
                                <td>
                                    <span class="activity-type">
                                        <?php echo $activity['return_date'] ? 'Book Returned' : 'Book Issued'; ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($activity['book_title']); ?></td>
                                <td><?php echo htmlspecialchars($activity['member_name']); ?></td>
                                <td>
                                    <span class="status status-<?php echo $activity['status']; ?>">
                                        <?php echo ucfirst($activity['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if (!$activity['return_date']): ?>
                                        <button onclick="returnBook(<?php echo $activity['id']; ?>)" class="btn btn-small btn-success">
                                            <i class="fas fa-undo"></i> Return Book
                                        </button>
                                    <?php else: ?>
                                        <span class="text-muted">Completed</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- Overdue Books -->
        <div class="dashboard-section">
            <div class="section-header">
                <h2><i class="fas fa-exclamation-triangle overdue"></i> Overdue Books</h2>
                <div class="btn-group">
                    <a href="overdue-books.php" class="btn btn-danger">
                        <i class="fas fa-list"></i> View All Overdue
                    </a>
                    <button onclick="sendAllReminders()" class="btn btn-warning">
                        <i class="fas fa-envelope"></i> Send All Reminders
                    </button>
                </div>
            </div>
            
            <?php if (empty($overdue_books)): ?>
                <div class="no-data">
                    <i class="fas fa-check-circle" style="font-size: 3rem; margin-bottom: 1rem; display: block; color: #28a745; opacity: 0.5;"></i>
                    No overdue books! Great job!
                </div>
            <?php else: ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Book Title</th>
                            <th>Member</th>
                            <th>Issue Date</th>
                            <th>Due Date</th>
                            <th>Days Overdue</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($overdue_books as $book): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($book['book_title']); ?></td>
                                <td><?php echo htmlspecialchars($book['member_name']); ?></td>
                                <td><?php echo htmlspecialchars($book['issue_date_formatted']); ?></td>
                                <td><?php echo htmlspecialchars($book['due_date_formatted']); ?></td>
                                <td>
                                    <span class="overdue-days">
                                        <?php echo $book['days_overdue']; ?> days
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group">
                                        <button onclick="returnBook(<?php echo $book['id']; ?>)" class="btn btn-small btn-success">
                                            <i class="fas fa-undo"></i> Return
                                        </button>
                                        <button onclick="sendReminder(<?php echo $book['id']; ?>)" class="btn btn-small btn-warning">
                                            <i class="fas fa-envelope"></i> Remind
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- Quick Search -->
        <div class="dashboard-section">
            <div class="section-header">
                <h2><i class="fas fa-search"></i> Quick Search</h2>
                <a href="advanced-search.php" class="btn btn-info">
                    <i class="fas fa-search-plus"></i> Advanced Search
                </a>
            </div>
            <div style="position: relative;">
                <input type="text" class="search-bar" id="quickSearch" placeholder="Search books, members, or transactions...">
                <div id="searchResults" class="search-results"></div>
            </div>
        </div>
    </div>

    <script>
        // Open Add Book Modal (redirects to books page)
        function openAddBookModal() {
            // Add loading effect
            const card = event.currentTarget;
            card.style.transform = 'scale(0.95)';
            card.style.opacity = '0.8';
            
            // Navigate to books page
            setTimeout(() => {
                window.location.href = 'books.php';
            }, 200);
        }

        // Open Add Member Modal (redirects to members page)
        function openAddMemberModal() {
            // Add loading effect
            const card = event.currentTarget;
            card.style.transform = 'scale(0.95)';
            card.style.opacity = '0.8';
            
            // Navigate to members page
            setTimeout(() => {
                window.location.href = 'members.php';
            }, 200);
        }

        // Return book functionality
        function returnBook(issueId) {
            if (confirm('Are you sure you want to mark this book as returned?')) {
                // Show loading state
                const btn = event.target.closest('button');
                const originalText = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                btn.disabled = true;
                
                // Simulate API call (replace with actual AJAX)
                fetch('return-book-ajax.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        issue_id: issueId,
                        action: 'return'
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Book returned successfully!');
                        location.reload(); // Refresh the page
                    } else {
                        alert('Error: ' + data.message);
                        btn.innerHTML = originalText;
                        btn.disabled = false;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while processing the return.');
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                });
            }
        }

        // Send reminder functionality
        function sendReminder(issueId) {
            if (confirm('Send reminder email to member?')) {
                const btn = event.target.closest('button');
                const originalText = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
                btn.disabled = true;
                
                // Simulate API call
                fetch('send-reminder-ajax.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        issue_id: issueId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Reminder sent successfully!');
                        btn.innerHTML = '<i class="fas fa-check"></i> Sent';
                        setTimeout(() => {
                            btn.innerHTML = originalText;
                            btn.disabled = false;
                        }, 2000);
                    } else {
                        alert('Error: ' + data.message);
                        btn.innerHTML = originalText;
                        btn.disabled = false;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while sending the reminder.');
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                });
            }
        }

        // Send all reminders
        function sendAllReminders() {
            if (confirm('Send reminder emails to all members with overdue books?')) {
                const btn = event.target;
                const originalText = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending All...';
                btn.disabled = true;
                
                fetch('send-all-reminders-ajax.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(`Successfully sent ${data.count} reminder emails!`);
                        btn.innerHTML = '<i class="fas fa-check"></i> All Sent';
                        setTimeout(() => {
                            btn.innerHTML = originalText;
                            btn.disabled = false;
                        }, 3000);
                    } else {
                        alert('Error: ' + data.message);
                        btn.innerHTML = originalText;
                        btn.disabled = false;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while sending reminders.');
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                });
            }
        }

        // Refresh activities
        function refreshActivities() {
            const btn = event.target;
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Refreshing...';
            btn.disabled = true;
            
            setTimeout(() => {
                location.reload();
            }, 1000);
        }

        // Quick search functionality
        document.getElementById('quickSearch').addEventListener('input', function(e) {
            const query = e.target.value;
            const resultsDiv = document.getElementById('searchResults');
            
            if (query.length > 2) {
                // Simulate search results (replace with actual AJAX call)
                fetch(`search-ajax.php?q=${encodeURIComponent(query)}`)
                .then(response => response.json())
                .then(data => {
                    if (data.length > 0) {
                        resultsDiv.innerHTML = data.map(item => {
                            if (item.type === 'book') {
                                return `<div class="search-result-item" onclick="location.href='books.php?search=${item.title}'">${item.title} by ${item.author}</div>`;
                            } else if (item.type === 'member') {
                                return `<div class="search-result-item" onclick="location.href='members.php?search=${item.name}'">${item.name} (${item.id})</div>`;
                            } else {
                                return `<div class="search-result-item" onclick="location.href='transactions.php?search=${item.book}'">${item.book} - ${item.member} (${item.status})</div>`;
                            }
                        }).join('');
                        resultsDiv.style.display = 'block';
                    } else {
                        resultsDiv.innerHTML = '<div class="search-result-item">No results found</div>';
                        resultsDiv.style.display = 'block';
                    }
                })
                .catch(error => {
                    console.error('Search error:', error);
                });
            } else {
                resultsDiv.style.display = 'none';
            }
        });

        // Hide search results when clicking outside
        document.addEventListener('click', function(e) {
            if (!e.target.closest('#quickSearch') && !e.target.closest('#searchResults')) {
                document.getElementById('searchResults').style.display = 'none';
            }
        });

        // Add click handlers for stat cards
        document.querySelectorAll('.stat-card').forEach(card => {
            card.addEventListener('click', function() {
                this.style.transform = 'scale(0.95)';
                setTimeout(() => {
                    this.style.transform = 'translateY(-5px)';
                }, 150);
            });
        });

        // Auto-refresh dashboard every 5 minutes
        setInterval(() => {
            // Only refresh if user is active
            if (document.hasFocus()) {
                location.reload();
            }
        }, 300000);

        // Show loading animation on page navigation
        document.querySelectorAll('a[href]').forEach(link => {
            link.addEventListener('click', function() {
                if (!this.href.includes('#')) {
                    this.style.opacity = '0.7';
                    this.innerHTML += ' <i class="fas fa-spinner fa-spin"></i>';
                }
            });
        });
    </script>
</body>
</html>