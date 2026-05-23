<?php
// Start session
session_start();

// Include database configuration
require_once 'config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get user details if logged in
$user = null;
if (isset($_SESSION['user_id'])) {
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SafeLine247 | Anonymous Reporting System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Custom CSS for report.php */
        :root {
            --primary: #0d9488;
            --primary-dark: #0f766e;
            --secondary: #7c3aed;
            --secondary-dark: #6d28d9;
            --light: #f8fafc;
            --dark: #1e293b;
            --gray: #64748b;
            --gray-light: #f1f5f9;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --gradient-primary: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            --shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
            --shadow-lg: 0 20px 40px rgba(0, 0, 0, 0.1);
            --radius: 16px;
        }
        
        .user-details-info {
            background: #f0f9ff;
            border: 1px solid #bae6fd;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .user-details-info i {
            color: var(--primary);
            font-size: 1.2rem;
        }
        
        .user-details-text {
            flex: 1;
        }
        
        .user-details-text h4 {
            margin: 0 0 0.25rem 0;
            color: var(--primary);
        }
        
        .user-details-text p {
            margin: 0;
            font-size: 0.9rem;
            color: var(--dark);
        }
        
        .anonymity-warning {
            background: #fef3c7;
            border: 1px solid #fbbf24;
            border-radius: 8px;
            padding: 1rem;
            margin: 1rem 0;
            display: none;
        }
        
        .anonymity-warning.show {
            display: block;
        }
        
        .auto-fill-badge {
            background: var(--success);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 50px;
            font-size: 0.8rem;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            margin-left: 0.5rem;
        }
        
        /* Anonymity Options Styling */
        .anonymity-options {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .anonymity-option {
            background: white;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            padding: 1.5rem;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            display: flex;
            align-items: flex-start;
            gap: 1rem;
        }
        
        .anonymity-option:hover {
            border-color: #cbd5e1;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }
        
        .anonymity-option.active {
            border-color: var(--primary);
            background: rgba(13, 148, 136, 0.05);
            box-shadow: 0 5px 20px rgba(13, 148, 136, 0.1);
        }
        
        .option-radio {
            margin: 0;
            width: 20px;
            height: 20px;
            cursor: pointer;
            accent-color: var(--primary);
            margin-top: 0.2rem;
        }
        
        .option-content {
            flex: 1;
        }
        
        .option-content h4 {
            margin: 0 0 0.5rem 0;
            color: var(--dark);
            font-size: 1.1rem;
        }
        
        .option-content p {
            margin: 0;
            color: var(--gray);
            font-size: 0.95rem;
            line-height: 1.5;
        }
        
        /* Active state indicator */
        .anonymity-option.active::before {
            content: '';
            position: absolute;
            top: -1px;
            right: -1px;
            width: 24px;
            height: 24px;
            background: var(--primary);
            border-radius: 0 12px 0 12px;
        }
        
        .anonymity-option.active::after {
            content: '✓';
            position: absolute;
            top: 2px;
            right: 4px;
            color: white;
            font-size: 0.9rem;
            font-weight: bold;
        }
        
        /* Modal Styles */
        .modal-info-section {
            margin: 25px 0;
            border-top: 1px solid #e9ecef;
            padding-top: 20px;
        }
        
        .info-box {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 15px;
            border-left: 4px solid var(--primary);
        }
        
        .info-box:last-child {
            margin-bottom: 0;
        }
        
        .info-box h4 {
            margin: 0 0 10px 0;
            color: var(--dark);
            font-size: 1rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .info-box h4 i {
            color: var(--primary);
        }
        
        .info-box ul {
            margin: 0;
            padding-left: 20px;
        }
        
        .info-box li {
            margin-bottom: 6px;
            color: var(--gray);
            font-size: 0.9rem;
            line-height: 1.4;
        }
        
        .info-box li:last-child {
            margin-bottom: 0;
        }
        
        /* Progress Indicator */
        .progress-container {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 20px;
            margin: 20px 0;
        }
        
        .progress-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
        }
        
        .progress-header i {
            color: var(--primary);
            font-size: 1.5rem;
        }
        
        .progress-header h4 {
            margin: 0;
            color: var(--dark);
            font-size: 1.1rem;
        }
        
        .progress-steps {
            display: flex;
            flex-direction: column;
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .progress-step {
            display: flex;
            align-items: center;
            gap: 15px;
            opacity: 0.5;
            transition: all 0.3s ease;
        }
        
        .progress-step.active {
            opacity: 1;
        }
        
        .progress-step.completed .step-icon {
            background: var(--success);
        }
        
        .progress-step.completed .step-icon i {
            color: white;
        }
        
        .step-icon {
            width: 40px;
            height: 40px;
            background: #e2e8f0;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }
        
        .step-icon i {
            color: #64748b;
            font-size: 1rem;
        }
        
        .step-content {
            flex: 1;
        }
        
        .step-title {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 3px;
        }
        
        .step-description {
            font-size: 0.85rem;
            color: #64748b;
        }
        
        .progress-bar {
            height: 6px;
            background: #e2e8f0;
            border-radius: 3px;
            overflow: hidden;
            margin-bottom: 15px;
        }
        
        .progress-fill {
            height: 100%;
            background: var(--primary);
            width: 0%;
            transition: width 0.5s ease;
            border-radius: 3px;
        }
        
        .progress-status {
            text-align: center;
            font-size: 0.9rem;
            color: var(--gray);
            min-height: 24px;
        }
        
        /* Toast Notifications */
        #toastContainer {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .toast-notification {
            background: white;
            border-radius: 8px;
            padding: 15px 20px;
            min-width: 300px;
            max-width: 400px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.15);
            display: flex;
            align-items: center;
            gap: 12px;
            transform: translateX(100%);
            opacity: 0;
            transition: all 0.3s ease;
            border-left: 4px solid var(--primary);
        }
        
        .toast-notification.show {
            transform: translateX(0);
            opacity: 1;
        }
        
        .toast-notification.success {
            border-left-color: var(--success);
        }
        
        .toast-notification.error {
            border-left-color: var(--danger);
        }
        
        .toast-notification.info {
            border-left-color: var(--primary);
        }
        
        .toast-icon {
            font-size: 1.2rem;
        }
        
        .toast-notification.success .toast-icon {
            color: var(--success);
        }
        
        .toast-notification.error .toast-icon {
            color: var(--danger);
        }
        
        .toast-notification.info .toast-icon {
            color: var(--primary);
        }
        
        .toast-content {
            flex: 1;
        }
        
        .toast-title {
            font-weight: 600;
            margin-bottom: 4px;
            color: var(--dark);
        }
        
        .toast-message {
            font-size: 0.9rem;
            color: var(--gray);
        }
        
        .toast-close {
            background: none;
            border: none;
            color: var(--gray);
            cursor: pointer;
            font-size: 0.9rem;
            padding: 4px;
        }
        
        .toast-progress {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 3px;
            border-radius: 0 0 8px 8px;
            overflow: hidden;
        }
        
        .toast-progress-bar {
            height: 100%;
            background: currentColor;
            animation: progress linear;
        }
        
        @keyframes progress {
            from { width: 100%; }
            to { width: 0%; }
        }
        
        /* Mobile Responsive */
        @media (max-width: 768px) {
            .anonymity-option {
                padding: 1rem;
            }
            
            .option-content h4 {
                font-size: 1rem;
            }
            
            .option-content p {
                font-size: 0.9rem;
            }
            
            .modal {
                width: 95%;
                padding: 20px;
                max-height: 85vh;
            }
            
            .modal-title {
                font-size: 1.3rem;
            }
            
            .modal-actions {
                gap: 10px;
            }
            
            .btn-modal {
                padding: 10px 16px;
                font-size: 0.9rem;
            }
            
            .toast-notification {
                min-width: auto;
                max-width: calc(100vw - 40px);
            }
        }
        
        @media (max-width: 480px) {
            .modal {
                padding: 15px;
            }
            
            .modal-icon i {
                width: 60px;
                height: 60px;
                line-height: 60px;
                font-size: 2.5rem;
            }
            
            .report-id {
                font-size: 1.1rem;
                padding: 10px;
            }
            
            .info-box {
                padding: 12px;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <?php include 'includes/dashboard-navbar.php'; ?>

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1 class="page-title">SafeLine247</h1>
            <p class="page-subtitle">Secure, confidential reporting system for TF-GBV incidents. Your identity is protected while connecting you to support services.</p>
            <?php if (isset($_SESSION['user_id'])): ?>
                <div style="text-align: center; margin-top: 1rem;">
                    <span style="background: var(--success); color: white; padding: 0.3rem 1rem; border-radius: 20px; font-size: 0.9rem;">
                        <i class="fas fa-user-check"></i> Logged in as: <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                    </span>
                    <p style="margin-top: 0.5rem; font-size: 0.9rem;">
                        Your profile details will be used based on your anonymity selection below.
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Reporting System -->
    <section class="reporting-system">
        <div class="container">
            <div class="reporting-container">
                <!-- Report Form -->
                <div class="report-form">
                    <h2 class="section-title">
                        <i class="fas fa-flag"></i> Submit a Report
                    </h2>
                    
                    <!-- Error/Success Messages -->
                    <div id="errorAlert" class="alert alert-error" style="display: none;">
                        <i class="fas fa-exclamation-circle"></i> <span id="errorText"></span>
                    </div>
                    
                    <div id="successAlert" class="alert alert-success" style="display: none;">
                        <i class="fas fa-check-circle"></i> <span id="successText"></span>
                    </div>

                    <!-- Processing Progress Indicator -->
                    <div id="progressIndicator" style="display: none;">
                        <div class="progress-container">
                            <div class="progress-header">
                                <i class="fas fa-lock"></i>
                                <h4>Processing Your Report Securely</h4>
                            </div>
                            
                            <div class="progress-steps">
                                <div class="progress-step active" id="step1">
                                    <div class="step-icon">
                                        <i class="fas fa-spinner fa-spin"></i>
                                    </div>
                                    <div class="step-content">
                                        <div class="step-title">Encrypting Data</div>
                                        <div class="step-description">Securing your information with AES-256 encryption</div>
                                    </div>
                                </div>
                                
                                <div class="progress-step" id="step2">
                                    <div class="step-icon">
                                        <i class="fas fa-sync"></i>
                                    </div>
                                    <div class="step-content">
                                        <div class="step-title">Generating Report ID</div>
                                        <div class="step-description">Creating unique identifier for your report</div>
                                    </div>
                                </div>
                                
                                <div class="progress-step" id="step3">
                                    <div class="step-icon">
                                        <i class="fas fa-shield-alt"></i>
                                    </div>
                                    <div class="step-content">
                                        <div class="step-title">Finalizing Submission</div>
                                        <div class="step-description">Saving report to secure database</div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="progress-bar">
                                <div class="progress-fill" id="progressFill"></div>
                            </div>
                            
                            <div class="progress-status" id="progressStatus">
                                Initializing secure connection...
                            </div>
                        </div>
                    </div>
                    
                    <form id="reportForm" enctype="multipart/form-data">
                        <!-- User Status Information -->
                        <?php if ($user): ?>
                        <div class="user-details-info" id="userDetailsInfo">
                            <i class="fas fa-user-circle"></i>
                            <div class="user-details-text">
                                <h4>Your Profile Information</h4>
                                <p>
                                    <strong>Name:</strong> <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?> 
                                    <span class="auto-fill-badge">
                                        <i class="fas fa-check"></i> Auto-filled
                                    </span>
                                </p>
                                <p>
                                    <strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?> 
                                    <span class="auto-fill-badge">
                                        <i class="fas fa-check"></i> Auto-filled
                                    </span>
                                </p>
                                <?php if ($user['student_id']): ?>
                                <p>
                                    <strong>Student ID:</strong> <?php echo htmlspecialchars($user['student_id']); ?> 
                                    <span class="auto-fill-badge">
                                        <i class="fas fa-check"></i> Auto-filled
                                    </span>
                                </p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <label class="form-label">How would you like to submit your report?</label>
                            <div class="anonymity-options">
                                <div class="anonymity-option active" data-anonymity="anonymous">
                                    <input type="radio" name="anonymity" class="option-radio" value="anonymous" id="anonymity_anonymous" checked>
                                    <div class="option-content">
                                        <h4>Completely Anonymous</h4>
                                        <p>No personal information is collected. You will receive a report ID for follow-up.</p>
                                    </div>
                                </div>
                                
                                <div class="anonymity-option" data-anonymity="partial">
                                    <input type="radio" name="anonymity" class="option-radio" value="partial" id="anonymity_partial">
                                    <div class="option-content">
                                        <h4>Partial Anonymity</h4>
                                        <p>Share minimal contact information for follow-up support if desired.</p>
                                    </div>
                                </div>
                                
                                <div class="anonymity-option" data-anonymity="identified">
                                    <input type="radio" name="anonymity" class="option-radio" value="identified" id="anonymity_identified">
                                    <div class="option-content">
                                        <h4>Identified Report</h4>
                                        <p>Share your identity for direct support and case management.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Anonymity Warning -->
                        <div class="anonymity-warning" id="anonymityWarning">
                            <i class="fas fa-exclamation-triangle"></i>
                            <strong>Note:</strong> Your profile information will be shared with the support team for follow-up.
                        </div>
                        
                        <!-- Partial/Identified Fields -->
                        <div id="contactFields" style="display: none;">
                            <div class="form-group">
                                <label for="contactName" class="form-label">Name</label>
                                <div style="position: relative;">
                                    <input type="text" id="contactName" name="contactName" class="form-control" 
                                           placeholder="Your name" 
                                           value="<?php echo $user ? htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) : ''; ?>"
                                           <?php echo $user ? 'readonly' : ''; ?>>
                                    <?php if ($user): ?>
                                    <div style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%);">
                                        <span class="auto-fill-badge" style="margin: 0;">
                                            <i class="fas fa-check"></i> Auto-filled
                                        </span>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <small style="color: var(--gray);">
                                    <?php echo $user ? 'Your name is automatically filled from your profile.' : 'Enter your name for follow-up support.'; ?>
                                </small>
                            </div>
                            
                            <div class="form-group">
                                <label for="contactEmail" class="form-label">Email</label>
                                <div style="position: relative;">
                                    <input type="email" id="contactEmail" name="contactEmail" class="form-control" 
                                           placeholder="your.email@campus.edu"
                                           value="<?php echo $user ? htmlspecialchars($user['email']) : ''; ?>"
                                           <?php echo $user ? 'readonly' : ''; ?>>
                                    <?php if ($user): ?>
                                    <div style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%);">
                                        <span class="auto-fill-badge" style="margin: 0;">
                                            <i class="fas fa-check"></i> Auto-filled
                                        </span>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <small style="color: var(--gray);">
                                    <?php echo $user ? 'Your email is automatically filled from your profile.' : 'Enter your email for follow-up support.'; ?>
                                </small>
                            </div>
                            
                            <?php if ($user && $user['student_id']): ?>
                            <div class="form-group">
                                <label for="studentId" class="form-label">Student ID</label>
                                <div style="position: relative;">
                                    <input type="text" id="studentId" name="studentId" class="form-control" 
                                           value="<?php echo htmlspecialchars($user['student_id']); ?>"
                                           readonly>
                                    <div style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%);">
                                        <span class="auto-fill-badge" style="margin: 0;">
                                            <i class="fas fa-check"></i> Auto-filled
                                        </span>
                                    </div>
                                </div>
                                <small style="color: var(--gray);">Your student ID is automatically filled from your profile.</small>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($user && $user['phone']): ?>
                            <div class="form-group">
                                <label for="contactPhone" class="form-label">Phone Number (Optional)</label>
                                <input type="tel" id="contactPhone" name="contactPhone" class="form-control" 
                                       placeholder="Your phone number"
                                       value="<?php echo htmlspecialchars($user['phone']); ?>">
                                <small style="color: var(--gray);">Add your phone number for SMS updates if desired.</small>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group">
                            <label for="incidentType" class="form-label">Type of Incident *</label>
                            <select id="incidentType" name="incidentType" class="form-control" required>
                                <option value="">Select an incident type</option>
                                <option value="harassment">Online Harassment</option>
                                <option value="sextortion">Sextortion / Non-consensual Image Sharing</option>
                                <option value="stalking">Cyberstalking / Digital Surveillance</option>
                                <option value="bullying">Cyberbullying</option>
                                <option value="doxing">Doxing (Personal Information Exposure)</option>
                                <option value="impersonation">Impersonation / Fake Profiles</option>
                                <option value="hate_speech">Hate Speech / Discriminatory Content</option>
                                <option value="threats">Threats of Violence</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="incidentDate" class="form-label">When did this happen? <span class="optional">(Approximate)</span></label>
                            <input type="date" id="incidentDate" name="incidentDate" class="form-control" 
                                   max="<?php echo date('Y-m-d'); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="incidentDescription" class="form-label">Describe what happened *</label>
                            <textarea id="incidentDescription" name="incidentDescription" class="form-control textarea-control" placeholder="Please provide as much detail as possible about the incident, including platforms involved, usernames, and any relevant context..." required></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="impactStatement" class="form-label">How has this affected you? <span class="optional">(Optional)</span></label>
                            <textarea id="impactStatement" name="impactStatement" class="form-control textarea-control" placeholder="Sharing the impact can help us provide better support..."></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Evidence Upload</label>
                            <div class="evidence-upload">
                                <div class="upload-area" id="uploadArea">
                                    <div class="upload-icon">
                                        <i class="fas fa-cloud-upload-alt"></i>
                                    </div>
                                    <p class="upload-text">Upload screenshots, images, or documents</p>
                                    <p class="upload-subtext">Supports PNG, JPG, PDF, DOC up to 25MB total</p>
                                    <input type="file" id="fileInput" name="files[]" multiple accept=".png,.jpg,.jpeg,.pdf,.doc,.docx" style="display: none;">
                                </div>
                                
                                <div class="file-list" id="fileList">
                                    <!-- Files will be added here dynamically -->
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="supportNeeded" class="form-label">What kind of support would you like? <span class="optional">(Optional)</span></label>
                            <select id="supportNeeded" name="supportNeeded" class="form-control">
                                <option value="">Select if applicable</option>
                                <option value="counseling">Counseling / Emotional Support</option>
                                <option value="security">Security / Safety Planning</option>
                                <option value="legal">Legal Advice / Reporting Assistance</option>
                                <option value="tech">Technical Support (removing content, privacy settings)</option>
                                <option value="academic">Academic Accommodations</option>
                                <option value="just_report">Just report, no support needed</option>
                            </select>
                        </div>
                        
                        <div class="privacy-notice">
                            <h4>
                                <i class="fas fa-lock"></i>
                                Your Privacy & Security
                            </h4>
                            <p id="privacyMessage">
                                All reports are encrypted and handled with strict confidentiality. Anonymous reports cannot be traced back to you. Your data is never shared without your explicit consent, except in cases of imminent danger to self or others as required by law.
                            </p>
                        </div>
                        
                        <button type="submit" id="submitReport" class="btn-submit">
                            <i class="fas fa-paper-plane"></i> Submit Report Securely
                        </button>
                    </form>
                </div>
                
                <!-- Report Information -->
                <div class="report-info">
                    <h2 class="section-title">
                        <i class="fas fa-info-circle"></i> About SafeLine247
                    </h2>
                    
                    <div class="info-card">
                        <h3>
                            <i class="fas fa-user-secret"></i>
                            Your Anonymity is Protected
                        </h3>
                        <p>We use advanced encryption and privacy measures to ensure your report cannot be traced back to you. Even our support team cannot identify anonymous reporters.</p>
                    </div>
                    
                    <div class="info-card">
                        <h3>
                            <i class="fas fa-bolt"></i>
                            Rapid Response System
                        </h3>
                        <p>Reports are automatically routed to the appropriate campus support services based on urgency and type. High-risk reports receive immediate attention.</p>
                    </div>
                    
                    <div class="info-card">
                        <h3>
                            <i class="fas fa-shield-alt"></i>
                            Follow-up & Support
                        </h3>
                        <p>If you provide contact information, our support team will reach out within 24-48 hours. Anonymous reports receive a secure case number for status checks.</p>
                    </div>
                    
                    <!-- Login Benefits -->
                    <?php if (!$user): ?>
                    <div class="info-card" style="border: 2px solid var(--primary); background: rgba(13, 148, 136, 0.05);">
                        <h3>
                            <i class="fas fa-user-plus"></i>
                            Login for Faster Reporting
                        </h3>
                        <p>Create an account or log in to:</p>
                        <ul style="margin: 0.5rem 0 0 1rem;">
                            <li>Auto-fill your details for identified reports</li>
                            <li>Track your report status</li>
                            <li>Access support resources</li>
                            <li>Schedule follow-up sessions</li>
                        </ul>
                        <div style="margin-top: 1rem;">
                            <a href="login.php" class="btn btn-primary" style="margin-right: 0.5rem;">
                                <i class="fas fa-sign-in-alt"></i> Log In
                            </a>
                            <a href="signup.php" class="btn btn-secondary">
                                <i class="fas fa-user-plus"></i> Sign Up
                            </a>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="process-steps">
                        <h3 class="section-title" style="font-size: 1.2rem;">
                            <i class="fas fa-list-ol"></i>
                            The Reporting Process
                        </h3>
                        
                        <div class="process-step">
                            <div class="step-number">1</div>
                            <div class="step-content">
                                <h4>Submit Your Report</h4>
                                <p>Fill out the form with details of the incident. Upload any evidence you have.</p>
                            </div>
                        </div>
                        
                        <div class="process-step">
                            <div class="step-number">2</div>
                            <div class="step-content">
                                <h4>Encrypted Processing</h4>
                                <p>Your report is encrypted and assigned a unique case ID for tracking.</p>
                            </div>
                        </div>
                        
                        <div class="process-step">
                            <div class="step-number">3</div>
                            <div class="step-content">
                                <h4>Risk Assessment</h4>
                                <p>Our system assesses the urgency and routes it to appropriate support services.</p>
                            </div>
                        </div>
                        
                        <div class="process-step">
                            <div class="step-number">4</div>
                            <div class="step-content">
                                <h4>Support & Follow-up</h4>
                                <p>You'll receive support based on your preferences and the nature of the incident.</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="emergency-section">
                        <div class="emergency-header">
                            <div class="emergency-icon">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                            <div class="emergency-content">
                                <h3>Need Immediate Help?</h3>
                                <p>If you're in immediate danger or need urgent support, contact these resources directly:</p>
                            </div>
                        </div>
                        
                        <div class="emergency-contacts">
                            <div class="emergency-contact">
                                <div class="contact-name">Campus Security</div>
                                <a href="tel:555-1234" class="contact-detail">(555) 123-4567</a>
                            </div>
                            
                            <div class="emergency-contact">
                                <div class="contact-name">24/7 Crisis Line</div>
                                <a href="tel:1-800-555-SAFE" class="contact-detail">1-800-555-SAFE</a>
                            </div>
                            
                            <div class="emergency-contact">
                                <div class="contact-name">Title IX Office</div>
                                <a href="tel:555-7890" class="contact-detail">(555) 789-0123</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Success Modal -->
    <div class="modal-overlay" id="successModal" style="display: none;">
        <div class="modal">
            <div class="modal-icon">
                <i class="fas fa-check"></i>
            </div>
            
            <h2 class="modal-title">Report Submitted Successfully</h2>
            
            <div class="modal-message">
                <p>Your report has been received securely. Your anonymity is protected.</p>
            </div>
            
            <div class="report-id-container">
                <p style="text-align: center; margin-bottom: 8px; font-size: 0.9rem; color: var(--gray);">
                    <i class="fas fa-key"></i> Your Report ID:
                </p>
                <div class="report-id" id="reportIdDisplay">SAFE-7X9B2P4R</div>
            </div>
            
            <div class="modal-message" id="modalPrivacyMessage">
                <p><strong>Save your Report ID</strong> to check status or provide additional information later.</p>
            </div>
            
            <div class="modal-info-section">
                <div class="info-box">
                    <h4><i class="fas fa-shield-alt"></i> What Happens Next?</h4>
                    <ul>
                        <li>Your report is now encrypted and stored securely</li>
                        <li>Support team will review your case within 24-48 hours</li>
                        <li>You can check status using your Report ID</li>
                        <li>If you provided contact info, you'll receive updates</li>
                    </ul>
                </div>
                
                <div class="info-box">
                    <h4><i class="fas fa-download"></i> Important Actions</h4>
                    <ul>
                        <li><strong>Save your Report ID</strong> - You'll need it for follow-up</li>
                        <li><strong>Take a screenshot</strong> - Or copy the ID to a safe place</li>
                        <li><strong>Check your email</strong> - For confirmation if provided</li>
                        <li><strong>Visit Help Center</strong> - For immediate support resources</li>
                    </ul>
                </div>
            </div>
            
            <div class="modal-actions">
                <button class="btn-modal btn-primary" id="copyReportId">
                    <i class="fas fa-copy"></i> Copy Report ID
                </button>
                <a href="help.php" class="btn-modal btn-secondary">
                    <i class="fas fa-life-ring"></i> Get Support Resources
                </a>
                <?php if ($user): ?>
                <a href="dashboard.php" class="btn-modal btn-secondary">
                    <i class="fas fa-tachometer-alt"></i> Go to Dashboard
                </a>
                <?php endif; ?>
                <button class="btn-modal btn-secondary" id="closeModal">
                    <i class="fas fa-times"></i> Close
                </button>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <?php include 'includes/dashboard-footer.php'; ?>

    <!-- Toast Notification Container -->
    <div id="toastContainer"></div>

    <script>
        // DOM Elements
        const anonymityOptions = document.querySelectorAll('.anonymity-option');
        const contactFields = document.getElementById('contactFields');
        const anonymityWarning = document.getElementById('anonymityWarning');
        const privacyMessage = document.getElementById('privacyMessage');
        const modalPrivacyMessage = document.getElementById('modalPrivacyMessage');
        const userDetailsInfo = document.getElementById('userDetailsInfo');
        const successModal = document.getElementById('successModal');
        const reportIdDisplay = document.getElementById('reportIdDisplay');
        const copyReportIdBtn = document.getElementById('copyReportId');
        const closeModalBtn = document.getElementById('closeModal');
        const reportForm = document.getElementById('reportForm');
        
        // Privacy messages
        const privacyMessages = {
            anonymous: 'All reports are encrypted and handled with strict confidentiality. Anonymous reports cannot be traced back to you. Your data is never shared without your explicit consent, except in cases of imminent danger to self or others as required by law.',
            partial: 'Your contact information is stored securely and only accessible to authorized support staff. Your identity is protected from public disclosure.',
            identified: 'Your full identity will be shared with the support team for direct assistance. All information is handled with strict confidentiality.'
        };
        
        const modalMessages = {
            anonymous: '<p><strong>Save your Report ID</strong> to check status or provide additional information later.</p>',
            partial: '<p><strong>Save your Report ID</strong> to track your case. The support team may contact you using the provided email.</p>',
            identified: '<p><strong>Save your Report ID</strong> to track your case. A support counselor will contact you soon using your provided contact information.</p>'
        };
        
        // Function to update anonymity settings
        function updateAnonymitySettings(anonymityType) {
            console.log('Setting anonymity to:', anonymityType);
            
            // Show/hide contact fields
            if (anonymityType === 'anonymous') {
                if (contactFields) contactFields.style.display = 'none';
                if (anonymityWarning) anonymityWarning.classList.remove('show');
                if (userDetailsInfo) userDetailsInfo.style.opacity = '0.6';
            } else {
                if (contactFields) contactFields.style.display = 'block';
                if (anonymityWarning) anonymityWarning.classList.add('show');
                if (userDetailsInfo) userDetailsInfo.style.opacity = '1';
            }
            
            // Update privacy messages
            if (privacyMessage) {
                privacyMessage.textContent = privacyMessages[anonymityType] || privacyMessages.anonymous;
            }
            
            if (modalPrivacyMessage) {
                modalPrivacyMessage.innerHTML = modalMessages[anonymityType] || modalMessages.anonymous;
            }
        }
        
        // Set up anonymity option click handlers
        anonymityOptions.forEach(option => {
            option.addEventListener('click', function(e) {
                // Don't trigger if clicking on radio button directly
                if (e.target.type === 'radio') return;
                
                // Find the radio input inside this option
                const radioInput = this.querySelector('input[type="radio"]');
                
                // Check if already active
                if (this.classList.contains('active')) {
                    return;
                }
                
                // Remove active class from all options
                anonymityOptions.forEach(opt => {
                    opt.classList.remove('active');
                });
                
                // Add active class to clicked option
                this.classList.add('active');
                
                // Check the radio button
                if (radioInput) {
                    radioInput.checked = true;
                    
                    // Trigger change event
                    const changeEvent = new Event('change', { bubbles: true });
                    radioInput.dispatchEvent(changeEvent);
                    
                    // Update settings based on selected value
                    updateAnonymitySettings(radioInput.value);
                }
            });
            
            // Also handle direct radio button changes
            const radioInput = option.querySelector('input[type="radio"]');
            if (radioInput) {
                radioInput.addEventListener('change', function(e) {
                    if (this.checked) {
                        // Update active state visually
                        anonymityOptions.forEach(opt => {
                            opt.classList.remove('active');
                        });
                        option.classList.add('active');
                        
                        // Update settings
                        updateAnonymitySettings(this.value);
                    }
                });
            }
        });
        
        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            // Set default date to today
            const incidentDateInput = document.getElementById('incidentDate');
            if (incidentDateInput) {
                incidentDateInput.value = new Date().toISOString().split('T')[0];
            }
            
            // Initialize anonymity settings
            const selectedRadio = document.querySelector('input[name="anonymity"]:checked');
            if (selectedRadio) {
                updateAnonymitySettings(selectedRadio.value);
            } else {
                // Default to anonymous
                const anonymousRadio = document.querySelector('#anonymity_anonymous');
                if (anonymousRadio) {
                    anonymousRadio.checked = true;
                    updateAnonymitySettings('anonymous');
                    
                    // Make sure the visual state matches
                    const anonymousOption = document.querySelector('.anonymity-option[data-anonymity="anonymous"]');
                    if (anonymousOption) {
                        anonymityOptions.forEach(opt => opt.classList.remove('active'));
                        anonymousOption.classList.add('active');
                    }
                }
            }
            
            // Welcome notification for logged in users
            <?php if ($user): ?>
            setTimeout(() => {
                showNotification('info', 'Welcome Back', 
                    `You're logged in as <?php echo htmlspecialchars($user['first_name']); ?>. Your details will be auto-filled for identified reports.`, 5000);
            }, 1000);
            <?php endif; ?>
            
            // Load saved form data if any
            const savedFormData = localStorage.getItem('report_form_draft');
            if (savedFormData) {
                try {
                    const data = JSON.parse(savedFormData);
                    if (data.incidentType) document.getElementById('incidentType').value = data.incidentType;
                    if (data.incidentDate) document.getElementById('incidentDate').value = data.incidentDate;
                    if (data.incidentDescription) document.getElementById('incidentDescription').value = data.incidentDescription;
                    if (data.impactStatement) document.getElementById('impactStatement').value = data.impactStatement;
                    if (data.supportNeeded) document.getElementById('supportNeeded').value = data.supportNeeded;
                    if (data.anonymity) {
                        const radio = document.querySelector(`input[name="anonymity"][value="${data.anonymity}"]`);
                        if (radio) {
                            radio.checked = true;
                            radio.dispatchEvent(new Event('change'));
                        }
                    }
                    console.log('Form data restored from draft');
                } catch (e) {
                    console.error('Failed to restore form data:', e);
                }
            }
        });
        
        // File upload handling
        const uploadArea = document.getElementById('uploadArea');
        const fileInput = document.getElementById('fileInput');
        const fileList = document.getElementById('fileList');
        let uploadedFiles = [];
        
        if (uploadArea && fileInput) {
            uploadArea.addEventListener('click', () => fileInput.click());
            
            fileInput.addEventListener('change', (e) => {
                const files = Array.from(e.target.files);
                files.forEach(file => {
                    // Basic validation
                    if (file.size > 10 * 1024 * 1024) {
                        showNotification('error', 'File Too Large', `${file.name} exceeds 10MB limit`);
                        return;
                    }
                    uploadedFiles.push(file);
                });
                renderFileList();
                fileInput.value = '';
            });
        }
        
        function renderFileList() {
            if (!fileList) return;
            fileList.innerHTML = '';
            
            uploadedFiles.forEach((file, index) => {
                const fileItem = document.createElement('div');
                fileItem.className = 'file-item';
                fileItem.innerHTML = `
                    <i class="fas fa-file file-icon"></i>
                    <div class="file-info">
                        <div class="file-name">${file.name}</div>
                        <div class="file-size">${formatFileSize(file.size)}</div>
                    </div>
                    <button type="button" class="file-remove" data-index="${index}">
                        <i class="fas fa-times"></i>
                    </button>
                `;
                fileList.appendChild(fileItem);
            });
            
            // Add remove handlers
            document.querySelectorAll('.file-remove').forEach(button => {
                button.addEventListener('click', (e) => {
                    const index = parseInt(e.currentTarget.getAttribute('data-index'));
                    uploadedFiles.splice(index, 1);
                    renderFileList();
                });
            });
        }
        
        function formatFileSize(bytes) {
            if (bytes < 1024) return bytes + ' bytes';
            else if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
            else return (bytes / 1048576).toFixed(1) + ' MB';
        }
        
        // Form submission - DEBUG VERSION
if (reportForm) {
    reportForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        
        console.log('Form submission started...');
        
        // Show loading state
        const submitBtn = document.getElementById('submitReport');
        const originalBtnText = submitBtn ? submitBtn.innerHTML : '';
        if (submitBtn) {
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            submitBtn.disabled = true;
        }
        
        // Show progress indicator
        const progressIndicator = document.getElementById('progressIndicator');
        if (progressIndicator) {
            progressIndicator.style.display = 'block';
            animateProgress();
        }
        
        // Collect form data
        const formData = new FormData(reportForm);
        
        // Debug: Log form data
        console.log('Form Data collected:');
        for (let pair of formData.entries()) {
            if (pair[0] !== 'files[]') {
                console.log(pair[0] + ': ' + pair[1]);
            }
        }
        
        // Add user ID if logged in
        <?php if ($user): ?>
        formData.append('user_id', '<?php echo $user["id"]; ?>');
        console.log('User ID added:', '<?php echo $user["id"]; ?>');
        <?php else: ?>
        console.log('No user ID - user not logged in');
        <?php endif; ?>
        
        // Add all uploaded files
        console.log('Uploaded files:', uploadedFiles.length);
        uploadedFiles.forEach(file => {
            formData.append('files[]', file);
            console.log('File added:', file.name, file.size);
        });
        
        try {
            console.log('Sending request to api/submit_report.php...');
            
            // Send to API endpoint
            const response = await fetch('api/submit_report.php', {
                method: 'POST',
                body: formData
            });
            
            console.log('Response received, status:', response.status);
            
            const result = await response.json();
            console.log('API Response:', result);
            
            if (result.success) {
                console.log('Success! Report ID:', result.report_id);
                
                // Hide progress indicator
                if (progressIndicator) {
                    progressIndicator.style.display = 'none';
                }
                
                // Show success modal with actual report ID
                showSuccessModal(result.report_id);
                
                // Show success notification
                showNotification('success', 'Report Submitted', 
                    `Report ${result.report_id} has been received securely.`, 5000);
                
                // Reset form
                reportForm.reset();
                uploadedFiles = [];
                renderFileList();
                
                // Clear saved draft
                localStorage.removeItem('report_form_draft');
                
                // Reset anonymity to default
                const anonymousRadio = document.querySelector('#anonymity_anonymous');
                if (anonymousRadio) {
                    anonymousRadio.checked = true;
                    updateAnonymitySettings('anonymous');
                }
                
                // Reset button state AFTER showing modal
                if (submitBtn) {
                    submitBtn.innerHTML = originalBtnText;
                    submitBtn.disabled = false;
                }
                
            } else {
                console.error('Submission failed:', result.message);
                
                // Hide progress indicator
                if (progressIndicator) {
                    progressIndicator.style.display = 'none';
                }
                
                // Show error
                showNotification('error', 'Submission Failed', 
                    result.message || 'Failed to submit report. Please try again.', 5000);
                
                // Re-enable submit button
                if (submitBtn) {
                    submitBtn.innerHTML = originalBtnText;
                    submitBtn.disabled = false;
                }
            }
            
        } catch (error) {
            console.error('Submission error:', error);
            
            // Hide progress indicator
            if (progressIndicator) {
                progressIndicator.style.display = 'none';
            }
            
            showNotification('error', 'Network Error', 
                'Failed to connect to server. Please check your connection and try again.', 5000);
            
            // Re-enable submit button
            if (submitBtn) {
                submitBtn.innerHTML = originalBtnText;
                submitBtn.disabled = false;
            }
        }
    });
}
// Progress animation function
// Progress animation function
function animateProgress() {
    const progressFill = document.getElementById('progressFill');
    const progressStatus = document.getElementById('progressStatus');
    const steps = document.querySelectorAll('.progress-step');
    
    // Reset animation
    if (progressFill) progressFill.style.width = '0%';
    steps.forEach(step => step.classList.remove('completed'));
    
    let progress = 0;
    const interval = setInterval(() => {
        progress += 10;
        if (progressFill) progressFill.style.width = progress + '%';
        
        if (progress >= 33) {
            steps[0].classList.add('completed');
            if (progressStatus) progressStatus.textContent = 'Encrypting data...';
        }
        if (progress >= 66) {
            steps[1].classList.add('completed');
            if (progressStatus) progressStatus.textContent = 'Generating report ID...';
        }
        if (progress >= 100) {
            steps[2].classList.add('completed');
            if (progressStatus) progressStatus.textContent = 'Finalizing submission...';
            clearInterval(interval);
        }
    }, 200);
}
        
        // Success modal functions
        function showSuccessModal(reportId) {
            if (reportIdDisplay) {
                reportIdDisplay.textContent = reportId;
            }
            if (successModal) {
                successModal.style.display = 'flex';
                document.body.style.overflow = 'hidden';
            }
        }
        
        if (copyReportIdBtn) {
            copyReportIdBtn.addEventListener('click', function() {
                if (reportIdDisplay) {
                    navigator.clipboard.writeText(reportIdDisplay.textContent)
                        .then(() => {
                            showNotification('success', 'Copied!', 'Report ID copied to clipboard', 3000);
                        })
                        .catch(err => {
                            showNotification('error', 'Failed to copy', 'Please manually copy the Report ID');
                        });
                }
            });
        }
        
        if (closeModalBtn) {
            closeModalBtn.addEventListener('click', function() {
                if (successModal) {
                    successModal.style.display = 'none';
                    document.body.style.overflow = 'auto';
                }
            });
        }
        
        // Close modal when clicking outside
        if (successModal) {
            successModal.addEventListener('click', function(e) {
                if (e.target === this) {
                    this.style.display = 'none';
                    document.body.style.overflow = 'auto';
                }
            });
        }
        
        // Toast notification system
        function showNotification(type, title, message, duration = 5000) {
            const toastContainer = document.getElementById('toastContainer');
            const toast = document.createElement('div');
            toast.className = `toast-notification ${type}`;
            toast.innerHTML = `
                <div class="toast-icon">
                    <i class="fas ${type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle'}"></i>
                </div>
                <div class="toast-content">
                    <div class="toast-title">${title}</div>
                    <div class="toast-message">${message}</div>
                </div>
                <button class="toast-close">
                    <i class="fas fa-times"></i>
                </button>
                <div class="toast-progress">
                    <div class="toast-progress-bar" style="animation-duration: ${duration}ms"></div>
                </div>
            `;
            
            toastContainer.appendChild(toast);
            
            // Show toast with animation
            setTimeout(() => toast.classList.add('show'), 10);
            
            // Close button
            const closeBtn = toast.querySelector('.toast-close');
            closeBtn.addEventListener('click', () => removeToast(toast));
            
            // Auto-remove
            setTimeout(() => removeToast(toast), duration);
        }
        
        function removeToast(toast) {
            toast.classList.remove('show');
            setTimeout(() => {
                if (toast.parentNode) {
                    toast.parentNode.removeChild(toast);
                }
            }, 300);
        }
        
        // Auto-save form data every 30 seconds
        setInterval(() => {
            const formData = {
                incidentType: document.getElementById('incidentType')?.value || '',
                incidentDate: document.getElementById('incidentDate')?.value || '',
                incidentDescription: document.getElementById('incidentDescription')?.value || '',
                impactStatement: document.getElementById('impactStatement')?.value || '',
                supportNeeded: document.getElementById('supportNeeded')?.value || '',
                anonymity: document.querySelector('input[name="anonymity"]:checked')?.value || 'anonymous'
            };
            localStorage.setItem('report_form_draft', JSON.stringify(formData));
        }, 30000);
        
        // Test function - can be removed in production
        function testAnonymityClick() {
            console.log('Testing anonymity options...');
            document.querySelectorAll('.anonymity-option').forEach((option, index) => {
                console.log(`Option ${index}:`, option.querySelector('input[type="radio"]').value);
            });
        }
        
        // Call test after 1 second (for debugging)
        setTimeout(testAnonymityClick, 1000);
    </script>
</body>
</html>