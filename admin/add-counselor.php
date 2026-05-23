<?php
require_once '../includes/session.php';
require_once '../config/database.php';
requireAdmin();

$database = new Database();
$db = $database->getConnection();
$user = getCurrentUser($db);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $email = $_POST['email'];
    $specialty = $_POST['specialty'];
    $max_cases = $_POST['max_cases'];
    $phone = $_POST['phone'];
    $department = $_POST['department'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validate
    $errors = [];
    
    if (empty($first_name)) $errors[] = "First name is required";
    if (empty($last_name)) $errors[] = "Last name is required";
    if (empty($email)) $errors[] = "Email is required";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format";
    if (empty($password)) $errors[] = "Password is required";
    if ($password !== $confirm_password) $errors[] = "Passwords do not match";
    if (strlen($password) < 8) $errors[] = "Password must be at least 8 characters";
    if (empty($specialty)) $errors[] = "Specialty is required";
    if ($max_cases < 1) $errors[] = "Maximum cases must be at least 1";
    
    // Check if email exists
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $errors[] = "Email already exists";
    }
    
    if (empty($errors)) {
        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert counselor
        $stmt = $db->prepare("
            INSERT INTO users (first_name, last_name, email, role, password, 
                               specialization, max_cases, phone, department, is_active, created_at, updated_at)
            VALUES (?, ?, ?, 'counselor', ?, ?, ?, ?, ?, 1, NOW(), NOW())
        ");
        
        if ($stmt->execute([$first_name, $last_name, $email, $hashed_password, 
                           $specialty, $max_cases, $phone, $department])) {
            $counselor_id = $db->lastInsertId();
            
            // Log the action
            $db->prepare("INSERT INTO system_logs (user_id, action, details) VALUES (?, ?, ?)")
                ->execute([$user['id'], 'counselor_created', "New counselor: $email, Specialty: $specialty"]);
            
            header("Location: counselors.php?created=1");
            exit();
        } else {
            $errors[] = "Failed to create counselor. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Counselor | SCDPS - Samburu TVC Edition Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .add-counselor-container {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .form-card {
            background: white;
            padding: 2rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }
        
        .form-section {
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .form-section h3 {
            color: var(--dark);
            margin-bottom: 1rem;
            font-size: 1.25rem;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }
        
        .form-group {
            margin-bottom: 1rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--dark);
        }
        
        .form-control {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-family: inherit;
            font-size: 1rem;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }
        
        .btn-submit {
            background: var(--success);
            color: white;
            border: none;
            padding: 0.75rem 2rem;
            border-radius: 6px;
            font-weight: 500;
            font-size: 1rem;
            cursor: pointer;
            transition: background 0.3s ease;
        }
        
        .btn-submit:hover {
            background: #059669;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <?php include 'includes/navbar.php'; ?>

    <!-- Add Counselor Form -->
    <section class="dashboard-content">
        <div class="container">
            <div class="dashboard-header">
                <h1><i class="fas fa-user-md"></i> Add New Counselor</h1>
                <p>Create a new counselor account</p>
            </div>
            
            <?php if (!empty($errors)): ?>
            <div class="error-list">
                <ul>
                    <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>
            
            <div class="add-counselor-container">
                <div class="form-card">
                    <form method="POST" action="">
                        <!-- Personal Information -->
                        <div class="form-section">
                            <h3>Personal Information</h3>
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="first_name">First Name *</label>
                                    <input type="text" id="first_name" name="first_name" 
                                           value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>"
                                           class="form-control" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="last_name">Last Name *</label>
                                    <input type="text" id="last_name" name="last_name" 
                                           value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>"
                                           class="form-control" required>
                                </div>
                            </div>
                            
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="email">Email Address *</label>
                                    <input type="email" id="email" name="email" 
                                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                                           class="form-control" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="phone">Phone Number</label>
                                    <input type="tel" id="phone" name="phone" 
                                           value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>"
                                           class="form-control">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Counselor Details -->
                        <div class="form-section">
                            <h3>Counselor Details</h3>
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="specialty">Specialty *</label>
                                    <select id="specialty" name="specialty" class="form-control" required>
                                        <option value="">Select Specialty</option>
                                        <option value="academic" <?php echo ($_POST['specialty'] ?? '') === 'academic' ? 'selected' : ''; ?>>Academic</option>
                                        <option value="mental_health" <?php echo ($_POST['specialty'] ?? '') === 'mental_health' ? 'selected' : ''; ?>>Mental Health</option>
                                        <option value="harassment" <?php echo ($_POST['specialty'] ?? '') === 'harassment' ? 'selected' : ''; ?>>Harassment</option>
                                        <option value="safety" <?php echo ($_POST['specialty'] ?? '') === 'safety' ? 'selected' : ''; ?>>Campus Safety</option>
                                        <option value="discipline" <?php echo ($_POST['specialty'] ?? '') === 'discipline' ? 'selected' : ''; ?>>Disciplinary</option>
                                        <option value="general" <?php echo ($_POST['specialty'] ?? '') === 'general' ? 'selected' : ''; ?>>General</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label for="department">Department</label>
                                    <input type="text" id="department" name="department" 
                                           value="<?php echo htmlspecialchars($_POST['department'] ?? ''); ?>"
                                           class="form-control">
                                </div>
                                
                                <div class="form-group">
                                    <label for="max_cases">Maximum Cases *</label>
                                    <input type="number" id="max_cases" name="max_cases" 
                                           value="<?php echo htmlspecialchars($_POST['max_cases'] ?? '10'); ?>"
                                           min="1" max="50" class="form-control" required>
                                    <div class="help-text">Maximum number of cases this counselor can handle simultaneously</div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Login Credentials -->
                        <div class="form-section">
                            <h3>Login Credentials</h3>
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="password">Password *</label>
                                    <input type="password" id="password" name="password" 
                                           class="form-control" required>
                                    <div class="help-text">Minimum 8 characters</div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="confirm_password">Confirm Password *</label>
                                    <input type="password" id="confirm_password" name="confirm_password" 
                                           class="form-control" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <div class="help-text">
                                <i class="fas fa-info-circle"></i> 
                                The counselor will receive an email with their login credentials and instructions.
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn-submit">
                                <i class="fas fa-user-plus"></i> Create Counselor Account
                            </button>
                            <a href="counselors.php" class="btn-cancel">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>
</body>
</html>