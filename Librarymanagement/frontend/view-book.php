<?php

session_start();

// Check if user is logged in - with proper initialization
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

// Initialize book data
$book = null;
$related_books = [];
$error_message = '';

try {
    $dsn = "mysql:host={$config['host']};dbname={$config['dbname']};charset={$config['charset']}";
    $pdo = new PDO($dsn, $config['username'], $config['password'], $config['options']);
    
    // Get book details
    $stmt = $pdo->prepare("SELECT * FROM books WHERE id = ?");
    $stmt->execute([$book_id]);
    $book = $stmt->fetch();
    
    if (!$book) {
        $error_message = "Book not found";
    } else {
        // Get related books from the same category
        $stmt = $pdo->prepare("
            SELECT * FROM books 
            WHERE category = ? AND id != ? 
            ORDER BY RAND() 
            LIMIT 4
        ");
        $stmt->execute([$book['category'] ?? '', $book_id]);
        $related_books = $stmt->fetchAll();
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
    <title><?= $book ? htmlspecialchars($book['title']) : 'Book Details' ?> - Digital Library</title>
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

        /* Main content */
        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .book-detail {
            background: white;
            border-radius: 20px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            margin-bottom: 40px;
        }

        .book-header {
            padding: 40px;
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 40px;
        }

        @media (max-width: 768px) {
            .book-header {
                grid-template-columns: 1fr;
                padding: 20px;
            }
        }

        .book-cover {
            width: 100%;
            height: 400px;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .book-cover img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .book-cover-placeholder {
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 4rem;
        }

        .book-info {
            display: flex;
            flex-direction: column;
        }

        .book-category {
            color: #667eea;
            font-size: 0.9rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 10px;
        }

        .book-title {
            font-size: 2.5rem;
            font-weight: 800;
            color: #1f2937;
            margin-bottom: 10px;
            line-height: 1.2;
        }

        .book-author {
            font-size: 1.2rem;
            color: #6b7280;
            margin-bottom: 20px;
        }

        .book-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 20px;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #6b7280;
            font-size: 0.95rem;
        }

        .meta-item i {
            color: #667eea;
            font-size: 1.1rem;
        }

        .availability-badge {
            display: inline-block;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 20px;
        }

        .available {
            background: #d1fae5;
            color: #065f46;
        }

        .limited {
            background: #fef3c7;
            color: #92400e;
        }

        .unavailable {
            background: #fee2e2;
            color: #991b1b;
        }

        .book-actions {
            display: flex;
            gap: 15px;
            margin-top: auto;
        }

        .book-btn {
            padding: 12px 24px;
            border-radius: 10px;
            font-weight: 600;
            text-align: center;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.3s ease;
            cursor: pointer;
            border: none;
        }

        .borrow-btn {
            background-color: #10b981;
            color: white;
        }

        .borrow-btn:hover {
            background-color: #059669;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.2);
        }

        .borrow-btn.disabled {
            background-color: #9ca3af;
            cursor: not-allowed;
        }

        .borrow-btn.disabled:hover {
            transform: none;
            box-shadow: none;
        }

        .back-btn {
            background-color: #e0e7ff;
            color: #4f46e5;
        }

        .back-btn:hover {
            background-color: #c7d2fe;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.2);
        }

        .login-to-borrow {
            background-color: #f59e0b;
            color: white;
        }

        .login-to-borrow:hover {
            background-color: #d97706;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(245, 158, 11, 0.2);
        }

        /* Book Content */
        .book-content {
            padding: 40px;
            border-top: 1px solid #f3f4f6;
        }

        .content-tabs {
            display: flex;
            border-bottom: 1px solid #f3f4f6;
            margin-bottom: 30px;
        }

        .tab {
            padding: 15px 30px;
            cursor: pointer;
            font-weight: 600;
            color: #6b7280;
            position: relative;
            transition: all 0.3s ease;
        }

        .tab.active {
            color: #667eea;
        }

        .tab.active::after {
            content: '';
            position: absolute;
            bottom: -1px;
            left: 0;
            width: 100%;
            height: 3px;
            background: #667eea;
            border-radius: 3px 3px 0 0;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .book-description {
            font-size: 1.05rem;
            color: #4b5563;
            line-height: 1.7;
            margin-bottom: 30px;
        }

        .book-details-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .detail-item {
            padding: 15px 0;
            border-bottom: 1px solid #f3f4f6;
        }

        .detail-label {
            font-size: 0.9rem;
            color: #6b7280;
            margin-bottom: 5px;
        }

        .detail-value {
            font-size: 1.05rem;
            color: #1f2937;
            font-weight: 500;
        }

        /* Related Books */
        .related-books {
            margin-top: 60px;
        }

        .section-title {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 30px;
            color: #1f2937;
        }

        .books-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 30px;
        }

        .book-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .book-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.15);
        }

        .card-cover {
            width: 100%;
            height: 200px;
            position: relative;
            overflow: hidden;
        }

        .card-cover img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .book-card:hover .card-cover img {
            transform: scale(1.05);
        }

        .card-cover-placeholder {
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
        }

        .card-info {
            padding: 20px;
        }

        .card-title {
            font-size: 1.15rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 5px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .card-author {
            color: #6b7280;
            font-size: 0.9rem;
            margin-bottom: 15px;
        }

        .card-btn {
            display: block;
            text-align: center;
            padding: 10px;
            background: #e0e7ff;
            color: #4f46e5;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .card-btn:hover {
            background: #c7d2fe;
            transform: translateY(-2px);
        }

        /* Error State */
        .error-state {
            text-align: center;
            padding: 60px 20px;
            margin: 40px 0;
            background: white;
            border-radius: 20px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }

        .error-state i {
            font-size: 4rem;
            color: #f87171;
            margin-bottom: 20px;
        }

        .error-state h2 {
            font-size: 1.8rem;
            color: #1f2937;
            margin-bottom: 10px;
        }

        .error-state p {
            color: #6b7280;
            max-width: 500px;
            margin: 0 auto 20px;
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

            .book-actions {
                flex-direction: column;
            }

            .book-btn {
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
                    
                    <?php if($isLoggedIn): ?>
                        <li><a href="my-books.php" class="nav-link">My Books</a></li>
                        <li><a href="userprofile.php" class="nav-link">My Profile</a></li>
                        
                        <?php if($isAdmin): ?>
                            <li><a href="../src/dashboard.php" class="nav-link">Admin Panel</a></li>
                        <?php endif; ?>
                        
                        <li><a href="../src/logout.php" class="nav-link">Logout</a></li>
                    <?php else: ?>
                        <li><a href="../src/login.php" class="nav-link">Login</a></li>
                        <li><a href="../src/register.php" class="nav-link">Register</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <div class="container">
        <?php if(!empty($error_message)): ?>
            <div class="error-state">
                <i class="fas fa-exclamation-circle"></i>
                <h2>Book Not Found</h2>
                <p><?= htmlspecialchars($error_message) ?></p>
                <a href="front.php" class="book-btn back-btn">
                    <i class="fas fa-arrow-left"></i> Return to Library
                </a>
            </div>
        <?php elseif($book): ?>
            <div class="book-detail">
                <!-- Book Header -->
                <div class="book-header">
                    <div class="book-cover">
                        <?php if (!empty($book['cover_image']) && file_exists('../uploads/' . $book['cover_image'])): ?>
                            <img src="../uploads/<?= htmlspecialchars($book['cover_image']) ?>" alt="<?= htmlspecialchars($book['title']) ?>">
                        <?php else: ?>
                            <div class="book-cover-placeholder">
                                <i class="fas fa-book"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="book-info">
                        <div class="book-category"><?= htmlspecialchars($book['category'] ?? 'Uncategorized') ?></div>
                        <h1 class="book-title"><?= htmlspecialchars($book['title']) ?></h1>
                        <p class="book-author">by <?= htmlspecialchars($book['author'] ?? 'Unknown') ?></p>
                        
                        <div class="book-meta">
                            <?php if(!empty($book['publication_year'])): ?>
                            <div class="meta-item">
                                <i class="fas fa-calendar-alt"></i>
                                <span>Published: <?= htmlspecialchars($book['publication_year']) ?></span>
                            </div>
                            <?php endif; ?>
                            
                            <?php if(!empty($book['publisher'])): ?>
                            <div class="meta-item">
                                <i class="fas fa-building"></i>
                                <span>Publisher: <?= htmlspecialchars($book['publisher']) ?></span>
                            </div>
                            <?php endif; ?>
                            
                            <?php if(!empty($book['isbn'])): ?>
                            <div class="meta-item">
                                <i class="fas fa-barcode"></i>
                                <span>ISBN: <?= htmlspecialchars($book['isbn']) ?></span>
                            </div>
                            <?php endif; ?>
                            
                            <div class="meta-item">
                                <i class="fas fa-book-open"></i>
                                <span>Total Copies: <?= (int)($book['total_copies'] ?? 0) ?></span>
                            </div>
                        </div>
                        
                        <span class="availability-badge <?= 
                            ($book['available_copies'] ?? 0) == 0 ? 'unavailable' : 
                            (($book['available_copies'] ?? 0) <= 2 ? 'limited' : 'available') 
                        ?>">
                            <?php if(($book['available_copies'] ?? 0) > 0): ?>
                                <i class="fas fa-check-circle"></i> 
                                <?= ($book['available_copies'] ?? 0) ?> cop<?= ($book['available_copies'] ?? 0) > 1 ? 'ies' : 'y' ?> available
                            <?php else: ?>
                                <i class="fas fa-times-circle"></i> Currently unavailable
                            <?php endif; ?>
                        </span>
                        
                        <div class="book-actions">
                            <a href="front.php" class="book-btn back-btn">
                                <i class="fas fa-arrow-left"></i> Back to Library
                            </a>
                            
                            <?php if($isLoggedIn && ($book['available_copies'] ?? 0) > 0): ?>
                                <a href="borrow-book.php?id=<?= htmlspecialchars($book['id']) ?>" class="book-btn borrow-btn">
                                    <i class="fas fa-bookmark"></i> Borrow This Book
                                </a>
                            <?php elseif($isLoggedIn): ?>
                                <button class="book-btn borrow-btn disabled" disabled>
                                    <i class="fas fa-times-circle"></i> Currently Unavailable
                                </button>
                            <?php else: ?>
                                <a href="../src/login.php?redirect=view-book.php?id=<?= htmlspecialchars($book['id']) ?>" class="book-btn login-to-borrow">
                                    <i class="fas fa-sign-in-alt"></i> Login to Borrow
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Book Content -->
                <div class="book-content">
                    <div class="content-tabs">
                        <div class="tab active" data-tab="description">Description</div>
                        <div class="tab" data-tab="details">Book Details</div>
                    </div>
                    
                    <div class="tab-content active" id="description">
                        <?php if(!empty($book['description'])): ?>
                            <div class="book-description"><?= nl2br(htmlspecialchars($book['description'])) ?></div>
                        <?php else: ?>
                            <div class="book-description">No description available for this book.</div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="tab-content" id="details">
                        <div class="book-details-list">
                            <div class="detail-item">
                                <div class="detail-label">Title</div>
                                <div class="detail-value"><?= htmlspecialchars($book['title']) ?></div>
                            </div>
                            
                            <div class="detail-item">
                                <div class="detail-label">Author</div>
                                <div class="detail-value"><?= htmlspecialchars($book['author'] ?? 'Unknown') ?></div>
                            </div>
                            
                            <div class="detail-item">
                                <div class="detail-label">Category</div>
                                <div class="detail-value"><?= htmlspecialchars($book['category'] ?? 'Uncategorized') ?></div>
                            </div>
                            
                            <?php if(!empty($book['publication_year'])): ?>
                            <div class="detail-item">
                                <div class="detail-label">Publication Year</div>
                                <div class="detail-value"><?= htmlspecialchars($book['publication_year']) ?></div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if(!empty($book['publisher'])): ?>
                            <div class="detail-item">
                                <div class="detail-label">Publisher</div>
                                <div class="detail-value"><?= htmlspecialchars($book['publisher']) ?></div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if(!empty($book['isbn'])): ?>
                            <div class="detail-item">
                                <div class="detail-label">ISBN</div>
                                <div class="detail-value"><?= htmlspecialchars($book['isbn']) ?></div>
                            </div>
                            <?php endif; ?>
                            
                            <div class="detail-item">
                                <div class="detail-label">Total Copies</div>
                                <div class="detail-value"><?= (int)($book['total_copies'] ?? 0) ?></div>
                            </div>
                            
                            <div class="detail-item">
                                <div class="detail-label">Available Copies</div>
                                <div class="detail-value"><?= (int)($book['available_copies'] ?? 0) ?></div>
                            </div>
                            
                            <div class="detail-item">
                                <div class="detail-label">Added On</div>
                                <div class="detail-value">
                                    <?= !empty($book['created_at']) ? date('F j, Y', strtotime($book['created_at'])) : 'Unknown' ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Related Books -->
            <?php if(!empty($related_books)): ?>
            <div class="related-books">
                <h2 class="section-title">You May Also Like</h2>
                
                <div class="books-grid">
                    <?php foreach($related_books as $related_book): ?>
                        <div class="book-card">
                            <div class="card-cover">
                                <?php if (!empty($related_book['cover_image']) && file_exists('../uploads/' . $related_book['cover_image'])): ?>
                                    <img src="../uploads/<?= htmlspecialchars($related_book['cover_image']) ?>" alt="<?= htmlspecialchars($related_book['title']) ?>">
                                <?php else: ?>
                                    <div class="card-cover-placeholder">
                                        <i class="fas fa-book"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="card-info">
                                <h3 class="card-title"><?= htmlspecialchars($related_book['title']) ?></h3>
                                <p class="card-author">by <?= htmlspecialchars($related_book['author'] ?? 'Unknown') ?></p>
                                <a href="view-book.php?id=<?= htmlspecialchars($related_book['id']) ?>" class="card-btn">View Details</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
        <?php endif; ?>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Mobile menu toggle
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
            
            // Tab functionality
            const tabs = document.querySelectorAll('.tab');
            const tabContents = document.querySelectorAll('.tab-content');
            
            tabs.forEach(tab => {
                tab.addEventListener('click', () => {
                    const target = tab.getAttribute('data-tab');
                    
                    // Remove active class from all tabs and contents
                    tabs.forEach(t => t.classList.remove('active'));
                    tabContents.forEach(c => c.classList.remove('active'));
                    
                    // Add active class to clicked tab and corresponding content
                    tab.classList.add('active');
                    document.getElementById(target).classList.add('active');
                });
            });
        });
    </script>
</body>
</html>