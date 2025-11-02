<?php
// filepath: c:\xampp2\htdocs\Librarymanagement\frontend\student.php
session_start();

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

$books = [];
$categories = [];
$my_borrowed_books = [];
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? trim($_GET['category']) : '';
$current_page = isset($_GET['page']) ? $_GET['page'] : 'browse';

// Mock student data - In real implementation, this would come from login
if (!isset($_SESSION['student_id'])) {
    $_SESSION['student_id'] = 1;
    $_SESSION['student_name'] = 'John Smith';
    $_SESSION['student_email'] = 'john.smith@university.edu';
    $_SESSION['student_id_number'] = 'STU001';
}

try {
    $dsn = "mysql:host={$config['host']};dbname={$config['dbname']};charset={$config['charset']}";
    $pdo = new PDO($dsn, $config['username'], $config['password'], $config['options']);
    
    // Create students table if not exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS students (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        email VARCHAR(255) UNIQUE NOT NULL,
        student_id VARCHAR(50) UNIQUE NOT NULL,
        phone VARCHAR(20),
        address TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Create book_loans table if not exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS book_loans (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        book_id INT NOT NULL,
        loan_date DATE NOT NULL,
        due_date DATE NOT NULL,
        return_date DATE NULL,
        status ENUM('borrowed', 'returned', 'overdue') DEFAULT 'borrowed',
        fine_amount DECIMAL(10,2) DEFAULT 0.00,
        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
        FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE
    )");
    
    // Handle form submissions
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'borrow_book':
                    $book_id = (int)$_POST['book_id'];
                    $student_id = $_SESSION['student_id'];
                    
                    // Check if book is available
                    $stmt = $pdo->prepare("SELECT available_copies FROM books WHERE id = ?");
                    $stmt->execute([$book_id]);
                    $book = $stmt->fetch();
                    
                    if ($book && $book['available_copies'] > 0) {
                        // Check if student already borrowed this book
                        $stmt = $pdo->prepare("SELECT * FROM book_loans WHERE student_id = ? AND book_id = ? AND status = 'borrowed'");
                        $stmt->execute([$student_id, $book_id]);
                        $existing_loan = $stmt->fetch();
                        
                        if (!$existing_loan) {
                            // Create loan record
                            $loan_date = date('Y-m-d');
                            $due_date = date('Y-m-d', strtotime('+14 days'));
                            
                            $stmt = $pdo->prepare("INSERT INTO book_loans (student_id, book_id, loan_date, due_date, status) VALUES (?, ?, ?, ?, 'borrowed')");
                            $stmt->execute([$student_id, $book_id, $loan_date, $due_date]);
                            
                            // Update available copies
                            $stmt = $pdo->prepare("UPDATE books SET available_copies = available_copies - 1 WHERE id = ?");
                            $stmt->execute([$book_id]);
                            
                            $success_message = "Book borrowed successfully! Due date: " . date('M d, Y', strtotime($due_date));
                        } else {
                            $error_message = "You have already borrowed this book.";
                        }
                    } else {
                        $error_message = "This book is not available for borrowing.";
                    }
                    break;
                    
                case 'return_book':
                    $loan_id = (int)$_POST['loan_id'];
                    $student_id = $_SESSION['student_id'];
                    
                    // Update loan record
                    $stmt = $pdo->prepare("UPDATE book_loans SET status = 'returned', return_date = CURDATE() WHERE id = ? AND student_id = ?");
                    $stmt->execute([$loan_id, $student_id]);
                    
                    // Get book ID to update available copies
                    $stmt = $pdo->prepare("SELECT book_id FROM book_loans WHERE id = ?");
                    $stmt->execute([$loan_id]);
                    $loan = $stmt->fetch();
                    
                    if ($loan) {
                        $stmt = $pdo->prepare("UPDATE books SET available_copies = available_copies + 1 WHERE id = ?");
                        $stmt->execute([$loan['book_id']]);
                        
                        $success_message = "Book returned successfully!";
                    }
                    break;
            }
        }
    }
    
    // Get all categories for filter dropdown
    $stmt = $pdo->query("SELECT DISTINCT category FROM books WHERE category IS NOT NULL AND category != '' ORDER BY category");
    $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Get books based on search/filter
    $sql = "SELECT * FROM books WHERE 1=1";
    $params = [];
    
    if ($search) {
        $sql .= " AND (title LIKE ? OR author LIKE ? OR isbn LIKE ?)";
        $search_param = "%$search%";
        $params = [$search_param, $search_param, $search_param];
    }
    
    if ($category_filter) {
        $sql .= " AND category = ?";
        $params[] = $category_filter;
    }
    
    $sql .= " ORDER BY created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $books = $stmt->fetchAll();
    
    // Get student's borrowed books
    $stmt = $pdo->prepare("
        SELECT bl.*, b.title, b.author, b.isbn, b.category, b.cover_image
        FROM book_loans bl 
        JOIN books b ON bl.book_id = b.id 
        WHERE bl.student_id = ? AND bl.status = 'borrowed'
        ORDER BY bl.loan_date DESC
    ");
    $stmt->execute([$_SESSION['student_id']]);
    $my_borrowed_books = $stmt->fetchAll();
    
    // Check for overdue books
    foreach ($my_borrowed_books as &$loan) {
        if (strtotime($loan['due_date']) < strtotime(date('Y-m-d'))) {
            $loan['is_overdue'] = true;
        }
    }
    
} catch(PDOException $e) {
    $error_message = "Database connection failed: " . $e->getMessage();
}

// Function to check if book is borrowed by current student
function isBookBorrowed($book_id, $student_id, $pdo) {
    $stmt = $pdo->prepare("SELECT id FROM book_loans WHERE student_id = ? AND book_id = ? AND status = 'borrowed'");
    $stmt->execute([$student_id, $book_id]);
    return $stmt->fetch();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library System - Student Portal</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #4f46e5;
            --secondary-color: #6366f1;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --dark-color: #1f2937;
            --light-color: #f8fafc;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--light-color);
        }

        /* Header Styles */
        .main-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 1rem 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .student-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .student-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        /* Sidebar Styles */
        .sidebar {
            background: white;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            min-height: calc(100vh - 76px);
            padding: 0;
        }

        .nav-link {
            color: var(--dark-color);
            padding: 15px 20px;
            border-bottom: 1px solid #e5e7eb;
            transition: all 0.3s ease;
        }

        .nav-link:hover, .nav-link.active {
            background-color: var(--light-color);
            color: var(--primary-color);
            border-left: 4px solid var(--primary-color);
        }

        .nav-link i {
            margin-right: 10px;
            width: 20px;
        }

        /* Book Card Styles */
        .book-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            overflow: hidden;
            height: 100%;
        }

        .book-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .book-cover {
            height: 200px;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        .book-cover img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .book-cover-placeholder {
            color: white;
            font-size: 3rem;
            opacity: 0.7;
        }

        .availability-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .badge-available {
            background: var(--success-color);
            color: white;
        }

        .badge-limited {
            background: var(--warning-color);
            color: white;
        }

        .badge-unavailable {
            background: var(--danger-color);
            color: white;
        }

        .badge-borrowed {
            background: var(--primary-color);
            color: white;
        }

        /* Content Area */
        .main-content {
            background: var(--light-color);
            min-height: calc(100vh - 76px);
            padding: 2rem;
        }

        .page-title {
            color: var(--dark-color);
            margin-bottom: 2rem;
            font-weight: 600;
        }

        /* Search and Filter */
        .search-filter-section {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 2rem;
        }

        /* Loan Card Styles */
        .loan-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            padding: 1.5rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }

        .loan-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .loan-book-cover {
            width: 60px;
            height: 80px;
            border-radius: 6px;
            overflow: hidden;
            flex-shrink: 0;
        }

        .loan-book-cover img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .loan-book-placeholder {
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
        }

        .overdue-indicator {
            background: var(--danger-color);
            color: white;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        /* Custom Button Styles */
        .btn-primary {
            background: var(--primary-color);
            border-color: var(--primary-color);
        }

        .btn-primary:hover {
            background: var(--secondary-color);
            border-color: var(--secondary-color);
        }

        /* Mobile Responsiveness */
        @media (max-width: 768px) {
            .sidebar {
                min-height: auto;
            }
            
            .main-content {
                padding: 1rem;
            }
            
            .search-filter-section {
                padding: 1rem;
            }
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #6b7280;
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
    </style>
</head>
<body>
    <!-- HEADER SECTION -->
    <header class="main-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h1 class="h3 mb-0">
                        <i class="fas fa-book-reader me-2"></i>
                        Library System
                    </h1>
                </div>
                <div class="col-md-6 text-end">
                    <div class="student-info">
                        <div class="student-avatar">
                            <?= strtoupper(substr($_SESSION['student_name'], 0, 1)) ?>
                        </div>
                        <div>
                            <div class="fw-bold"><?= htmlspecialchars($_SESSION['student_name']) ?></div>
                            <small class="opacity-75"><?= htmlspecialchars($_SESSION['student_id_number']) ?></small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div class="container-fluid">
        <div class="row">
            <!-- NAVIGATION SIDEBAR -->
            <div class="col-md-3 col-lg-2 px-0">
                <nav class="sidebar">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link <?= $current_page === 'browse' ? 'active' : '' ?>" 
                               href="?page=browse">
                                <i class="fas fa-search"></i>
                                Browse Books
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $current_page === 'borrowed' ? 'active' : '' ?>" 
                               href="?page=borrowed">
                                <i class="fas fa-book"></i>
                                My Borrowed Books
                                <?php if (count($my_borrowed_books) > 0): ?>
                                    <span class="badge bg-primary ms-1"><?= count($my_borrowed_books) ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $current_page === 'profile' ? 'active' : '' ?>" 
                               href="?page=profile">
                                <i class="fas fa-user"></i>
                                My Profile
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../src/books.php" target="_blank">
                                <i class="fas fa-cog"></i>
                                Admin Panel
                            </a>
                        </li>
                        <li class="nav-item mt-3">
                            <a class="nav-link text-danger" href="?logout=1">
                                <i class="fas fa-sign-out-alt"></i>
                                Logout
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>

            <!-- MAIN CONTENT AREA -->
            <div class="col-md-9 col-lg-10">
                <main class="main-content">
                    
                    <!-- ALERTS SECTION -->
                    <?php if (isset($success_message)): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i>
                            <?= htmlspecialchars($success_message) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($error_message)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <?= htmlspecialchars($error_message) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($current_page === 'browse'): ?>
                    
                    <!-- BROWSE BOOKS PAGE -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2 class="page-title mb-0">Browse Books</h2>
                        <span class="text-muted"><?= count($books) ?> books available</span>
                    </div>

                    <!-- SEARCH AND FILTER SECTION -->
                    <div class="search-filter-section">
                        <form method="GET" action="">
                            <input type="hidden" name="page" value="browse">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="search" class="form-label">Search Books</label>
                                    <div class="input-group">
                                        <span class="input-group-text">
                                            <i class="fas fa-search"></i>
                                        </span>
                                        <input type="text" 
                                               class="form-control" 
                                               id="search" 
                                               name="search" 
                                               placeholder="Search by title, author, or ISBN..."
                                               value="<?= htmlspecialchars($search) ?>">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <label for="category" class="form-label">Category</label>
                                    <select class="form-select" id="category" name="category">
                                        <option value="">All Categories</option>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?= htmlspecialchars($cat) ?>" 
                                                    <?= $category_filter === $cat ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($cat) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-2 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="fas fa-search me-1"></i>
                                        Search
                                    </button>
                                </div>
                            </div>
                            <?php if ($search || $category_filter): ?>
                                <div class="mt-3">
                                    <a href="?page=browse" class="btn btn-outline-secondary btn-sm">
                                        <i class="fas fa-times me-1"></i>
                                        Clear Filters
                                    </a>
                                </div>
                            <?php endif; ?>
                        </form>
                    </div>

                    <!-- BOOK CATALOG GRID -->
                    <?php if (!empty($books)): ?>
                        <div class="row g-4">
                            <?php foreach ($books as $book): 
                                $borrowed_loan = isBookBorrowed($book['id'], $_SESSION['student_id'], $pdo);
                            ?>
                                <div class="col-md-6 col-lg-4 col-xl-3">
                                    <div class="book-card">
                                        <!-- Book Cover -->
                                        <div class="book-cover">
                                            <?php if (!empty($book['cover_image']) && file_exists('../uploads/' . $book['cover_image'])): ?>
                                                <img src="../uploads/<?= htmlspecialchars($book['cover_image']) ?>" 
                                                     alt="<?= htmlspecialchars($book['title']) ?>">
                                            <?php else: ?>
                                                <div class="book-cover-placeholder">
                                                    <i class="fas fa-book"></i>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <!-- Availability Badge -->
                                            <div class="availability-badge <?= 
                                                $borrowed_loan ? 'badge-borrowed' : 
                                                ($book['available_copies'] == 0 ? 'badge-unavailable' : 
                                                ($book['available_copies'] <= 2 ? 'badge-limited' : 'badge-available'))
                                            ?>">
                                                <?= $borrowed_loan ? 'Borrowed' : 
                                                    ($book['available_copies'] > 0 ? 'Available' : 'Out of Stock') ?>
                                            </div>
                                        </div>
                                        
                                        <!-- Book Info -->
                                        <div class="card-body">
                                            <small class="text-primary text-uppercase fw-bold">
                                                <?= htmlspecialchars($book['category']) ?>
                                            </small>
                                            <h6 class="card-title mt-1 mb-2">
                                                <?= htmlspecialchars($book['title']) ?>
                                            </h6>
                                            <p class="card-text text-muted small mb-2">
                                                by <?= htmlspecialchars($book['author']) ?>
                                            </p>
                                            <div class="small text-muted mb-3">
                                                <div><strong>ISBN:</strong> <?= htmlspecialchars($book['isbn']) ?></div>
                                                <div><strong>Available:</strong> <?= $book['available_copies'] ?>/<?= $book['copies'] ?></div>
                                            </div>
                                            
                                            <!-- Action Buttons -->
                                            <div class="d-grid gap-2">
                                                <button type="button" 
                                                        class="btn btn-outline-primary btn-sm" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#bookDetailsModal"
                                                        onclick="showBookDetails(<?= htmlspecialchars(json_encode($book)) ?>)">
                                                    <i class="fas fa-eye me-1"></i>
                                                    View Details
                                                </button>
                                                
                                                <?php if ($borrowed_loan): ?>
                                                    <span class="btn btn-secondary btn-sm disabled">
                                                        <i class="fas fa-check me-1"></i>
                                                        Already Borrowed
                                                    </span>
                                                <?php elseif ($book['available_copies'] > 0): ?>
                                                    <form method="POST" action="" class="d-inline">
                                                        <input type="hidden" name="action" value="borrow_book">
                                                        <input type="hidden" name="book_id" value="<?= $book['id'] ?>">
                                                        <button type="submit" class="btn btn-success btn-sm w-100">
                                                            <i class="fas fa-plus me-1"></i>
                                                            Borrow Book
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <span class="btn btn-danger btn-sm disabled">
                                                        <i class="fas fa-times me-1"></i>
                                                        Not Available
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <!-- Empty State -->
                        <div class="empty-state">
                            <i class="fas fa-search"></i>
                            <h4>No books found</h4>
                            <p>Try adjusting your search criteria or browse different categories.</p>
                            <a href="?page=browse" class="btn btn-primary">
                                <i class="fas fa-refresh me-1"></i>
                                Reset Search
                            </a>
                        </div>
                    <?php endif; ?>

                    <?php elseif ($current_page === 'borrowed'): ?>
                    
                    <!-- MY BORROWED BOOKS PAGE -->
                    <h2 class="page-title">My Borrowed Books</h2>

                    <?php if (!empty($my_borrowed_books)): ?>
                        <div class="row">
                            <?php foreach ($my_borrowed_books as $loan): ?>
                                <div class="col-12">
                                    <div class="loan-card">
                                        <div class="row align-items-center">
                                            <div class="col-auto">
                                                <div class="loan-book-cover">
                                                    <?php if (!empty($loan['cover_image']) && file_exists('../uploads/' . $loan['cover_image'])): ?>
                                                        <img src="../uploads/<?= htmlspecialchars($loan['cover_image']) ?>" 
                                                             alt="<?= htmlspecialchars($loan['title']) ?>">
                                                    <?php else: ?>
                                                        <div class="loan-book-placeholder">
                                                            <i class="fas fa-book"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <div class="col">
                                                <h6 class="mb-1"><?= htmlspecialchars($loan['title']) ?></h6>
                                                <p class="text-muted mb-1">by <?= htmlspecialchars($loan['author']) ?></p>
                                                <small class="text-muted">
                                                    <span class="me-3">
                                                        <strong>Borrowed:</strong> <?= date('M d, Y', strtotime($loan['loan_date'])) ?>
                                                    </span>
                                                    <span class="me-3">
                                                        <strong>Due:</strong> <?= date('M d, Y', strtotime($loan['due_date'])) ?>
                                                        <?php if (isset($loan['is_overdue'])): ?>
                                                            <span class="overdue-indicator ms-1">OVERDUE</span>
                                                        <?php endif; ?>
                                                    </span>
                                                </small>
                                            </div>
                                            <div class="col-auto">
                                                <form method="POST" action="">
                                                    <input type="hidden" name="action" value="return_book">
                                                    <input type="hidden" name="loan_id" value="<?= $loan['id'] ?>">
                                                    <button type="submit" class="btn btn-warning btn-sm">
                                                        <i class="fas fa-undo me-1"></i>
                                                        Return Book
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <!-- Empty State -->
                        <div class="empty-state">
                            <i class="fas fa-book"></i>
                            <h4>No borrowed books</h4>
                            <p>You haven't borrowed any books yet. Start exploring our collection!</p>
                            <a href="?page=browse" class="btn btn-primary">
                                <i class="fas fa-search me-1"></i>
                                Browse Books
                            </a>
                        </div>
                    <?php endif; ?>

                    <?php elseif ($current_page === 'profile'): ?>
                    
                    <!-- MY PROFILE PAGE -->
                    <h2 class="page-title">My Profile</h2>
                    
                    <div class="row">
                        <div class="col-md-8">
                            <div class="card">
                                <div class="card-body">
                                    <div class="row mb-3">
                                        <div class="col-sm-3">
                                            <strong>Full Name:</strong>
                                        </div>
                                        <div class="col-sm-9">
                                            <?= htmlspecialchars($_SESSION['student_name']) ?>
                                        </div>
                                    </div>
                                    <div class="row mb-3">
                                        <div class="col-sm-3">
                                            <strong>Student ID:</strong>
                                        </div>
                                        <div class="col-sm-9">
                                            <?= htmlspecialchars($_SESSION['student_id_number']) ?>
                                        </div>
                                    </div>
                                    <div class="row mb-3">
                                        <div class="col-sm-3">
                                            <strong>Email:</strong>
                                        </div>
                                        <div class="col-sm-9">
                                            <?= htmlspecialchars($_SESSION['student_email']) ?>
                                        </div>
                                    </div>
                                    <div class="row mb-3">
                                        <div class="col-sm-3">
                                            <strong>Books Borrowed:</strong>
                                        </div>
                                        <div class="col-sm-9">
                                            <?= count($my_borrowed_books) ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php endif; ?>
                </main>
            </div>
        </div>
    </div>

    <!-- BOOK DETAILS MODAL -->
    <div class="modal fade" id="bookDetailsModal" tabindex="-1" aria-labelledby="bookDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="bookDetailsModalLabel">
                        <i class="fas fa-book me-2"></i>
                        Book Details
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div id="modalBookCover" class="text-center mb-3">
                                <!-- Book cover will be inserted here -->
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div id="modalBookDetails">
                                <!-- Book details will be inserted here -->
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i>
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // BOOK DETAILS MODAL FUNCTION
        function showBookDetails(book) {
            // Update modal title
            document.getElementById('bookDetailsModalLabel').innerHTML = 
                '<i class="fas fa-book me-2"></i>' + book.title;
            
            // Update book cover
            const coverHtml = book.cover_image && book.cover_image !== '' ? 
                `<img src="../uploads/${book.cover_image}" class="img-fluid rounded" style="max-height: 300px;" alt="${book.title}">` :
                `<div class="bg-primary text-white rounded d-flex align-items-center justify-content-center" style="height: 300px; font-size: 4rem;">
                    <i class="fas fa-book"></i>
                </div>`;
            document.getElementById('modalBookCover').innerHTML = coverHtml;
            
            // Update book details
            const availability = book.available_copies > 0 ? 
                `<span class="badge bg-success">${book.available_copies} Available</span>` :
                `<span class="badge bg-danger">Out of Stock</span>`;
                
            const detailsHtml = `
                <h4 class="mb-3">${book.title}</h4>
                <div class="row mb-2">
                    <div class="col-sm-4"><strong>Author:</strong></div>
                    <div class="col-sm-8">${book.author}</div>
                </div>
                <div class="row mb-2">
                    <div class="col-sm-4"><strong>Category:</strong></div>
                    <div class="col-sm-8">
                        <span class="badge bg-primary">${book.category}</span>
                    </div>
                </div>
                <div class="row mb-2">
                    <div class="col-sm-4"><strong>ISBN:</strong></div>
                    <div class="col-sm-8">${book.isbn || 'N/A'}</div>
                </div>
                <div class="row mb-2">
                    <div class="col-sm-4"><strong>Publisher:</strong></div>
                    <div class="col-sm-8">${book.publisher || 'N/A'}</div>
                </div>
                <div class="row mb-2">
                    <div class="col-sm-4"><strong>Year:</strong></div>
                    <div class="col-sm-8">${book.publication_year || 'N/A'}</div>
                </div>
                <div class="row mb-2">
                    <div class="col-sm-4"><strong>Total Copies:</strong></div>
                    <div class="col-sm-8">${book.copies}</div>
                </div>
                <div class="row mb-3">
                    <div class="col-sm-4"><strong>Availability:</strong></div>
                    <div class="col-sm-8">${availability}</div>
                </div>
                ${book.description ? `
                <div class="row">
                    <div class="col-12">
                        <strong>Description:</strong>
                        <p class="mt-2 text-muted">${book.description}</p>
                    </div>
                </div>
                ` : ''}
            `;
            document.getElementById('modalBookDetails').innerHTML = detailsHtml;
        }

        // AUTO-DISMISS ALERTS
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);

        // SEARCH FORM ENHANCEMENT
        document.addEventListener('DOMContentLoaded', function() {
            const searchForm = document.querySelector('form');
            if (searchForm) {
                searchForm.addEventListener('submit', function(e) {
                    const searchInput = this.querySelector('input[name="search"]');
                    const categorySelect = this.querySelector('select[name="category"]');
                    
                    if (!searchInput.value.trim() && !categorySelect.value) {
                        e.preventDefault();
                        alert('Please enter a search term or select a category.');
                        return false;
                    }
                });
            }

            // Add loading state to borrow buttons
            const borrowForms = document.querySelectorAll('form[method="POST"]');
            borrowForms.forEach(function(form) {
                form.addEventListener('submit', function() {
                    const submitBtn = this.querySelector('button[type="submit"]');
                    if (submitBtn) {
                        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Processing...';
                        submitBtn.disabled = true;
                    }
                });
            });
        });
    </script>
</body>
</html>