<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../src/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit();
}

$user_id = $_SESSION['user_id'];
$isLoggedIn = isset($_SESSION['user_id']) && isset($_SESSION['role']);
$isAdmin = $isLoggedIn && isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
$userName = $isLoggedIn && isset($_SESSION['name']) ? $_SESSION['name'] : '';

// Get book id from URL
$book_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$book_id) {
    header('Location: front.php');
    exit;
}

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

// Initialize variables
$book = null;
$success_message = '';
$error_message = '';
$loan_days = 14; // Default loan period in days

try {
    $dsn = "mysql:host={$config['host']};dbname={$config['dbname']};charset={$config['charset']}";
    $pdo = new PDO($dsn, $config['username'], $config['password'], $config['options']);
    
    // Get book details
    $stmt = $pdo->prepare("SELECT * FROM books WHERE id = ?");
    $stmt->execute([$book_id]);
    $book = $stmt->fetch();
    
    if (!$book) {
        $error_message = "Book not found";
    } elseif (($book['available_copies'] ?? 0) <= 0) {
        $error_message = "This book is currently unavailable for borrowing";
    } else {
        // Check if user already has this book borrowed
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM book_loans 
            WHERE member_id = ? AND book_id = ? AND return_date IS NULL
        ");
        $stmt->execute([$user_id, $book_id]);
        $already_borrowed = $stmt->fetchColumn() > 0;
        
        if ($already_borrowed) {
            $error_message = "You have already borrowed this book and not returned it yet";
        } else {
            // Process borrowing
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_borrow'])) {
                try {
                    // Start transaction
                    $pdo->beginTransaction();
                    
                    // Calculate due date
                    $due_date = date('Y-m-d', strtotime("+{$loan_days} days"));
                    
                    // Insert loan record
                    $stmt = $pdo->prepare("
                        INSERT INTO book_loans (book_id, member_id, borrow_date, due_date) 
                        VALUES (?, ?, CURRENT_DATE(), ?)
                    ");
                    $stmt->execute([$book_id, $user_id, $due_date]);
                    
                    // Update available copies
                    $stmt = $pdo->prepare("
                        UPDATE books 
                        SET available_copies = available_copies - 1 
                        WHERE id = ? AND available_copies > 0
                    ");
                    $stmt->execute([$book_id]);
                    
                    // Commit transaction
                    $pdo->commit();
                    
                    $success_message = "You have successfully borrowed \"" . htmlspecialchars($book['title']) . "\"";
                    
                    // Refresh book data
                    $stmt = $pdo->prepare("SELECT * FROM books WHERE id = ?");
                    $stmt->execute([$book_id]);
                    $book = $stmt->fetch();
                    
                } catch (PDOException $e) {
                    // Rollback transaction on error
                    $pdo->rollBack();
                    $error_message = "Failed to process borrowing: " . $e->getMessage();
                }
            }
        }
    }
    
} catch(PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Borrow Book - Digital Library</title>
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
            max-width: 800px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }

        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px 30px;
        }

        .card-title {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .card-subtitle {
            opacity: 0.8;
            font-size: 1.05rem;
        }

        .card-body {
            padding: 30px;
        }

        /* Alert messages */
        .alert {
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .alert i {
            font-size: 1.5rem;
        }

        .alert-success {
            background-color: #d1fae5;
            color: #065f46;
        }

        .alert-danger {
            background-color: #fee2e2;
            color: #991b1b;
        }

        /* Book preview */
        .book-preview {
            display: grid;
            grid-template-columns: 120px 1fr;
            gap: 25px;
            margin-bottom: 30px;
            padding-bottom: 25px;
            border-bottom: 1px solid #f3f4f6;
        }

        .book-preview-cover {
            width: 120px;
            height: 180px;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .book-preview-cover img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .book-preview-placeholder {
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2rem;
        }

        .book-preview-info h3 {
            font-size: 1.4rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 8px;
        }

        .book-preview-author {
            color: #6b7280;
            margin-bottom: 12px;
        }

        .book-preview-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 5px;
        }

        .book-preview-meta-item {
            font-size: 0.9rem;
            color: #6b7280;
        }

        .book-preview-meta-item i {
            color: #667eea;
            margin-right: 5px;
        }

        /* Loan Details */
        .loan-details {
            margin-bottom: 30px;
        }

        .loan-details h4 {
            font-size: 1.2rem;
            color: #1f2937;
            margin-bottom: 15px;
        }

        .loan-info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .loan-info-item {
            background-color: #f9fafb;
            padding: 15px;
            border-radius: 10px;
        }

        .loan-info-label {
            font-size: 0.85rem;
            color: #6b7280;
            margin-bottom: 5px;
        }

        .loan-info-value {
            font-size: 1.1rem;
            font-weight: 600;
            color: #1f2937;
        }

        .loan-info-value.highlight {
            color: #667eea;
        }

        /* Form */
        .borrow-form {
            margin-top: 30px;
        }

        .form-note {
            background-color: #eff6ff;
            color: #1e40af;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 25px;
            font-size: 0.95rem;
            line-height: 1.5;
        }

        .form-note i {
            margin-right: 10px;
        }

        .btn-container {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }

        .btn {
            padding: 12px 24px;
            border-radius: 10px;
            font-weight: 600;
            text-align: center;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.3s ease;
            cursor: pointer;
            border: none;
            font-family: inherit;
            font-size: 1rem;
        }

        .btn-primary {
            background-color: #10b981;
            color: white;
        }

        .btn-primary:hover {
            background-color: #059669;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.2);
        }

        .btn-secondary {
            background-color: #e5e7eb;
            color: #4b5563;
        }

        .btn-secondary:hover {
            background-color: #d1d5db;
            transform: translateY(-2px);
        }

        /* Success state */
        .success-state {
            text-align: center;
            padding: 40px 20px;
        }

        .success-state i {
            font-size: 5rem;
            color: #10b981;
            margin-bottom: 20px;
        }

        .success-state h3 {
            font-size: 1.8rem;
            color: #1f2937;
            margin-bottom: 15px;
        }

        .success-state p {
            color: #6b7280;
            margin-bottom: 30px;
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
        }

        /* Mobile menu */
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

            .nav-menu {
                display: none;
                flex-direction: column;
                position: absolute;
                top: 60px;
                left: 0;
                right: 0;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                padding: 20px;
                z-index: 100;
            }

            .nav-menu.active {
                display: flex;
            }

            .nav-link {
                width: 100%;
                padding: 12px 20px;
            }

            .book-preview {
                grid-template-columns: 1fr;
                text-align: center;
            }

            .book-preview-cover {
                margin: 0 auto;
            }

            .book-preview-meta {
                justify-content: center;
            }

            .btn-container {
                flex-direction: column;
            }

            .btn {
                width: 100%;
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
                    <li><a href="userprofile.php" class="nav-link">My Profile</a></li>
                    
                    <?php if($isAdmin): ?>
                        <li><a href="../src/dashboard.php" class="nav-link">Admin Panel</a></li>
                    <?php endif; ?>
                    
                    <li><a href="../src/logout.php" class="nav-link">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h1 class="card-title">Borrow Book</h1>
                <p class="card-subtitle">Complete the borrowing process</p>
            </div>
            
            <div class="card-body">
                <?php if(!empty($error_message)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i>
                        <div>
                            <strong>Error:</strong> <?= htmlspecialchars($error_message) ?>
                            <p>Please go back and try again or contact library staff for assistance.</p>
                        </div>
                    </div>
                    
                    <div class="btn-container">
                        <a href="front.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Return to Library
                        </a>
                        <a href="view-book.php?id=<?= htmlspecialchars($book_id) ?>" class="btn btn-secondary">
                            <i class="fas fa-book"></i> View Book Details
                        </a>
                    </div>
                <?php elseif(!empty($success_message)): ?>
                    <div class="success-state">
                        <i class="fas fa-check-circle"></i>
                        <h3>Book Borrowed Successfully!</h3>
                        <p><?= htmlspecialchars($success_message) ?></p>
                        <p>The book will be due on <strong><?= date('F j, Y', strtotime("+{$loan_days} days")) ?></strong>. Please return it on time to avoid late fees.</p>
                        
                        <div class="btn-container" style="justify-content: center;">
                            <a href="my-books.php" class="btn btn-primary">
                                <i class="fas fa-books"></i> View My Books
                            </a>
                            <a href="front.php" class="btn btn-secondary">
                                <i class="fas fa-home"></i> Return to Library
                            </a>
                        </div>
                    </div>
                <?php elseif($book): ?>
                    <!-- Book Preview -->
                    <div class="book-preview">
                        <div class="book-preview-cover">
                            <?php if (!empty($book['cover_image']) && file_exists('../uploads/' . $book['cover_image'])): ?>
                                <img src="../uploads/<?= htmlspecialchars($book['cover_image']) ?>" alt="<?= htmlspecialchars($book['title']) ?>">
                            <?php else: ?>
                                <div class="book-preview-placeholder">
                                    <i class="fas fa-book"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="book-preview-info">
                            <h3><?= htmlspecialchars($book['title']) ?></h3>
                            <p class="book-preview-author">by <?= htmlspecialchars($book['author'] ?? 'Unknown') ?></p>
                            
                            <div class="book-preview-meta">
                                <div class="book-preview-meta-item">
                                    <i class="fas fa-layer-group"></i>
                                    <?= htmlspecialchars($book['category'] ?? 'Uncategorized') ?>
                                </div>
                                
                                <?php if(!empty($book['publication_year'])): ?>
                                <div class="book-preview-meta-item">
                                    <i class="fas fa-calendar-alt"></i>
                                    <?= htmlspecialchars($book['publication_year']) ?>
                                </div>
                                <?php endif; ?>
                                
                                <div class="book-preview-meta-item">
                                    <i class="fas fa-book-open"></i>
                                    <?= ($book['available_copies'] ?? 0) ?> of <?= ($book['total_copies'] ?? 0) ?> available
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Loan Details -->
                    <div class="loan-details">
                        <h4>Loan Information</h4>
                        
                        <div class="loan-info-grid">
                            <div class="loan-info-item">
                                <div class="loan-info-label">Borrow Date</div>
                                <div class="loan-info-value"><?= date('F j, Y') ?></div>
                            </div>
                            
                            <div class="loan-info-item">
                                <div class="loan-info-label">Due Date</div>
                                <div class="loan-info-value highlight"><?= date('F j, Y', strtotime("+{$loan_days} days")) ?></div>
                            </div>
                            
                            <div class="loan-info-item">
                                <div class="loan-info-label">Loan Period</div>
                                <div class="loan-info-value"><?= $loan_days ?> days</div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Borrow Form -->
                    <div class="borrow-form">
                        <div class="form-note">
                            <i class="fas fa-info-circle"></i>
                            By borrowing this book, you agree to return it by the due date. Late returns may result in fines or restrictions on borrowing privileges.
                        </div>
                        
                        <form method="POST">
                            <div class="btn-container">
                                <a href="view-book.php?id=<?= htmlspecialchars($book_id) ?>" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i> Cancel
                                </a>
                                <button type="submit" name="confirm_borrow" class="btn btn-primary">
                                    <i class="fas fa-check-circle"></i> Confirm Borrowing
                                </button>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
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
        });
    </script>
</body>
</html>