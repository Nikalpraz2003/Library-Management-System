<?php
session_start();

// CSRF token setup
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function validateCSRF() {
    return isset($_POST['csrf_token']) && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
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

$success_message = '';
$error_message = '';

try {
    $dsn = "mysql:host={$config['host']};dbname={$config['dbname']};charset={$config['charset']}";
    $pdo = new PDO($dsn, $config['username'], $config['password'], $config['options']);
    
    // Create members table if not exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS members (
        id INT AUTO_INCREMENT PRIMARY KEY,
        member_id VARCHAR(50) UNIQUE NOT NULL,
        name VARCHAR(255) NOT NULL,
        email VARCHAR(255) UNIQUE NOT NULL,
        phone VARCHAR(20),
        address TEXT,
        date_of_birth DATE,
        membership_type ENUM('student', 'teacher', 'general') DEFAULT 'general',
        status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
    
} catch (PDOException $e) {
    $error_message = "Database connection failed: " . $e->getMessage();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && validateCSRF() && $pdo) {
    try {
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $address = trim($_POST['address']);
        $date_of_birth = $_POST['date_of_birth'];
        $membership_type = $_POST['membership_type'];
        
        // Generate unique member ID
        $member_id = 'LIB' . date('Y') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
        
        // Check if member ID already exists (rare but possible)
        do {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM members WHERE member_id = ?");
            $stmt->execute([$member_id]);
            if ($stmt->fetchColumn() > 0) {
                $member_id = 'LIB' . date('Y') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
            }
        } while ($stmt->fetchColumn() > 0);
        
        // Insert new member
        $stmt = $pdo->prepare("INSERT INTO members (member_id, name, email, phone, address, date_of_birth, membership_type) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$member_id, $name, $email, $phone, $address, $date_of_birth, $membership_type]);
        
        $success_message = "Member '{$name}' added successfully! Member ID: {$member_id}";
        
    } catch (Exception $e) {
        $error_message = "Error adding member: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Member - Library Management System</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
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
            padding: 20px;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .header h1 {
            font-size: 2rem;
            margin-bottom: 10px;
        }
        
        .form-container {
            padding: 40px;
        }
        
        .alert {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
            font-size: 14px;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e5e9;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: #f8f9fa;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #667eea;
            background: white;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .form-control.error {
            border-color: #dc3545;
            background: #fff5f5;
        }
        
        .form-control.valid {
            border-color: #28a745;
            background: #f8fff9;
        }
        
        .error-message {
            color: #dc3545;
            font-size: 12px;
            margin-top: 5px;
            display: none;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
            justify-content: center;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }
        
        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }
        
        .back-btn {
            background: #6c757d;
            color: white;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }
        
        .back-btn:hover {
            background: #5a6268;
            transform: translateY(-1px);
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .container {
                margin: 10px;
            }
            
            .form-container {
                padding: 20px;
            }
        }
        
        .loading {
            display: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-user-plus"></i> Add New Member</h1>
            <p>Register a new library member</p>
        </div>
        
        <div class="form-container">
            <a href="members.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to Members
            </a>
            
            <?php if (!empty($success_message)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?= htmlspecialchars($success_message) ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($error_message)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?= htmlspecialchars($error_message) ?>
                </div>
            <?php endif; ?>
            
            <form id="memberForm" method="POST" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                
                <div class="form-group">
                    <label for="name"><i class="fas fa-user"></i> Full Name *</label>
                    <input type="text" id="name" name="name" class="form-control" required>
                    <div class="error-message" id="name-error"></div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="email"><i class="fas fa-envelope"></i> Email Address *</label>
                        <input type="email" id="email" name="email" class="form-control" required>
                        <div class="error-message" id="email-error"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone"><i class="fas fa-phone"></i> Phone Number</label>
                        <input type="tel" id="phone" name="phone" class="form-control">
                        <div class="error-message" id="phone-error"></div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="date_of_birth"><i class="fas fa-calendar"></i> Date of Birth</label>
                        <input type="date" id="date_of_birth" name="date_of_birth" class="form-control">
                        <div class="error-message" id="dob-error"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="membership_type"><i class="fas fa-id-card"></i> Membership Type *</label>
                        <select id="membership_type" name="membership_type" class="form-control" required>
                            <option value="">Select Type</option>
                            <option value="student">Student</option>
                            <option value="teacher">Teacher</option>
                            <option value="general">General</option>
                        </select>
                        <div class="error-message" id="membership-error"></div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="address"><i class="fas fa-map-marker-alt"></i> Address</label>
                    <textarea id="address" name="address" class="form-control" rows="3" placeholder="Enter full address"></textarea>
                    <div class="error-message" id="address-error"></div>
                </div>
                
                <button type="submit" class="btn" id="submitBtn">
                    <i class="fas fa-user-plus"></i>
                    <span class="btn-text">Add Member</span>
                    <span class="loading"><i class="fas fa-spinner fa-spin"></i> Adding...</span>
                </button>
            </form>
        </div>
    </div>

    <script>
        class FormValidator {
            constructor(formId) {
                this.form = document.getElementById(formId);
                this.submitBtn = document.getElementById('submitBtn');
                this.init();
            }
            
            init() {
                // Add event listeners
                this.form.addEventListener('submit', (e) => this.handleSubmit(e));
                
                // Real-time validation
                const inputs = this.form.querySelectorAll('.form-control');
                inputs.forEach(input => {
                    input.addEventListener('blur', () => this.validateField(input));
                    input.addEventListener('input', () => this.clearError(input));
                });
            }
            
            validateField(field) {
                const fieldName = field.name;
                const value = field.value.trim();
                let isValid = true;
                let errorMessage = '';
                
                // Clear previous validation state
                this.clearError(field);
                
                switch(fieldName) {
                    case 'name':
                        if (!value) {
                            errorMessage = 'Full name is required';
                            isValid = false;
                        } else if (value.length < 2) {
                            errorMessage = 'Name must be at least 2 characters';
                            isValid = false;
                        } else if (!/^[a-zA-Z\s.-]+$/.test(value)) {
                            errorMessage = 'Name can only contain letters, spaces, dots and hyphens';
                            isValid = false;
                        }
                        break;
                        
                    case 'email':
                        if (!value) {
                            errorMessage = 'Email address is required';
                            isValid = false;
                        } else if (!this.isValidEmail(value)) {
                            errorMessage = 'Please enter a valid email address';
                            isValid = false;
                        }
                        break;
                        
                    case 'phone':
                        if (value && !this.isValidPhone(value)) {
                            errorMessage = 'Please enter a valid phone number';
                            isValid = false;
                        }
                        break;
                        
                    case 'date_of_birth':
                        if (value && !this.isValidDate(value)) {
                            errorMessage = 'Please enter a valid date of birth';
                            isValid = false;
                        }
                        break;
                        
                    case 'membership_type':
                        if (!value) {
                            errorMessage = 'Please select a membership type';
                            isValid = false;
                        }
                        break;
                }
                
                if (!isValid) {
                    this.showError(field, errorMessage);
                } else {
                    this.showValid(field);
                }
                
                return isValid;
            }
            
            isValidEmail(email) {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                return emailRegex.test(email);
            }
            
            isValidPhone(phone) {
                const phoneRegex = /^[\+]?[1-9][\d]{0,15}$/;
                const cleanPhone = phone.replace(/[\s\-\(\)]/g, '');
                return phoneRegex.test(cleanPhone) && cleanPhone.length >= 10;
            }
            
            isValidDate(date) {
                const selectedDate = new Date(date);
                const today = new Date();
                const hundredYearsAgo = new Date();
                hundredYearsAgo.setFullYear(today.getFullYear() - 100);
                
                return selectedDate <= today && selectedDate >= hundredYearsAgo;
            }
            
            showError(field, message) {
                field.classList.add('error');
                field.classList.remove('valid');
                const errorDiv = document.getElementById(field.name + '-error');
                if (errorDiv) {
                    errorDiv.textContent = message;
                    errorDiv.style.display = 'block';
                }
            }
            
            showValid(field) {
                field.classList.add('valid');
                field.classList.remove('error');
                const errorDiv = document.getElementById(field.name + '-error');
                if (errorDiv) {
                    errorDiv.style.display = 'none';
                }
            }
            
            clearError(field) {
                field.classList.remove('error', 'valid');
                const errorDiv = document.getElementById(field.name + '-error');
                if (errorDiv) {
                    errorDiv.style.display = 'none';
                }
            }
            
            validateForm() {
                const requiredFields = ['name', 'email', 'membership_type'];
                const allFields = this.form.querySelectorAll('.form-control');
                let isFormValid = true;
                
                // Validate all fields
                allFields.forEach(field => {
                    if (!this.validateField(field)) {
                        isFormValid = false;
                    }
                });
                
                // Check if required fields are filled
                requiredFields.forEach(fieldName => {
                    const field = this.form.querySelector(`[name="${fieldName}"]`);
                    if (!field.value.trim()) {
                        this.showError(field, 'This field is required');
                        isFormValid = false;
                    }
                });
                
                return isFormValid;
            }
            
            handleSubmit(e) {
                e.preventDefault();
                
                if (!this.validateForm()) {
                    this.showFormError('Please fix the errors above before submitting');
                    return;
                }
                
                // Show loading state
                this.setLoading(true);
                
                // If validation passes, submit the form
                setTimeout(() => {
                    this.form.submit();
                }, 500);
            }
            
            setLoading(loading) {
                const btnText = this.submitBtn.querySelector('.btn-text');
                const loadingSpinner = this.submitBtn.querySelector('.loading');
                
                if (loading) {
                    btnText.style.display = 'none';
                    loadingSpinner.style.display = 'inline-flex';
                    this.submitBtn.disabled = true;
                } else {
                    btnText.style.display = 'inline';
                    loadingSpinner.style.display = 'none';
                    this.submitBtn.disabled = false;
                }
            }
            
            showFormError(message) {
                // Remove existing form error
                const existingError = this.form.querySelector('.form-error');
                if (existingError) {
                    existingError.remove();
                }
                
                // Create and show new error
                const errorDiv = document.createElement('div');
                errorDiv.className = 'alert alert-error form-error';
                errorDiv.innerHTML = `<i class="fas fa-exclamation-triangle"></i> ${message}`;
                this.form.insertBefore(errorDiv, this.submitBtn);
                
                // Auto remove after 5 seconds
                setTimeout(() => {
                    if (errorDiv.parentNode) {
                        errorDiv.remove();
                    }
                }, 5000);
            }
        }
        
        // Initialize the form validator
        document.addEventListener('DOMContentLoaded', function() {
            new FormValidator('memberForm');
        });
        
        // Auto-hide success/error messages
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.style.opacity = '0';
                    alert.style.transform = 'translateY(-10px)';
                    setTimeout(() => {
                        if (alert.parentNode) {
                            alert.remove();
                        }
                    }, 300);
                }, 5000);
            });
        });
    </script>
</body>
</html>