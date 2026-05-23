<?php
session_start();
// Check if user is already logged in
if(isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | SafeCampus Digital Protection Suite</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Navbar -->
    <?php include 'includes/main-navbar.php'; ?>

    <!-- Login Container -->
    <div class="login-container">
        <div class="container">
            <div class="login-card">
                <div class="login-header">
                    <div class="login-icon">
                        <i class="fas fa-user-shield"></i>
                    </div>
                    <h1 class="login-title">Welcome Back</h1>
                    <p class="login-subtitle">Sign in to access your safe space</p>
                </div>
                
                <div class="login-body">
                    <div id="successAlert" class="alert alert-success" style="display: none;">
                        <i class="fas fa-check-circle"></i> <span id="successText">Account created successfully! Please log in.</span>
                    </div>
                    
                    <div id="errorAlert" class="alert alert-error" style="display: none;">
                        <i class="fas fa-exclamation-circle"></i> <span id="errorText">Invalid email or password. Please try again.</span>
                    </div>
                    
                    <form id="loginForm">
                        <div class="form-group">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" id="email" class="form-control" placeholder="student@campus.edu" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="password" class="form-label">Password</label>
                            <div class="password-container">
                                <input type="password" id="password" class="form-control" placeholder="Enter your password" required>
                                <button type="button" class="toggle-password" id="togglePassword">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="form-options">
                            <div class="remember-me">
                                <input type="checkbox" id="remember">
                                <label for="remember">Remember me</label>
                            </div>
                            <a href="forgot-password.php" class="forgot-password">Forgot password?</a>
                        </div>
                        
                        <button type="submit" class="btn-login" id="submitBtn">
                            <i class="fas fa-sign-in-alt"></i> Sign In
                        </button>
                    </form>
                    
                    <div class="login-divider">Or continue as</div>
                    
                    <button class="btn-anonymous" onclick="window.location.href='report.php'">
                        <i class="fas fa-user-secret"></i> Anonymous User
                    </button>
                    
                    <div class="login-footer">
                        Don't have an account? <a href="signup.php">Create an account</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <?php include 'includes/main-footer.php'; ?>

    <script>
    // Show success message if redirected from signup
    document.addEventListener('DOMContentLoaded', function() {
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('registered')) {
            const successAlert = document.getElementById('successAlert');
            successAlert.style.display = 'block';
            // Auto-hide after 5 seconds
            setTimeout(() => {
                successAlert.style.display = 'none';
            }, 5000);
        }
        
        // Check if already logged in via session
        fetch('api/check_session.php')
            .then(response => response.json())
            .then(data => {
                if (data.logged_in) {
                    window.location.href = 'dashboard.php';
                }
            })
            .catch(error => console.error('Session check error:', error));
        
        // Auto-fill email if remembered
        const rememberedEmail = localStorage.getItem('rememberedEmail');
        if (rememberedEmail) {
            document.getElementById('email').value = rememberedEmail;
            document.getElementById('remember').checked = true;
        }
    });
    
    // Toggle password visibility
    const togglePassword = document.getElementById('togglePassword');
    const password = document.getElementById('password');
    
    if (togglePassword && password) {
        togglePassword.addEventListener('click', function() {
            const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
            password.setAttribute('type', type);
            this.innerHTML = type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
        });
    }
    
    // Handle form submission
    // Handle form submission
document.getElementById('loginForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const submitBtn = document.getElementById('submitBtn');
    const errorAlert = document.getElementById('errorAlert');
    const successAlert = document.getElementById('successAlert');
    const errorText = document.getElementById('errorText');
    
    // Reset alerts
    errorAlert.style.display = 'none';
    successAlert.style.display = 'none';
    
    const email = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;
    const remember = document.getElementById('remember').checked;
    
    // Simple validation
    if (!email || !password) {
        showError('Please fill in all fields');
        return;
    }
    
    // Validate email format
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        showError('Please enter a valid email address');
        return;
    }
    
    // Disable submit button
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Signing In...';
    
    try {
        // Send data to PHP API - Use FormData which works better
        const formData = new FormData();
        formData.append('email', email);
        formData.append('password', password);
        
        const response = await fetch('api/login.php', {
            method: 'POST',
            body: formData  // Using FormData, no need for Content-Type header
        });
        
        console.log('Response status:', response.status);
        console.log('Response headers:', response.headers);
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const result = await response.json();
        console.log('Response data:', result);
        
        if (result.success) {
            // Store user data in localStorage for client-side access
            localStorage.setItem('user', JSON.stringify(result.user));
            localStorage.setItem('isLoggedIn', 'true');
            localStorage.setItem('user_role', result.user.role);
            
            // If "Remember me" is checked, store email
            if (remember) {
                localStorage.setItem('rememberedEmail', email);
            } else {
                localStorage.removeItem('rememberedEmail');
            }
            
            // Show success message
            successAlert.style.display = 'block';
            successAlert.querySelector('span').textContent = 'Login successful! Redirecting...';
            
            // Redirect based on role
            setTimeout(() => {
                if (result.user.role === 'admin') {
                    window.location.href = 'admin/dashboard.php';
                } else if (result.user.role === 'counselor') {
                    window.location.href = 'counselor/dashboard.php';
                } else {
                    window.location.href = result.redirect || 'dashboard.php';
                }
            }, 1000);
            
        } else {
            showError(result.message || 'Login failed. Please try again.');
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-sign-in-alt"></i> Sign In';
        }
        
    } catch (error) {
        console.error('Error details:', error);
        
        // Try alternative method - direct form post
        console.log('Trying alternative login method...');
        
        // Create a hidden form and submit it
        const hiddenForm = document.createElement('form');
        hiddenForm.method = 'POST';
        hiddenForm.action = 'api/login_simple.php'; // We'll create this
        hiddenForm.style.display = 'none';
        
        const emailInput = document.createElement('input');
        emailInput.type = 'hidden';
        emailInput.name = 'email';
        emailInput.value = email;
        
        const passwordInput = document.createElement('input');
        passwordInput.type = 'hidden';
        passwordInput.name = 'password';
        passwordInput.value = password;
        
        hiddenForm.appendChild(emailInput);
        hiddenForm.appendChild(passwordInput);
        document.body.appendChild(hiddenForm);
        hiddenForm.submit();
        
        // Show error message
        showError('Network error. Trying alternative method...');
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fas fa-sign-in-alt"></i> Sign In';
    }
});
    
    function showError(message) {
        const errorAlert = document.getElementById('errorAlert');
        const errorText = document.getElementById('errorText');
        errorText.textContent = message;
        errorAlert.style.display = 'block';
        
        // Scroll to error
        errorAlert.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
</script>
</body>
</html>