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
    <title>Sign Up | SafeCampus Digital Protection Suite</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Navbar -->
    <?php include 'includes/main-navbar.php'; ?>

    <!-- Signup Container -->
    <div class="signup-container">
        <div class="container">
            <div class="signup-card">
                <div class="signup-header">
                    <div class="signup-icon">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <h1 class="signup-title">Create Account</h1>
                    <p class="signup-subtitle">Join our safe community</p>
                </div>
                
                <div class="signup-body">
                    <div id="errorAlert" class="alert alert-error" style="display: none;">
                        <i class="fas fa-exclamation-circle"></i> <span id="errorText">Please fill in all required fields correctly.</span>
                    </div>
                    
                    <div id="successAlert" class="alert alert-success" style="display: none;">
                        <i class="fas fa-check-circle"></i> <span id="successText">Account created successfully!</span>
                    </div>
                    
                    <form id="signupForm">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="firstName" class="form-label">First Name *</label>
                                <input type="text" id="firstName" class="form-control" placeholder="Jane" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="lastName" class="form-label">Last Name *</label>
                                <input type="text" id="lastName" class="form-control" placeholder="Doe" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="email" class="form-label">Email Address *</label>
                            <input type="email" id="email" class="form-control" placeholder="student@campus.edu" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="studentId" class="form-label">Student ID (Optional)</label>
                            <input type="text" id="studentId" class="form-control" placeholder="CAMPUS12345">
                        </div>
                        
                        <div class="form-group">
                            <label for="password" class="form-label">Password *</label>
                            <div class="password-container">
                                <input type="password" id="password" class="form-control" placeholder="Create a strong password" required>
                                <button type="button" class="toggle-password" id="togglePassword">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="password-strength">
                                <span id="strengthText">Password strength: </span>
                                <div class="strength-bar">
                                    <div class="strength-fill" id="strengthBar"></div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirmPassword" class="form-label">Confirm Password *</label>
                            <div class="password-container">
                                <input type="password" id="confirmPassword" class="form-control" placeholder="Confirm your password" required>
                                <button type="button" class="toggle-password" id="toggleConfirmPassword">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div id="passwordMatch" class="password-strength" style="display: none;">
                                <span style="color: var(--success);"><i class="fas fa-check"></i> Passwords match</span>
                            </div>
                        </div>
                        
                        <div class="form-check">
                            <input type="checkbox" id="agreeTerms" required>
                            <label for="agreeTerms" class="form-check-label">
                                I agree to the <a href="terms.php">Terms of Service</a> and <a href="privacy.php">Privacy Policy</a>. I understand that my data will be protected with the highest confidentiality standards.
                            </label>
                        </div>
                        
                        <button type="submit" class="btn-signup" id="submitBtn">
                            <i class="fas fa-user-plus"></i> Create Account
                        </button>
                    </form>
                    
                    <div class="signup-divider">Or continue as</div>
                    
                    <button class="btn-anonymous" onclick="window.location.href='report.php'">
                        <i class="fas fa-user-secret"></i> Anonymous User
                    </button>
                    
                    <div class="signup-footer">
                        Already have an account? <a href="login.php">Sign in here</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <?php include 'includes/main-footer.php'; ?>

    <script>
        // Password strength checker
        const passwordInput = document.getElementById('password');
        const strengthBar = document.getElementById('strengthBar');
        const strengthText = document.getElementById('strengthText');
        const confirmPasswordInput = document.getElementById('confirmPassword');
        const passwordMatch = document.getElementById('passwordMatch');
        
        passwordInput.addEventListener('input', function() {
            const password = this.value;
            let strength = 0;
            
            // Check password strength
            if (password.length >= 8) strength++;
            if (password.match(/[a-z]+/)) strength++;
            if (password.match(/[A-Z]+/)) strength++;
            if (password.match(/[0-9]+/)) strength++;
            if (password.match(/[$@#&!]+/)) strength++;
            
            // Update strength bar
            strengthBar.className = 'strength-fill';
            if (strength === 0) {
                strengthBar.style.width = '0%';
                strengthText.textContent = 'Password strength: Very weak';
            } else if (strength <= 2) {
                strengthBar.classList.add('strength-weak');
                strengthText.textContent = 'Password strength: Weak';
            } else if (strength === 3) {
                strengthBar.classList.add('strength-fair');
                strengthText.textContent = 'Password strength: Fair';
            } else if (strength === 4) {
                strengthBar.classList.add('strength-good');
                strengthText.textContent = 'Password strength: Good';
            } else {
                strengthBar.classList.add('strength-strong');
                strengthText.textContent = 'Password strength: Strong';
            }
        });
        
        // Check password match
        confirmPasswordInput.addEventListener('input', function() {
            if (passwordInput.value && this.value) {
                if (passwordInput.value === this.value) {
                    passwordMatch.style.display = 'block';
                } else {
                    passwordMatch.style.display = 'none';
                }
            } else {
                passwordMatch.style.display = 'none';
            }
        });
        
        // Toggle password visibility
        const togglePassword = document.getElementById('togglePassword');
        const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
        
        togglePassword.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            this.innerHTML = type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
        });
        
        toggleConfirmPassword.addEventListener('click', function() {
            const type = confirmPasswordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            confirmPasswordInput.setAttribute('type', type);
            this.innerHTML = type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
        });
        
        // Handle form submission
        document.getElementById('signupForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const submitBtn = document.getElementById('submitBtn');
            const errorAlert = document.getElementById('errorAlert');
            const successAlert = document.getElementById('successAlert');
            const errorText = document.getElementById('errorText');
            const successText = document.getElementById('successText');
            
            // Reset alerts
            errorAlert.style.display = 'none';
            successAlert.style.display = 'none';
            
            const firstName = document.getElementById('firstName').value;
            const lastName = document.getElementById('lastName').value;
            const email = document.getElementById('email').value;
            const studentId = document.getElementById('studentId').value;
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            const agreeTerms = document.getElementById('agreeTerms').checked;
            
            // Validation
            if (!firstName || !lastName || !email || !password || !confirmPassword) {
                showError('Please fill in all required fields');
                return;
            }
            
            if (password !== confirmPassword) {
                showError('Passwords do not match');
                return;
            }
            
            if (password.length < 8) {
                showError('Password must be at least 8 characters long');
                return;
            }
            
            if (!agreeTerms) {
                showError('You must agree to the terms and conditions');
                return;
            }
            
            // Disable submit button
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating Account...';
            
            try {
                // Send data to PHP API
                const response = await fetch('api/signup.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        first_name: firstName,
                        last_name: lastName,
                        email: email,
                        student_id: studentId || '',
                        password: password,
                        confirm_password: confirmPassword
                    })
                });
                
                const result = await response.json();
                
                if (response.ok && result.success) {
                    // Show success message
                    successText.textContent = result.message;
                    successAlert.style.display = 'block';
                    
                    // Store user data in localStorage (temporary until login)
                    localStorage.setItem('temp_user', JSON.stringify({
                        name: `${firstName} ${lastName}`,
                        email: email,
                        student_id: studentId
                    }));
                    
                    // Redirect after 2 seconds
                    setTimeout(() => {
                        window.location.href = 'login.php?registered=true';
                    }, 2000);
                    
                } else {
                    showError(result.message || 'An error occurred during registration');
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="fas fa-user-plus"></i> Create Account';
                }
                
            } catch (error) {
                console.error('Error:', error);
                showError('Network error. Please try again.');
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-user-plus"></i> Create Account';
            }
        });
        
        function showError(message) {
            const errorAlert = document.getElementById('errorAlert');
            const errorText = document.getElementById('errorText');
            errorText.textContent = message;
            errorAlert.style.display = 'block';
            
            setTimeout(() => {
                errorAlert.style.display = 'none';
            }, 5000);
        }
        
        // Check if redirected from registration
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('registered')) {
            const successAlert = document.getElementById('successAlert');
            const successText = document.getElementById('successText');
            successText.textContent = 'Registration successful! Please log in to continue.';
            successAlert.style.display = 'block';
        }
    </script>
</body>
</html>