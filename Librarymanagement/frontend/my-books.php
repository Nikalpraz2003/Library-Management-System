<?php
// filepath: c:\xampp2\htdocs\Librarymanagement\frontend\my-books.php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../src/login.php?redirect=my-books.php");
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

$borrowed_books = [];

try {
    $dsn = "mysql:host={$config['host']};dbname={$config['dbname']};charset={$config['charset']}";
    $pdo = new PDO($dsn, $config['username'], $config['password'], $config['options']);
    
    // Check if book_loans table exists
    // $stmt = $pdo->query("SHOW TABLES LIKE 'book_loans'");
    // if ($stmt->rowCount() == 0) {
    //     // Create book_loans table if it doesn't exist
    //     $pdo->exec("CREATE TABLE book_loans (
    //         id INT AUTO_INCREMENT PRIMARY KEY,
    //         book_id INT NOT NULL,
    //         member_id INT NOT NULL,
    //         borrow_date DATE NOT NULL,
    //         due_date DATE NOT NULL,
    //         return_date DATETIME NULL,
    //         created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    //         FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
    //         FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE
    //     )");
    // }
    
    // Process book return if requested
    if (isset($_POST['return_book']) && isset($_POST['borrow_id'])) {
        $borrow_id = $_POST['borrow_id'];
        
        // Verify that this borrow record belongs to the current user
        $stmt = $pdo->prepare("SELECT * FROM book_loans WHERE id = ? AND member_id = ?");
        $stmt->execute([$borrow_id, $user_id]);
        $borrow = $stmt->fetch();
        
        if ($borrow && $borrow['return_date'] === null) {
            try {
                // Start transaction for data consistency
                $pdo->beginTransaction();
                
                // Update the book loan record
                $stmt = $pdo->prepare("UPDATE book_loans SET return_date = CURRENT_TIMESTAMP WHERE id = ?");
                $stmt->execute([$borrow_id]);
                
                // Increase the available copies count for the book
                $stmt = $pdo->prepare("UPDATE books SET available_copies = available_copies + 1 WHERE id = ?");
                $stmt->execute([$borrow['book_id']]);
                
                // Commit the transaction
                $pdo->commit();
                
                // Success message
                $success_message = "Book returned successfully!";
            } catch (Exception $e) {
                // Rollback transaction on error
                $pdo->rollBack();
                $error_message = "Error returning book: " . $e->getMessage();
            }
        } else {
            $error_message = "Invalid return request or book already returned.";
        }
    }
    
    // Get all borrowed books
    $stmt = $pdo->prepare("
        SELECT bl.*, b.title, b.author, b.cover_image, b.category,
               DATEDIFF(bl.due_date, CURRENT_DATE()) as days_remaining
        FROM book_loans bl
        JOIN books b ON bl.book_id = b.id
        WHERE bl.member_id = ? 
        ORDER BY 
            CASE 
                WHEN bl.return_date IS NULL AND bl.due_date < CURRENT_DATE() THEN 1
                WHEN bl.return_date IS NULL THEN 2
                ELSE 3
            END,
            bl.borrow_date DESC
    ");
    $stmt->execute([$user_id]);
    $borrowed_books = $stmt->fetchAll();
    
    // Get borrowed statistics
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM book_loans WHERE member_id = ?");
    $stmt->execute([$user_id]);
    $total_borrows = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM book_loans WHERE member_id = ? AND return_date IS NULL");
    $stmt->execute([$user_id]);
    $currently_borrowed = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM book_loans 
        WHERE member_id = ? AND return_date IS NULL AND due_date < CURRENT_DATE()
    ");
    $stmt->execute([$user_id]);
    $overdue_count = $stmt->fetchColumn();
    
} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
}

// Check if we have a success message from the borrow page
if (isset($_GET['borrowed']) && $_GET['borrowed'] === 'success') {
    $success_message = "Book borrowed successfully!";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Books - Digital Library</title>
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

        .admin-link {
            background: rgba(255, 255, 255, 0.2);
            border: 2px solid rgba(255, 255, 255, 0.3);
        }

        .user-link {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            padding: 6px 12px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .logout-link {
            color: #fecaca !important;
            border: 1px solid rgba(254, 202, 202, 0.3);
            border-radius: 20px;
            transition: all 0.3s ease;
        }

        .logout-link:hover {
            background: rgba(239, 68, 68, 0.2);
            transform: translateY(-2px);
        }
        
        .mobile-menu-button {
            display: none;
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
        }

        /* Page header */
        .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 60px 0 80px;
            text-align: center;
        }
        
        .page-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        .page-subtitle {
            opacity: 0.9;
            max-width: 600px;
            margin: 0 auto;
            font-size: 1.1rem;
        }
        
        /* Section container */
        .section {
            padding: 0;
            margin-top: -50px;
            margin-bottom: 50px;
        }
        
        .section-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        /* Stats cards */
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 20px;
        }
        
        @media (max-width: 768px) {
            .stats-cards {
                grid-template-columns: 1fr;
            }
        }
        
        .stat-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            padding: 20px;
            text-align: center;
        }
        
        .stat-value {
            font-size: 2.5rem;
            font-weight: 700;
            margin: 10px 0;
            color: #4f46e5;
        }
        
        .stat-card.overdue .stat-value {
            color: #ef4444;
        }
        
        .stat-label {
            color: #6b7280;
            font-weight: 500;
        }
        
        .stat-icon {
            font-size: 1.5rem;
            color: #6b7280;
            margin-bottom: 10px;
        }
        
        /* Tab container */
        .tab-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            overflow: hidden;
            margin-top: 20px;
        }
        
        .tabs {
            display: flex;
            border-bottom: 1px solid #f3f4f6;
        }
        
        .tab {
            padding: 16px 24px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            color: #6b7280;
        }
        
        .tab.active {
            color: #4f46e5;
        }
        
        .tab.active::after {
            content: '';
            position: absolute;
            bottom: -1px;
            left: 0;
            width: 100%;
            height: 2px;
            background: linear-gradient(to right, #667eea, #764ba2);
        }
        
        .tab-content {
            padding: 24px;
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        /* Books table */
        .books-table-container {
            overflow-x: auto;
        }
        
        .books-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        
        .books-table th,
        .books-table td {
            padding: 16px;
            text-align: left;
            border-bottom: 1px solid #f3f4f6;
        }
        
        .books-table th {
            font-weight: 600;
            color: #4b5563;
            background: #f9fafb;
        }
        
        .books-table tbody tr:hover {
            background-color: #f9fafb;
        }
        
        /* Status badges */
        .book-status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }
        
        .status-borrowed {
            background-color: #e0e7ff;
            color: #4f46e5;
        }
        
        .status-overdue {
            background-color: #fee2e2;
            color: #dc2626;
        }
        
        .status-returned {
            background-color: #d1fae5;
            color: #059669;
        }
        
        /* Return button */
        .return-btn {
            background-color: #ef4444;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .return-btn:hover {
            background-color: #dc2626;
            transform: translateY(-2px);
        }
        
        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
        }
        
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 20px;
            color: #d1d5db;
        }
        
        .empty-state h3 {
            font-size: 1.5rem;
            margin-bottom: 10px;
            color: #4b5563;
        }
        
        .empty-state p {
            color: #6b7280;
            margin-bottom: 20px;
        }
        
        /* Alert messages */
        .alert {
            padding: 16px;
            margin-bottom: 20px;
            border-radius: 8px;
            display: flex;
            align-items: center;
        }
        
        .alert i {
            font-size: 1.2rem;
            margin-right: 12px;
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
            padding: 40px 0 20px;
        }
        
        .footer-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        .footer-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 30px;
            margin-bottom: 30px;
        }
        
        .footer-section h3 {
            margin-bottom: 20px;
            font-size: 1.2rem;
        }
        
        .footer-links {
            list-style: none;
        }
        
        .footer-links li {
            margin-bottom: 10px;
        }
        
        .footer-links a {
            color: #d1d5db;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .footer-links a:hover {
            color: white;
        }
        
        .footer-bottom {
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid #374151;
            font-size: 0.9rem;
            color: #9ca3af;
        }
        
        .btn {
            display: inline-block;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.25);
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .mobile-menu-button {
                display: block;
            }
            
            .nav-menu {
                display: none;
                position: absolute;
                top: 60px;
                left: 0;
                right: 0;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                flex-direction: column;
                padding: 20px;
                z-index: 100;
                box-shadow: 0 10px 15px rgba(0, 0, 0, 0.1);
            }
            
            .nav-menu.active {
                display: flex;
            }
            
            .footer-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .books-table thead {
                display: none;
            }
            
            .books-table tbody tr {
                display: block;
                border-bottom: 2px solid #f3f4f6;
                margin-bottom: 20px;
                padding-bottom: 10px;
            }
            
            .books-table td {
                display: flex;
                justify-content: space-between;
                align-items: center;
                text-align: right;
                padding: 12px 16px;
                border-bottom: 1px solid #f9fafb;
            }
            
            .books-table td:before {
                content: attr(data-label);
                float: left;
                font-weight: 600;
                color: #4b5563;
            }
            
            .books-table td:last-child {
                border-bottom: none;
            }
        }
        
        @media (max-width: 480px) {
            .footer-grid {
                grid-template-columns: 1fr;
            }
            
            .page-header {
                padding: 40px 0 60px;
            }
            
            .page-title {
                font-size: 2rem;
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
            <!-- Add mobile menu button -->
            <button class="mobile-menu-button" id="mobile-menu-button">
                <i class="fas fa-bars"></i>
            </button>
            <nav>
                <ul class="nav-menu" id="nav-menu">
                    <li><a href="front.php" class="nav-link">Home</a></li>
                    <li><a href="front.php#books" class="nav-link">Books</a></li>
                    <li><a href="front.php#categories" class="nav-link">Categories</a></li>
                    <li><a href="my-books.php" class="nav-link active">My Books</a></li>
                    <li><a href="userprofile.php" class="nav-link">Profile</a></li>
                    <?php if($isAdmin): ?>
                        <li><a href="../src/dashboard.php" class="nav-link">Admin</a></li>
                    <?php endif; ?>
                    <li><a href="../src/logout.php" class="nav-link">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <!-- Page Header -->
    <div class="page-header">
        <div class="container">
            <h1 class="page-title">My Books</h1>
            <p class="page-subtitle">Manage your borrowed books and reading history</p>
        </div>
    </div>

    <!-- Main Content -->
    <div class="section">
        <div class="section-container">
            <!-- Success Message -->
            <?php if (isset($success_message)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success_message) ?>
                </div>
            <?php endif; ?>
            
            <!-- Error Message -->
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error_message) ?>
                </div>
            <?php endif; ?>
            
            <!-- Stats Cards -->
            <div class="stats-cards">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-book"></i>
                    </div>
                    <div class="stat-value"><?= $currently_borrowed ?? 0 ?></div>
                    <div class="stat-label">Currently Borrowed</div>
                </div>
                
                <div class="stat-card overdue">
                    <div class="stat-icon">
                        <i class="fas fa-exclamation-circle"></i>
                    </div>
                    <div class="stat-value"><?= $overdue_count ?? 0 ?></div>
                    <div class="stat-label">Overdue Books</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-history"></i>
                    </div>
                    <div class="stat-value"><?= $total_borrows ?? 0 ?></div>
                    <div class="stat-label">Total Borrowed</div>
                </div>
            </div>
            
            <div class="tab-container">
                <div class="tabs">
                    <div class="tab active" id="tab-current" onclick="switchTab('current', this)">Current Loans</div>
                    <div class="tab" id="tab-history" onclick="switchTab('history', this)">Borrowing History</div>
                </div>
                
                <div class="tab-content active" id="current">
                    <?php 
                    // Filter for current loans (not returned)
                    $current_loans = array_filter($borrowed_books, function($book) {
                        return $book['return_date'] === null;
                    });
                    
                    if (!empty($current_loans)): 
                    ?>
                        <div class="books-table-container">
                            <table class="books-table">
                                <thead>
                                    <tr>
                                        <th>Book</th>
                                        <th>Borrowed Date</th>
                                        <th>Due Date</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($current_loans as $book): ?>
                                        <tr>
                                            <td data-label="Book">
                                                <div style="display: flex; align-items: center; gap: 15px;">
                                                    <?php if (!empty($book['cover_image']) && file_exists('../uploads/' . $book['cover_image'])): ?>
                                                        <img src="../uploads/<?= htmlspecialchars($book['cover_image']) ?>" 
                                                             alt="<?= htmlspecialchars($book['title']) ?>"
                                                             style="width: 50px; height: 70px; object-fit: cover; border-radius: 4px;">
                                                    <?php else: ?>
                                                        <div style="width: 50px; height: 70px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 4px; display: flex; align-items: center; justify-content: center;">
                                                            <i class="fas fa-book" style="color: white;"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div>
                                                        <div style="font-weight: 600;"><?= htmlspecialchars($book['title']) ?></div>
                                                        <div style="font-size: 0.9rem; color: #6b7280;"><?= htmlspecialchars($book['author']) ?></div>
                                                        <?php if (!empty($book['category'])): ?>
                                                            <span style="display: inline-block; background: #e0e7ff; color: #4f46e5; padding: 2px 8px; border-radius: 12px; font-size: 0.75rem; margin-top: 5px;">
                                                                <?= htmlspecialchars($book['category']) ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <td data-label="Borrowed Date"><?= date('M d, Y', strtotime($book['borrow_date'])) ?></td>
                                            <td data-label="Due Date"><?= date('M d, Y', strtotime($book['due_date'])) ?></td>
                                            <td data-label="Status">
                                                <?php if ($book['days_remaining'] < 0): ?>
                                                    <span class="book-status status-overdue">
                                                        <i class="fas fa-exclamation-circle"></i> Overdue by <?= abs($book['days_remaining']) ?> days
                                                    </span>
                                                <?php elseif ($book['days_remaining'] <= 3): ?>
                                                    <span class="book-status status-borrowed">
                                                        <i class="fas fa-clock"></i> Due soon (<?= $book['days_remaining'] ?> days)
                                                    </span>
                                                <?php else: ?>
                                                    <span class="book-status status-borrowed">
                                                        <i class="fas fa-calendar-check"></i> <?= $book['days_remaining'] ?> days remaining
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td data-label="Action">
                                                <form method="POST" onsubmit="return confirm('Are you sure you want to return this book?');">
                                                    <input type="hidden" name="borrow_id" value="<?= $book['id'] ?>">
                                                    <button type="submit" name="return_book" class="return-btn">
                                                        <i class="fas fa-undo"></i> Return
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-book"></i>
                            <h3>No books currently borrowed</h3>
                            <p>You don't have any books checked out at the moment.</p>
                            <a href="front.php" class="btn">
                                <i class="fas fa-search"></i> Browse Books
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="tab-content" id="history">
                    <?php 
                    // Filter for returned books
                    $history = array_filter($borrowed_books, function($book) {
                        return $book['return_date'] !== null;
                    });
                    
                    if (!empty($history)): 
                    ?>
                        <div class="books-table-container">
                            <table class="books-table">
                                <thead>
                                    <tr>
                                        <th>Book</th>
                                        <th>Borrowed Date</th>
                                        <th>Return Date</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($history as $book): ?>
                                        <tr>
                                            <td data-label="Book">
                                                <div style="display: flex; align-items: center; gap: 15px;">
                                                    <?php if (!empty($book['cover_image']) && file_exists('../uploads/' . $book['cover_image'])): ?>
                                                        <img src="../uploads/<?= htmlspecialchars($book['cover_image']) ?>" 
                                                             alt="<?= htmlspecialchars($book['title']) ?>"
                                                             style="width: 50px; height: 70px; object-fit: cover; border-radius: 4px;">
                                                    <?php else: ?>
                                                        <div style="width: 50px; height: 70px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 4px; display: flex; align-items: center; justify-content: center;">
                                                            <i class="fas fa-book" style="color: white;"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div>
                                                        <div style="font-weight: 600;"><?= htmlspecialchars($book['title']) ?></div>
                                                        <div style="font-size: 0.9rem; color: #6b7280;"><?= htmlspecialchars($book['author']) ?></div>
                                                        <?php if (!empty($book['category'])): ?>
                                                            <span style="display: inline-block; background: #e0e7ff; color: #4f46e5; padding: 2px 8px; border-radius: 12px; font-size: 0.75rem; margin-top: 5px;">
                                                                <?= htmlspecialchars($book['category']) ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <td data-label="Borrowed Date"><?= date('M d, Y', strtotime($book['borrow_date'])) ?></td>
                                            <td data-label="Return Date"><?= date('M d, Y', strtotime($book['return_date'])) ?></td>
                                            <td data-label="Status">
                                                <span class="book-status status-returned">
                                                    <i class="fas fa-check-circle"></i> Returned
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-history"></i>
                            <h3>No borrowing history</h3>
                            <p>You haven't returned any books yet.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-container">
            <div class="footer-grid">
                <div class="footer-section">
                    <h3>Digital Library</h3>
                    <p>Your gateway to unlimited knowledge and endless possibilities. Discover, read, and learn with our comprehensive collection of books.</p>
                </div>
                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <ul class="footer-links">
                        <li><a href="front.php">Browse Books</a></li>
                        <li><a href="front.php#categories">Categories</a></li>
                        <li><a href="my-books.php">My Books</a></li>
                        <li><a href="userprofile.php">My Profile</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h3>Support</h3>
                    <ul class="footer-links">
                        <li><a href="#">Help Center</a></li>
                        <li><a href="#">Contact Us</a></li>
                        <li><a href="#">Report Issue</a></li>
                        <li><a href="#">Feedback</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h3>Connect</h3>
                    <ul class="footer-links">
                        <li><a href="#"><i class="fab fa-facebook"></i> Facebook</a></li>
                        <li><a href="#"><i class="fab fa-twitter"></i> Twitter</a></li>
                        <li><a href="#"><i class="fab fa-instagram"></i> Instagram</a></li>
                        <li><a href="#"><i class="fab fa-linkedin"></i> LinkedIn</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?= date('Y') ?> Digital Library. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script>
        // Tab switching functionality
        function switchTab(tabId, clickedTab) {
            // Hide all tab contents
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            
            // Deactivate all tabs
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Activate the selected tab and content
            document.getElementById(tabId).classList.add('active');
            clickedTab.classList.add('active');
        }
        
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
            
            // Check for URL parameters to set initial tab
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('tab') === 'history') {
                switchTab('history', document.getElementById('tab-history'));
            }
        });
    </script>
</body>
</html>