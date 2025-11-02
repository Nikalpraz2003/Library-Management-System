<?php
// filepath: c:\xampp2\htdocs\Librarymanagement\frontend\front.php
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
$featured_books = [];
$recent_books = [];
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? trim($_GET['category']) : '';

try {
    $dsn = "mysql:host={$config['host']};dbname={$config['dbname']};charset={$config['charset']}";
    $pdo = new PDO($dsn, $config['username'], $config['password'], $config['options']);
    
    // Get all categories
    $stmt = $pdo->query("SELECT DISTINCT category FROM books WHERE category IS NOT NULL AND category != '' ORDER BY category");
    $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Get featured books (books with covers and good availability)
    $stmt = $pdo->query("SELECT * FROM books WHERE cover_image IS NOT NULL AND available_copies > 0 ORDER BY created_at DESC LIMIT 6");
    $featured_books = $stmt->fetchAll();
    
    // Get recent books
    $stmt = $pdo->query("SELECT * FROM books ORDER BY created_at DESC LIMIT 8");
    $recent_books = $stmt->fetchAll();
    
    // Search functionality
    if ($search || $category_filter) {
        $sql = "SELECT * FROM books WHERE 1=1";
        $params = [];
        
        if ($search) {
            $sql .= " AND (title LIKE ? OR author LIKE ? OR description LIKE ?)";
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
    }
    
} catch(PDOException $e) {
    $error_message = "Database connection failed: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Digital Library - Discover Amazing Books</title>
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
        }

        .nav-menu {
            display: flex;
            list-style: none;
            gap: 2rem;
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

        .admin-link {
            background: rgba(255, 255, 255, 0.2);
            border: 2px solid rgba(255, 255, 255, 0.3);
        }

        .admin-link:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        /* Hero Section */
        .hero {
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
            padding: 80px 0;
            text-align: center;
        }

        .hero-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .hero h1 {
            font-size: 3.5rem;
            font-weight: 800;
            margin-bottom: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .hero p {
            font-size: 1.25rem;
            color: #6b7280;
            margin-bottom: 40px;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }

        /* Search Section */
        .search-section {
            background: white;
            padding: 40px 0;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .search-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .search-form {
            display: grid;
            grid-template-columns: 2fr 1fr auto;
            gap: 16px;
            max-width: 800px;
            margin: 0 auto;
        }

        .form-group {
            position: relative;
        }

        .form-control {
            width: 100%;
            padding: 16px 20px;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: white;
        }

        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .search-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 16px 32px;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .search-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.25);
        }

        /* Stats Section */
        .stats-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 60px 0;
        }

        .stats-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 40px;
            text-align: center;
        }

        .stat-item {
            padding: 20px;
        }

        .stat-number {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 8px;
            display: block;
        }

        .stat-label {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        /* Books Section */
        .books-section {
            padding: 80px 0;
        }

        .section-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .section-title {
            font-size: 2.5rem;
            font-weight: 700;
            text-align: center;
            margin-bottom: 20px;
            color: #374151;
        }

        .section-subtitle {
            text-align: center;
            color: #6b7280;
            font-size: 1.1rem;
            margin-bottom: 60px;
        }

        .books-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 30px;
            margin-bottom: 40px;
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

        .book-cover {
            width: 100%;
            height: 250px;
            position: relative;
            overflow: hidden;
        }

        .book-cover img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .book-card:hover .book-cover img {
            transform: scale(1.05);
        }

        .book-cover-placeholder {
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
        }

        .book-info {
            padding: 24px;
        }

        .book-category {
            color: #667eea;
            font-size: 0.85rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }

        .book-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: #374151;
            margin-bottom: 8px;
            line-height: 1.3;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .book-author {
            color: #6b7280;
            font-weight: 500;
            margin-bottom: 12px;
        }

        .book-description {
            color: #6b7280;
            font-size: 0.9rem;
            line-height: 1.5;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
            margin-bottom: 16px;
        }

        .book-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 16px;
            border-top: 1px solid #f3f4f6;
        }

        .book-year {
            color: #6b7280;
            font-size: 0.85rem;
        }

        .availability-badge {
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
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

        /* Categories Section */
        .categories-section {
            background: white;
            padding: 80px 0;
        }

        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .category-card {
            background: linear-gradient(135deg, #f8fafc 0%, #e5e7eb 100%);
            padding: 30px 20px;
            border-radius: 16px;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
            border: 2px solid transparent;
        }

        .category-card:hover {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            transform: translateY(-4px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.25);
        }

        .category-icon {
            font-size: 2.5rem;
            margin-bottom: 16px;
            opacity: 0.8;
        }

        .category-name {
            font-size: 1.1rem;
            font-weight: 600;
        }

        /* Footer */
        .footer {
            background: #1f2937;
            color: white;
            padding: 60px 0 30px;
        }

        .footer-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
            margin-bottom: 40px;
        }

        .footer-section h3 {
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 20px;
            color: #f9fafb;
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
            transition: color 0.3s ease;
        }

        .footer-links a:hover {
            color: #667eea;
        }

        .footer-bottom {
            text-align: center;
            padding-top: 30px;
            border-top: 1px solid #374151;
            color: #9ca3af;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .nav-menu {
                display: none;
            }

            .hero h1 {
                font-size: 2.5rem;
            }

            .search-form {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .books-grid {
                grid-template-columns: 1fr;
            }

            .categories-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        /* Loading Animation */
        .loading {
            text-align: center;
            padding: 60px 20px;
            color: #6b7280;
        }

        .loading i {
            font-size: 3rem;
            margin-bottom: 20px;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Search Results */
        .search-results {
            background: white;
            padding: 40px 0;
        }

        .results-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .results-count {
            color: #6b7280;
            font-size: 1.1rem;
        }

        .clear-search {
            background: #f59e0b;
            color: white;
            padding: 8px 16px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .clear-search:hover {
            background: #d97706;
            transform: translateY(-2px);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 80px 20px;
            color: #6b7280;
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        .empty-state h3 {
            font-size: 1.5rem;
            margin-bottom: 12px;
            color: #374151;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="nav-container">
            <div class="logo">
                <i class="fas fa-book-reader"></i>
                Digital Library
            </div>
            <nav>
                <ul class="nav-menu">
                    <li><a href="#" class="nav-link">Home</a></li>
                    <li><a href="#books" class="nav-link">Books</a></li>
                    <li><a href="#categories" class="nav-link">Categories</a></li>
                    <li><a href="#about" class="nav-link">About</a></li>
                    <li><a href="../src/books.php" class="nav-link admin-link" target="_blank">
                        <i class="fas fa-cog"></i> Admin Panel
                    </a></li>
                </ul>
            </nav>
        </div>
    </header>

    <?php if (!$search && !$category_filter): ?>
    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-container">
            <h1>Discover Amazing Books</h1>
            <p>Explore our vast collection of books across different genres and categories. Find your next great read today!</p>
        </div>
    </section>

    <!-- Search Section -->
    <section class="search-section">
        <div class="search-container">
            <form method="GET" class="search-form">
                <div class="form-group">
                    <input type="text" name="search" class="form-control" 
                           placeholder="Search books by title, author, or description..." 
                           value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="form-group">
                    <select name="category" class="form-control">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= htmlspecialchars($cat) ?>" 
                                    <?= $category_filter === $cat ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="search-btn">
                    <i class="fas fa-search"></i>
                    Search
                </button>
            </form>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats-section">
        <div class="stats-container">
            <div class="stats-grid">
                <div class="stat-item">
                    <span class="stat-number"><?= count($recent_books) ?></span>
                    <span class="stat-label">Total Books</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number"><?= count($categories) ?></span>
                    <span class="stat-label">Categories</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number"><?= count($featured_books) ?></span>
                    <span class="stat-label">Featured Books</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number">24/7</span>
                    <span class="stat-label">Available</span>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Books -->
    <?php if (!empty($featured_books)): ?>
    <section class="books-section" id="books">
        <div class="section-container">
            <h2 class="section-title">Featured Books</h2>
            <p class="section-subtitle">Check out our handpicked selection of amazing books</p>
            
            <div class="books-grid">
                <?php foreach ($featured_books as $book): ?>
                    <div class="book-card">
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
                            <div class="book-category"><?= htmlspecialchars($book['category']) ?></div>
                            <h3 class="book-title"><?= htmlspecialchars($book['title']) ?></h3>
                            <p class="book-author">by <?= htmlspecialchars($book['author']) ?></p>
                            <?php if (!empty($book['description'])): ?>
                                <p class="book-description"><?= htmlspecialchars($book['description']) ?></p>
                            <?php endif; ?>
                            <div class="book-meta">
                                <span class="book-year">
                                    <?= $book['publication_year'] ? htmlspecialchars($book['publication_year']) : 'Year N/A' ?>
                                </span>
                                <span class="availability-badge <?= 
                                    $book['available_copies'] == 0 ? 'unavailable' : 
                                    ($book['available_copies'] <= 2 ? 'limited' : 'available') 
                                ?>">
                                    <?= $book['available_copies'] > 0 ? 'Available' : 'Out of Stock' ?>
                                </span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Recent Books -->
    <?php if (!empty($recent_books)): ?>
    <section class="books-section" style="background: white;">
        <div class="section-container">
            <h2 class="section-title">Recently Added</h2>
            <p class="section-subtitle">Discover the latest additions to our collection</p>
            
            <div class="books-grid">
                <?php foreach ($recent_books as $book): ?>
                    <div class="book-card">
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
                            <div class="book-category"><?= htmlspecialchars($book['category']) ?></div>
                            <h3 class="book-title"><?= htmlspecialchars($book['title']) ?></h3>
                            <p class="book-author">by <?= htmlspecialchars($book['author']) ?></p>
                            <?php if (!empty($book['description'])): ?>
                                <p class="book-description"><?= htmlspecialchars($book['description']) ?></p>
                            <?php endif; ?>
                            <div class="book-meta">
                                <span class="book-year">
                                    <?= $book['publication_year'] ? htmlspecialchars($book['publication_year']) : 'Year N/A' ?>
                                </span>
                                <span class="availability-badge <?= 
                                    $book['available_copies'] == 0 ? 'unavailable' : 
                                    ($book['available_copies'] <= 2 ? 'limited' : 'available') 
                                ?>">
                                    <?= $book['available_copies'] > 0 ? 'Available' : 'Out of Stock' ?>
                                </span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Categories Section -->
    <?php if (!empty($categories)): ?>
    <section class="categories-section" id="categories">
        <div class="section-container">
            <h2 class="section-title">Browse by Category</h2>
            <p class="section-subtitle">Explore books across different genres and topics</p>
            
            <div class="categories-grid">
                <?php 
                $category_icons = [
                    'Fiction' => 'fas fa-book-open',
                    'Non-Fiction' => 'fas fa-newspaper',
                    'Science' => 'fas fa-flask',
                    'Technology' => 'fas fa-laptop-code',
                    'History' => 'fas fa-landmark',
                    'Biography' => 'fas fa-user',
                    'Romance' => 'fas fa-heart',
                    'Mystery' => 'fas fa-search',
                    'Fantasy' => 'fas fa-magic',
                    'Self-Help' => 'fas fa-lightbulb'
                ];
                
                foreach ($categories as $category): 
                    $icon = $category_icons[$category] ?? 'fas fa-book';
                ?>
                    <a href="?category=<?= urlencode($category) ?>" class="category-card">
                        <div class="category-icon">
                            <i class="<?= $icon ?>"></i>
                        </div>
                        <div class="category-name"><?= htmlspecialchars($category) ?></div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php else: ?>
    <!-- Search Results -->
    <section class="search-results">
        <div class="section-container">
            <div class="results-header">
                <div class="results-count">
                    <?php if (!empty($books)): ?>
                        Found <?= count($books) ?> book<?= count($books) !== 1 ? 's' : '' ?>
                        <?php if ($search): ?>for "<?= htmlspecialchars($search) ?>"<?php endif; ?>
                        <?php if ($category_filter): ?>in <?= htmlspecialchars($category_filter) ?><?php endif; ?>
                    <?php else: ?>
                        No books found
                        <?php if ($search): ?>for "<?= htmlspecialchars($search) ?>"<?php endif; ?>
                        <?php if ($category_filter): ?>in <?= htmlspecialchars($category_filter) ?><?php endif; ?>
                    <?php endif; ?>
                </div>
                <a href="front.php" class="clear-search">
                    <i class="fas fa-times"></i> Clear Search
                </a>
            </div>

            <?php if (!empty($books)): ?>
                <div class="books-grid">
                    <?php foreach ($books as $book): ?>
                        <div class="book-card">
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
                                <div class="book-category"><?= htmlspecialchars($book['category']) ?></div>
                                <h3 class="book-title"><?= htmlspecialchars($book['title']) ?></h3>
                                <p class="book-author">by <?= htmlspecialchars($book['author']) ?></p>
                                <?php if (!empty($book['description'])): ?>
                                    <p class="book-description"><?= htmlspecialchars($book['description']) ?></p>
                                <?php endif; ?>
                                <div class="book-meta">
                                    <span class="book-year">
                                        <?= $book['publication_year'] ? htmlspecialchars($book['publication_year']) : 'Year N/A' ?>
                                    </span>
                                    <span class="availability-badge <?= 
                                        $book['available_copies'] == 0 ? 'unavailable' : 
                                        ($book['available_copies'] <= 2 ? 'limited' : 'available') 
                                    ?>">
                                        <?= $book['available_copies'] > 0 ? 'Available' : 'Out of Stock' ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-search"></i>
                    <h3>No books found</h3>
                    <p>Try adjusting your search criteria or browse our categories.</p>
                </div>
            <?php endif; ?>
        </div>
    </section>
    <?php endif; ?>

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
                        <li><a href="#">Browse Books</a></li>
                        <li><a href="#">Categories</a></li>
                        <li><a href="#">New Arrivals</a></li>
                        <li><a href="#">Popular Books</a></li>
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
                <p>&copy; 2024 Digital Library. All rights reserved. Made with <i class="fas fa-heart" style="color: #ef4444;"></i> for book lovers.</p>
            </div>
        </div>
    </footer>

    <script>
        // Smooth scrolling for navigation links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Auto-refresh featured books every 30 seconds (optional)
        setInterval(() => {
            // You can implement AJAX refresh here if needed
        }, 30000);

        // Search form enhancement
        const searchForm = document.querySelector('.search-form');
        if (searchForm) {
            searchForm.addEventListener('submit', function(e) {
                const searchInput = this.querySelector('input[name="search"]');
                const categorySelect = this.querySelector('select[name="category"]');
                
                if (!searchInput.value.trim() && !categorySelect.value) {
                    e.preventDefault();
                    alert('Please enter a search term or select a category.');
                    return;
                }
            });
        }

        // Book card hover effects
        document.querySelectorAll('.book-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-8px)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        });

        // Category card click tracking
        document.querySelectorAll('.category-card').forEach(card => {
            card.addEventListener('click', function() {
                console.log('Category clicked:', this.querySelector('.category-name').textContent);
            });
        });
    </script>
</body>
</html>