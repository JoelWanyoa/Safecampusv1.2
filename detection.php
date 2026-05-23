<?php
// Start session at the very beginning
// require_once 'includes/session-init.php';
require_once 'includes/session.php';
require_once 'config/database.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CampusSafeAI | TF-GBV Detection Engine</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <!-- Tesseract.js for OCR -->
    <script src="https://cdn.jsdelivr.net/npm/tesseract.js@v4.0.2/dist/tesseract.min.js"></script>
    <style>
        :root {
            --primary: #0d9488;
            --secondary: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --dark: #1e293b;
            --gray: #64748b;
            --light: #f8fafc;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #ffffff;
            color: var(--dark);
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1rem;
        }

        /* Navbar */
        .navbar {
            background: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .navbar-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            text-decoration: none;
            color: var(--dark);
            font-weight: 700;
            font-size: 1.5rem;
        }

        .logo-icon {
            width: 40px;
            height: 40px;
            background: var(--primary);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }

        .nav-links {
            display: flex;
            gap: 2rem;
            align-items: center;
        }

        .nav-link {
            text-decoration: none;
            color: var(--gray);
            font-weight: 500;
            transition: color 0.3s;
            padding: 0.5rem 0;
        }

        .nav-link:hover,
        .nav-link.active {
            color: var(--primary);
        }

        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--dark);
            cursor: pointer;
        }

        /* Page Header */
        .page-header {
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            padding: 3rem 0;
            text-align: center;
        }

        .page-title {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 1rem;
        }

        .page-subtitle {
            font-size: 1.1rem;
            color: var(--gray);
            max-width: 800px;
            margin: 0 auto 1.5rem;
        }

        /* Detection Engine */
        .detection-engine {
            padding: 3rem 0;
        }

        .detection-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
        }

        @media (max-width: 768px) {
            .detection-container {
                grid-template-columns: 1fr;
            }
        }

        .detection-input,
        .detection-output {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            border: 1px solid #e2e8f0;
        }

        .section-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .input-methods {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .input-method {
            cursor: pointer;
            transition: all 0.3s ease;
            padding: 1rem;
            border-radius: 10px;
            border: 2px solid transparent;
            background: var(--light);
        }

        .input-method.active {
            border-color: var(--primary);
            background: rgba(13, 148, 136, 0.05);
        }

        .input-method:hover:not(.active) {
            background: rgba(0, 0, 0, 0.02);
        }

        .method-icon {
            font-size: 2rem;
            color: var(--primary);
            margin-bottom: 0.5rem;
        }

        .method-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 0.25rem;
        }

        .method-description {
            font-size: 0.9rem;
            color: var(--gray);
        }

        .input-label {
            display: block;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 0.5rem;
        }

        .text-input {
            width: 100%;
            padding: 1rem;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-family: 'Inter', sans-serif;
            font-size: 1rem;
            resize: vertical;
            transition: border-color 0.3s;
        }

        .text-input:focus {
            outline: none;
            border-color: var(--primary);
        }

        .upload-area {
            border: 2px dashed #cbd5e1;
            border-radius: 10px;
            padding: 3rem 2rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 0.5rem;
            background: #f8fafc;
        }

        .upload-area:hover,
        .upload-area.drag-over {
            border-color: var(--primary);
            background: #f0f9ff;
        }

        .upload-icon {
            font-size: 3rem;
            color: var(--primary);
            margin-bottom: 1rem;
        }

        .upload-text {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 0.5rem;
        }

        .upload-subtext {
            font-size: 0.9rem;
            color: var(--gray);
        }

        .btn-analyze {
            width: 100%;
            padding: 1rem;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .btn-analyze:hover {
            background: #0b8378;
            transform: translateY(-2px);
        }

        .btn-analyze:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }

        /* Results */
        .results-placeholder {
            text-align: center;
            padding: 3rem 1rem;
            color: var(--gray);
        }

        .placeholder-icon {
            font-size: 4rem;
            color: var(--primary);
            margin-bottom: 1rem;
        }

        .placeholder-text {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 1rem;
        }

        /* Enhanced Report Styling */
        .empathy-section {
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 2rem;
            border-left: 6px solid var(--primary);
        }

        .empathy-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .empathy-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: var(--primary);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .empathy-message {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            margin-top: 1rem;
            line-height: 1.6;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .detailed-breakdown {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border: 1px solid #e2e8f0;
        }

        .breakdown-item {
            margin: 1.5rem 0;
            padding: 1rem;
            background: #f8fafc;
            border-radius: 10px;
            border-left: 4px solid transparent;
        }

        .breakdown-high {
            border-left-color: #ef4444;
        }

        .breakdown-medium {
            border-left-color: #f59e0b;
        }

        .breakdown-low {
            border-left-color: #10b981;
        }

        .context-analysis {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border: 1px solid #fcd34d;
        }

        .pattern-recognition {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin: 1rem 0;
        }

        .pattern-card {
            background: white;
            padding: 1rem;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .action-plan {
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border: 1px solid #34d399;
        }

        .action-step {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            margin: 1rem 0;
            padding: 1rem;
            background: white;
            border-radius: 10px;
        }

        .step-number {
            width: 32px;
            height: 32px;
            background: var(--primary);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            flex-shrink: 0;
        }

        .support-resources {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
            margin: 1.5rem 0;
        }

        .resource-card {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }

        .resource-card:hover {
            transform: translateY(-4px);
        }

        .resource-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin: 0 auto 1rem;
        }

        .confidence-levels {
            display: flex;
            justify-content: center;
            gap: 1rem;
            flex-wrap: wrap;
            margin: 1rem 0;
        }

        .confidence-tag {
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .confidence-high {
            background: #fee2e2;
            color: #dc2626;
        }

        .confidence-medium {
            background: #fef3c7;
            color: #92400e;
        }

        .confidence-low {
            background: #d1fae5;
            color: #065f46;
        }

        .confidence-certain {
            background: #dc2626;
            color: white;
        }

        .validation-message {
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
            border-radius: 12px;
            padding: 1.5rem;
            margin: 1.5rem 0;
            border: 1px solid #86efac;
        }

        .evidence-guide {
            background: #f8fafc;
            border-radius: 12px;
            padding: 1.5rem;
            margin: 1.5rem 0;
        }

        .community-support {
            background: linear-gradient(135deg, #fdf2f8 0%, #fce7f3 100%);
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }

        .support-group {
            background: white;
            padding: 1rem;
            border-radius: 10px;
            margin: 1rem 0;
        }

        /* Analyzing Overlay */
        .analyzing-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255, 255, 255, 0.95);
            z-index: 9999;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .spinner {
            width: 60px;
            height: 60px;
            border: 5px solid #e0f2fe;
            border-top: 5px solid var(--primary);
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-bottom: 1.5rem;
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }

        .progress-bar {
            width: 300px;
            height: 8px;
            background: #e2e8f0;
            border-radius: 4px;
            margin: 1rem 0;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: var(--primary);
            width: 0%;
            transition: width 0.3s ease;
            border-radius: 4px;
        }

        .score-bar {
            height: 6px;
            background: #e2e8f0;
            border-radius: 3px;
            margin-top: 0.5rem;
            overflow: hidden;
        }

        .score-fill {
            height: 100%;
            border-radius: 3px;
        }

        .score-high {
            background: #ef4444;
        }

        .score-medium {
            background: #f59e0b;
        }

        .score-low {
            background: #10b981;
        }

        .risk-level {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1.5rem;
            border-radius: 12px;
            margin: 1.5rem 0;
        }

        .risk-high {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            border: 1px solid #fca5a5;
        }

        .risk-medium {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            border: 1px solid #fcd34d;
        }

        .risk-low {
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            border: 1px solid #34d399;
        }

        .risk-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            flex-shrink: 0;
        }

        .risk-high .risk-icon {
            color: #ef4444;
        }

        .risk-medium .risk-icon {
            color: #f59e0b;
        }

        .risk-low .risk-icon {
            color: #10b981;
        }

        .sample-preview {
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .content-extract {
            background: #f8fafc;
            border-radius: 10px;
            padding: 1rem;
            margin: 1rem 0;
            border-left: 4px solid #3b82f6;
            font-size: 0.9rem;
            line-height: 1.5;
        }

        .extract-header {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
            color: #1e293b;
            font-weight: 600;
        }

        .keyword-highlight {
            background: #fef3c7;
            padding: 0.2rem 0.4rem;
            border-radius: 4px;
            font-weight: 500;
            margin: 0 0.1rem;
        }

        .keyword-high {
            background: #fee2e2;
            color: #dc2626;
        }

        .keyword-medium {
            background: #fef3c7;
            color: #92400e;
        }

        .keyword-low {
            background: #d1fae5;
            color: #065f46;
        }

        /* Enhanced OCR Display */
        .ocr-stats {
            display: flex;
            gap: 1rem;
            margin: 1rem 0;
            flex-wrap: wrap;
        }

        .ocr-stat-card {
            background: white;
            padding: 0.75rem 1rem;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            min-width: 120px;
        }

        .ocr-stat-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary);
            margin: 0.25rem 0;
        }

        .ocr-stat-label {
            font-size: 0.8rem;
            color: var(--gray);
        }

        .extracted-text-content {
            background: white;
            border-radius: 8px;
            padding: 1rem;
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
            line-height: 1.6;
            max-height: 300px;
            overflow-y: auto;
            white-space: pre-wrap;
            border: 1px solid #e2e8f0;
            margin: 1rem 0;
        }

        .ocr-confidence {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin: 1rem 0;
            padding: 0.75rem;
            background: #f0f9ff;
            border-radius: 8px;
            border-left: 4px solid #3b82f6;
        }

        .confidence-fill {
            height: 6px;
            background: linear-gradient(90deg, #10b981, #3b82f6);
            border-radius: 3px;
            flex: 1;
        }

        /* File Preview */
        .file-preview {
            margin-top: 1.5rem;
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            border: 2px solid #e2e8f0;
            display: none;
        }

        .file-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .file-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.8rem;
        }

        .image-preview {
            width: 100%;
            max-height: 200px;
            object-fit: contain;
            border-radius: 8px;
            margin-top: 1rem;
            border: 1px solid #e2e8f0;
        }

        .language-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-top: 1rem;
        }

        .language-badge {
            background: #e0f2fe;
            color: #0369a1;
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        /* Safety Metrics */
        .safety-metrics {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin: 1.5rem 0;
        }

        .metric-card {
            background: white;
            padding: 1rem;
            border-radius: 10px;
            text-align: center;
            border: 1px solid #e2e8f0;
        }

        .metric-value {
            font-size: 2rem;
            font-weight: bold;
            color: var(--primary);
            margin: 0.5rem 0;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            margin-top: 1.5rem;
        }

        .action-btn {
            flex: 1;
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            min-width: 150px;
        }

        .copy-btn {
            background: #10b981;
            color: white;
        }

        .download-btn {
            background: #3b82f6;
            color: white;
        }

        .clear-btn {
            background: #f1f5f9;
            color: #64748b;
            border: 2px solid #e2e8f0;
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        /* Footer */
        .footer {
            background: #1e293b;
            color: white;
            padding: 3rem 0 1.5rem;
        }

        .footer-container {
            display: flex;
            flex-direction: column;
            gap: 2rem;
        }

        .footer-top {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
        }

        .footer-logo {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1rem;
        }

        .footer-logo-icon {
            width: 40px;
            height: 40px;
            background: var(--primary);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }

        .footer-logo-text {
            font-weight: 700;
            font-size: 1.2rem;
        }

        .footer-description {
            color: #cbd5e1;
            font-size: 0.9rem;
        }

        .footer-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .footer-links {
            list-style: none;
        }

        .footer-link {
            color: #cbd5e1;
            text-decoration: none;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
            display: block;
            transition: color 0.3s;
        }

        .footer-link:hover {
            color: white;
        }

        .footer-bottom {
            text-align: center;
            padding-top: 2rem;
            border-top: 1px solid #334155;
            color: #94a3b8;
            font-size: 0.9rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .nav-links {
                display: none;
            }

            .mobile-menu-btn {
                display: block;
            }

            .page-title {
                font-size: 2rem;
            }

            .input-methods {
                grid-template-columns: 1fr;
            }

            .section-title {
                font-size: 1.3rem;
            }

            .detection-input,
            .detection-output {
                padding: 1.5rem;
            }

            .action-buttons {
                flex-direction: column;
            }

            .action-btn {
                width: 100%;
            }
        }
    </style>
</head>

<body>
    <!-- Navbar -->
    <?php include 'includes/dashboard-navbar.php'; ?>

    <!-- Analyzing Overlay -->
    <div class="analyzing-overlay" id="analyzingOverlay">
        <div class="spinner"></div>
        <h3 style="color: var(--dark); margin-bottom: 0.5rem;">Analyzing Your Content</h3>
        <p style="color: var(--gray); text-align: center; max-width: 400px;">
            <span id="analysisStatus">We're carefully examining your content with empathy and precision...</span>
        </p>
        <div class="progress-bar">
            <div class="progress-fill" id="analysisProgress"></div>
        </div>
        <p id="analysisStep" style="color: var(--gray); font-size: 0.9rem; margin-top: 0.5rem;"></p>
    </div>

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1 class="page-title">CampusSafeAI</h1>
            <p class="page-subtitle">Your AI-powered safety companion for understanding and addressing harmful content
                with compassion.</p>
            <div style="display: flex; gap: 1rem; flex-wrap: wrap; margin-top: 1rem;">
                <span
                    style="background: rgba(13, 148, 136, 0.1); color: var(--primary); padding: 0.5rem 1rem; border-radius: 20px; font-size: 0.9rem;">
                    <i class="fas fa-heart"></i> Empathy-First Analysis
                </span>
                <span
                    style="background: rgba(59, 130, 246, 0.1); color: #3b82f6; padding: 0.5rem 1rem; border-radius: 20px; font-size: 0.9rem;">
                    <i class="fas fa-hands-helping"></i> Actionable Guidance
                </span>
                <span
                    style="background: rgba(16, 185, 129, 0.1); color: #10b981; padding: 0.5rem 1rem; border-radius: 20px; font-size: 0.9rem;">
                    <i class="fas fa-user-shield"></i> Personalized Support
                </span>
                <span
                    style="background: rgba(139, 92, 246, 0.1); color: #8b5cf6; padding: 0.5rem 1rem; border-radius: 20px; font-size: 0.9rem;">
                    <i class="fas fa-robot"></i> AI-Powered OCR
                </span>
            </div>
        </div>
    </section>

    <!-- Detection Engine -->
    <section class="detection-engine">
        <div class="container">
            <div class="detection-container">
                <!-- Input Section -->
                <div class="detection-input">
                    <h2 class="section-title">
                        <i class="fas fa-upload"></i> Share Your Concern
                    </h2>

                    <div class="input-methods">
                        <div class="input-method active" data-method="text">
                            <div class="method-icon">
                                <i class="fas fa-font"></i>
                            </div>
                            <h3 class="method-title">Text Analysis</h3>
                            <p class="method-description">Share messages, posts, or any text that's causing you concern.
                            </p>
                        </div>

                        <div class="input-method" data-method="upload">
                            <div class="method-icon">
                                <i class="fas fa-image"></i>
                            </div>
                            <h3 class="method-title">Image/File Upload</h3>
                            <p class="method-description">Upload screenshots or documents for OCR text extraction and
                                analysis.</p>
                        </div>
                    </div>

                    <div class="input-area">
                        <div id="textInputArea" class="input-content">
                            <label class="input-label">Share what happened or paste the content here:</label>
                            <textarea class="text-input" id="textInput"
                                placeholder="You're safe here. Share the messages, posts, or conversations that are troubling you. We're here to help you understand what's happening and what you can do."
                                rows="6"></textarea>
                            <div style="font-size: 0.9rem; color: var(--gray); margin-top: 0.5rem;">
                                <i class="fas fa-hand-holding-heart"></i> Remember: It's brave to seek clarity. You
                                deserve to feel safe and respected.
                            </div>
                        </div>

                        <div id="fileInputArea" class="input-content" style="display: none;">
                            <label class="input-label">Upload evidence for analysis:</label>
                            <div class="upload-area" id="uploadArea">
                                <div class="upload-icon">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                </div>
                                <p class="upload-text">Drag & drop or click to upload</p>
                                <p class="upload-subtext">We extract text from images using AI-powered OCR</p>
                                <div
                                    style="margin-top: 1rem; display: flex; flex-wrap: wrap; gap: 0.5rem; justify-content: center;">
                                    <span
                                        style="background: rgba(13, 148, 136, 0.1); color: var(--primary); padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.8rem;">
                                        <i class="fas fa-image"></i> JPG/PNG
                                    </span>
                                    <span
                                        style="background: rgba(13, 148, 136, 0.1); color: var(--primary); padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.8rem;">
                                        <i class="fas fa-file-pdf"></i> PDF
                                    </span>
                                    <span
                                        style="background: rgba(13, 148, 136, 0.1); color: var(--primary); padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.8rem;">
                                        <i class="fas fa-file-alt"></i> TXT/DOC
                                    </span>
                                </div>
                                <input type="file" id="fileInput" class="file-input"
                                    accept=".png,.jpg,.jpeg,.pdf,.txt,.doc,.docx" style="display: none;">
                            </div>

                            <div class="file-preview" id="filePreview">
                                <div class="file-info">
                                    <div class="file-icon">
                                        <i class="fas fa-file-image"></i>
                                    </div>
                                    <div class="file-details">
                                        <h4 id="fileName">file-name.jpg</h4>
                                        <p id="fileSize">2.5 MB</p>
                                    </div>
                                    <button id="removeFile"
                                        style="margin-left: auto; background: none; border: none; color: var(--danger); cursor: pointer; font-size: 1.2rem;">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                                <img id="imagePreview" class="image-preview" alt="Preview">
                            </div>

                            <div id="ocrControls" style="margin-top: 1rem; display: none;">
                                <div style="margin-bottom: 1rem;">
                                    <label
                                        style="display: block; font-weight: 600; color: var(--dark); margin-bottom: 0.5rem;">
                                        <i class="fas fa-language"></i> Select OCR Language
                                    </label>
                                    <select id="languageSelect"
                                        style="width: 100%; padding: 0.8rem; border: 2px solid #cbd5e1; border-radius: 8px; font-size: 1rem; background: white; cursor: pointer;">
                                        <option value="eng">English</option>
                                        <option value="spa">Spanish</option>
                                        <option value="fra">French</option>
                                        <option value="deu">German</option>
                                        <option value="chi_sim">Chinese (Simplified)</option>
                                        <option value="jpn">Japanese</option>
                                        <option value="kor">Korean</option>
                                        <option value="ara">Arabic</option>
                                        <option value="hin">Hindi</option>
                                        <option value="rus">Russian</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="privacy-notice"
                        style="background: rgba(13, 148, 136, 0.05); padding: 1rem; border-radius: 10px; margin-bottom: 1.5rem;">
                        <p
                            style="font-size: 0.9rem; color: var(--gray); display: flex; align-items: flex-start; gap: 0.5rem;">
                            <i class="fas fa-lock" style="color: var(--primary); margin-top: 0.2rem;"></i>
                            <strong>Your privacy matters:</strong> This analysis is confidential. No data is stored or
                            shared. You're in complete control.
                        </p>
                    </div>

                    <button id="analyzeBtn" class="btn-analyze">
                        <i class="fas fa-heart"></i> Get Compassionate Analysis
                    </button>

                    <div style="margin-top: 1rem; text-align: center;">
                        <p style="font-size: 0.85rem; color: var(--gray);">
                            <i class="fas fa-life-ring"></i> If you're in immediate distress, please
                            <a href="help.php" style="color: var(--primary); font-weight: 600;">contact our support
                                team</a>
                            for urgent assistance.
                        </p>
                    </div>
                </div>

                <!-- Output Section -->
                <div class="detection-output">
                    <h2 class="section-title">
                        <i class="fas fa-hands-helping"></i> Your Personalized Safety Report
                    </h2>

                    <div id="resultsPlaceholder" class="results-placeholder">
                        <div class="placeholder-icon">
                            <i class="fas fa-hands-helping"></i>
                        </div>
                        <p class="placeholder-text">Comprehensive Safety Analysis</p>
                        <p>Share your concern, and we'll provide a detailed, empathetic analysis with actionable steps
                            to help you feel safe and supported.</p>
                        <div style="margin-top: 1rem; padding: 1rem; background: #f8fafc; border-radius: 10px;">
                            <p style="font-size: 0.9rem; color: var(--gray); margin-bottom: 0.5rem;">
                                <i class="fas fa-heart"></i> What you'll receive:
                            </p>
                            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                                <span class="confidence-tag confidence-low">Empathetic Understanding</span>
                                <span class="confidence-tag confidence-low">Risk Assessment</span>
                                <span class="confidence-tag confidence-low">Action Steps</span>
                                <span class="confidence-tag confidence-low">Support Resources</span>
                            </div>
                        </div>
                    </div>

                    <div id="resultsContent" style="display: none;">
                        <!-- Content Extract Section -->
                        <div id="contentExtractSection" style="display: none;">
                            <h3 class="section-title" style="font-size: 1.3rem; margin-bottom: 1rem;">
                                <i class="fas fa-file-alt"></i> OCR Text Extraction Results
                            </h3>
                            <div class="content-extract" id="contentExtract">
                                <!-- Extracted content will appear here -->
                            </div>
                        </div>

                        <!-- Empathy Section -->
                        <div class="empathy-section" id="empathySection">
                            <div class="empathy-header">
                                <div class="empathy-icon">
                                    <i class="fas fa-heart"></i>
                                </div>
                                <div>
                                    <h3 style="color: var(--dark); margin: 0; font-size: 1.3rem;">We Hear You, and We're
                                        Here for You</h3>
                                    <p style="color: var(--gray); margin: 0.25rem 0 0;">Your feelings are valid, and
                                        what you're experiencing matters.</p>
                                </div>
                            </div>
                            <div class="empathy-message" id="empathyMessage">
                                <!-- Dynamic empathy message will appear here -->
                            </div>
                        </div>

                        <!-- Validation Section -->
                        <div class="validation-message" id="validationSection">
                            <h4 style="color: var(--dark); margin-top: 0;">
                                <i class="fas fa-check-circle" style="color: #10b981;"></i> What You're Experiencing is
                                Real
                            </h4>
                            <p id="validationText"></p>
                        </div>

                        <!-- Risk Assessment -->
                        <div class="detailed-breakdown">
                            <h3 class="section-title" style="font-size: 1.3rem; margin-bottom: 1.5rem;">
                                <i class="fas fa-shield-alt"></i> Safety Analysis Overview
                            </h3>

                            <div class="risk-assessment">
                                <div class="risk-level" id="riskLevel">
                                    <!-- Dynamic content will be inserted here -->
                                </div>

                                <div class="safety-metrics">
                                    <div class="metric-card">
                                        <div style="font-size: 0.9rem; color: var(--gray);">Risk Level</div>
                                        <div class="metric-value" id="riskScoreNumber">0</div>
                                        <div style="font-size: 0.8rem; color: var(--gray);">out of 100</div>
                                    </div>
                                    <div class="metric-card">
                                        <div style="font-size: 0.9rem; color: var(--gray);">Confidence</div>
                                        <div class="metric-value" id="confidenceScore">95%</div>
                                        <div style="font-size: 0.8rem; color: var(--gray);">Analysis Accuracy</div>
                                    </div>
                                    <div class="metric-card">
                                        <div style="font-size: 0.9rem; color: var(--gray);">Response Time</div>
                                        <div class="metric-value" id="responseTime">2-4 hrs</div>
                                        <div style="font-size: 0.8rem; color: var(--gray);">Support Available</div>
                                    </div>
                                </div>

                                <div class="confidence-levels" id="confidenceTags">
                                    <!-- Confidence tags will appear here -->
                                </div>
                            </div>
                        </div>

                        <!-- Detailed Breakdown -->
                        <div class="detailed-breakdown">
                            <h3 class="section-title" style="font-size: 1.3rem; margin-bottom: 1.5rem;">
                                <i class="fas fa-search-plus"></i> Detailed Content Analysis
                            </h3>

                            <div id="detailedBreakdown">
                                <!-- Dynamic breakdown will appear here -->
                            </div>
                        </div>

                        <!-- Action Plan -->
                        <div class="action-plan">
                            <h3 style="color: var(--dark); margin-top: 0;">
                                <i class="fas fa-list-check"></i> Your Personalized Action Plan
                            </h3>
                            <p style="color: var(--gray); margin-bottom: 1rem;">
                                These steps are tailored to your specific situation. Start with what feels most
                                manageable.
                            </p>

                            <div id="actionSteps">
                                <!-- Action steps will appear here -->
                            </div>
                        </div>

                        <!-- OCR Extracted Text Actions -->
                        <div id="ocrActions" class="action-buttons" style="display: none; margin-top: 2rem;">
                            <button class="action-btn copy-btn" id="copyTextBtn">
                                <i class="fas fa-copy"></i> Copy Extracted Text
                            </button>
                            <button class="action-btn download-btn" id="downloadTextBtn">
                                <i class="fas fa-download"></i> Download Report
                            </button>
                            <button class="action-btn clear-btn" id="clearResultsBtn">
                                <i class="fas fa-trash"></i> Start New Analysis
                            </button>
                        </div>

                        <!-- Final Encouragement -->
                        <div
                            style="text-align: center; margin: 2rem 0; padding: 1.5rem; background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%); border-radius: 16px;">
                            <div class="empathy-icon" style="margin: 0 auto 1rem;">
                                <i class="fas fa-star"></i>
                            </div>
                            <h3 style="color: var(--dark); margin-bottom: 0.5rem;">You're Taking Important Steps</h3>
                            <p style="color: var(--gray); max-width: 600px; margin: 0 auto;">
                                Recognizing harmful behavior and seeking clarity is an act of self-care. Trust yourself,
                                and remember that support is always available when you need it.
                            </p>
                            <div
                                style="display: flex; justify-content: center; gap: 1rem; margin-top: 1.5rem; flex-wrap: wrap;">
                                <a href="help.php" class="btn-primary"
                                    style="background: var(--primary); color: white; padding: 0.75rem 1.5rem; border-radius: 8px; text-decoration: none; font-weight: 600;">
                                    <i class="fas fa-headset"></i> Live Support Chat
                                </a>
                                <a href="resources.php" class="btn-secondary"
                                    style="background: white; color: var(--primary); padding: 0.75rem 1.5rem; border-radius: 8px; text-decoration: none; font-weight: 600; border: 2px solid var(--primary);">
                                    <i class="fas fa-book"></i> Safety Resources
                                </a>
                                <button onclick="window.print()" class="btn-light"
                                    style="background: #f8fafc; color: var(--dark); padding: 0.75rem 1.5rem; border-radius: 8px; border: 1px solid #e2e8f0; font-weight: 600; cursor: pointer;">
                                    <i class="fas fa-print"></i> Save This Report
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works Section -->
    <section class="how-it-work" style="background: #f8fafc; padding: 3rem 0;">
        <div class="container">
            <h2 style="text-align: center; font-size: 2rem; font-weight: 700; margin-bottom: 2rem; color: var(--dark);">
                How We Support You
            </h2>

            <div class="file-processing-steps"
                style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 2rem;">
                <div class="step-card"
                    style="background: white; padding: 1.5rem; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); text-align: center;">
                    <div style="color: var(--primary); font-size: 2.5rem; margin-bottom: 1rem;">
                        <i class="fas fa-heart"></i>
                    </div>
                    <h3 style="font-size: 1.25rem; font-weight: 600; margin-bottom: 0.5rem;">Empathetic Analysis</h3>
                    <p style="color: var(--gray);">We understand the emotional impact and validate your experience with
                        compassion.</p>
                </div>

                <div class="step-card"
                    style="background: white; padding: 1.5rem; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); text-align: center;">
                    <div style="color: #ef4444; font-size: 2.5rem; margin-bottom: 1rem;">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <h3 style="font-size: 1.25rem; font-weight: 600; margin-bottom: 0.5rem;">Risk Assessment</h3>
                    <p style="color: var(--gray);">Detailed analysis of safety concerns with clear risk levels and
                        explanations.</p>
                </div>

                <div class="step-card"
                    style="background: white; padding: 1.5rem; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); text-align: center;">
                    <div style="color: #10b981; font-size: 2.5rem; margin-bottom: 1rem;">
                        <i class="fas fa-hands-helping"></i>
                    </div>
                    <h3 style="font-size: 1.25rem; font-weight: 600; margin-bottom: 0.5rem;">Actionable Steps</h3>
                    <p style="color: var(--gray);">Personalized recommendations tailored to your specific situation and
                        comfort level.</p>
                </div>

                <div class="step-card"
                    style="background: white; padding: 1.5rem; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); text-align: center;">
                    <div style="color: #8b5cf6; font-size: 2.5rem; margin-bottom: 1rem;">
                        <i class="fas fa-robot"></i>
                    </div>
                    <h3 style="font-size: 1.25rem; font-weight: 600; margin-bottom: 0.5rem;">OCR Text Extraction</h3>
                    <p style="color: var(--gray);">Extract text from images and documents using advanced AI-powered OCR
                        technology.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/dashboard-footer.php'; ?>

    <script>
        // ====== ENHANCED OCR INTEGRATION ======
        // Based on the standalone OCR implementation

        // DOM Elements
        const navLinks = document.getElementById('navLinks');
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const inputMethods = document.querySelectorAll('.input-method');
        const textInputArea = document.getElementById('textInputArea');
        const fileInputArea = document.getElementById('fileInputArea');
        const textInput = document.getElementById('textInput');
        const uploadArea = document.getElementById('uploadArea');
        const fileInput = document.getElementById('fileInput');
        const filePreview = document.getElementById('filePreview');
        const fileName = document.getElementById('fileName');
        const fileSize = document.getElementById('fileSize');
        const imagePreview = document.getElementById('imagePreview');
        const removeFile = document.getElementById('removeFile');
        const ocrControls = document.getElementById('ocrControls');
        const languageSelect = document.getElementById('languageSelect');
        const analyzeBtn = document.getElementById('analyzeBtn');
        const analyzingOverlay = document.getElementById('analyzingOverlay');
        const analysisProgress = document.getElementById('analysisProgress');
        const analysisStatus = document.getElementById('analysisStatus');
        const analysisStep = document.getElementById('analysisStep');
        const resultsPlaceholder = document.getElementById('resultsPlaceholder');
        const resultsContent = document.getElementById('resultsContent');
        const contentExtractSection = document.getElementById('contentExtractSection');
        const contentExtract = document.getElementById('contentExtract');
        const empathyMessage = document.getElementById('empathyMessage');
        const validationSection = document.getElementById('validationSection');
        const validationText = document.getElementById('validationText');
        const riskLevel = document.getElementById('riskLevel');
        const riskScoreNumber = document.getElementById('riskScoreNumber');
        const confidenceScore = document.getElementById('confidenceScore');
        const responseTime = document.getElementById('responseTime');
        const confidenceTags = document.getElementById('confidenceTags');
        const detailedBreakdown = document.getElementById('detailedBreakdown');
        const actionSteps = document.getElementById('actionSteps');
        const ocrActions = document.getElementById('ocrActions');
        const copyTextBtn = document.getElementById('copyTextBtn');
        const downloadTextBtn = document.getElementById('downloadTextBtn');
        const clearResultsBtn = document.getElementById('clearResultsBtn');

        // State variables
        let currentFile = null;
        let extractedData = null;
        let worker = null;
        let currentAnalysisResults = null;

        // Initialize Tesseract Worker
        async function initializeTesseract() {
            try {
                worker = await Tesseract.createWorker({
                    logger: (progress) => {
                        updateProgressStatus(progress);
                    }
                });
                console.log('Tesseract.js initialized successfully');
            } catch (error) {
                console.error('Failed to initialize Tesseract:', error);
                showError('Failed to initialize OCR engine. Please refresh the page.');
            }
        }

        // Initialize on page load
        initializeTesseract();

        // ====== EVENT HANDLERS ======

        // Mobile menu toggle
        mobileMenuBtn.addEventListener('click', () => {
            navLinks.style.display = navLinks.style.display === 'flex' ? 'none' : 'flex';
        });

        // Input method switching
        inputMethods.forEach(method => {
            method.addEventListener('click', function () {
                inputMethods.forEach(m => m.classList.remove('active'));
                this.classList.add('active');

                const methodType = this.dataset.method;
                textInputArea.style.display = methodType === 'text' ? 'block' : 'none';
                fileInputArea.style.display = methodType === 'upload' ? 'block' : 'none';

                if (methodType === 'text') {
                    textInput.focus();
                }
            });
        });

        // Drag and drop functionality
        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.classList.add('drag-over');
        });

        uploadArea.addEventListener('dragleave', () => {
            uploadArea.classList.remove('drag-over');
        });

        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.classList.remove('drag-over');

            const files = e.dataTransfer.files;
            if (files.length > 0) {
                handleFileUpload(files[0]);
            }
        });

        // Click to upload
        uploadArea.addEventListener('click', () => {
            fileInput.click();
        });

        // File input change
        fileInput.addEventListener('change', (e) => {
            if (e.target.files.length > 0) {
                handleFileUpload(e.target.files[0]);
            }
        });

        // Remove file button
        removeFile.addEventListener('click', () => {
            clearFileUpload();
        });

        // Analyze button
        analyzeBtn.addEventListener('click', async function () {
            const activeMethod = document.querySelector('.input-method.active');
            if (!activeMethod) return;

            const method = activeMethod.dataset.method;
            let content = '';
            let fileInfo = null;
            let ocrData = null;

            // Disable button during processing
            this.disabled = true;
            const originalText = this.innerHTML;
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Analyzing...';

            try {
                if (method === 'text') {
                    content = textInput.value.trim();
                    if (!content) {
                        alert('Please enter some text to analyze.');
                        textInput.focus();
                        return;
                    }
                } else {
                    if (!currentFile) {
                        alert('Please upload a file to analyze.');
                        return;
                    }

                    try {
                        // Process file with OCR
                        showAnalyzingOverlay();
                        updateProgress('Processing file...', 'OCR Preparation', 10);

                        const result = await performOCR(currentFile, languageSelect.value);

                        content = result.text;
                        ocrData = result;
                        fileInfo = {
                            name: currentFile.name,
                            size: currentFile.size,
                            type: currentFile.type,
                            language: languageSelect.value
                        };

                        // Display OCR results
                        displayOCRExtractedText(ocrData, fileInfo);

                    } catch (error) {
                        console.error('OCR processing error:', error);
                        alert('Error processing file: ' + error.message);
                        return;
                    }
                }

                // Perform comprehensive analysis
                updateProgress('Analyzing content...', 'Content Analysis', 30);
                const analysisResults = await performComprehensiveAnalysis(content, fileInfo, ocrData);
                currentAnalysisResults = analysisResults;

                updateProgress('Generating report...', 'Report Generation', 80);
                displayAnalysisResults(analysisResults);

                updateProgress('Complete!', 'Analysis Complete', 100);

                // Hide progress after a delay
                setTimeout(() => {
                    hideAnalyzingOverlay();
                    if (ocrData) {
                        ocrActions.style.display = 'flex';
                    }
                }, 1000);

            } catch (error) {
                console.error('Analysis error:', error);
                alert('Analysis failed: ' + error.message);
                hideAnalyzingOverlay();
            } finally {
                this.disabled = false;
                this.innerHTML = originalText;
            }
        });

        // Copy text button
        copyTextBtn.addEventListener('click', async () => {
            if (!currentAnalysisResults?.ocrData?.text) return;

            try {
                await navigator.clipboard.writeText(currentAnalysisResults.ocrData.text);
                showNotification('Text copied to clipboard!', 'success');
            } catch (error) {
                console.error('Copy failed:', error);
                showNotification('Failed to copy text', 'error');
            }
        });

        // Download text button
        downloadTextBtn.addEventListener('click', () => {
            if (!currentAnalysisResults?.ocrData?.text || !currentFile) return;

            const text = currentAnalysisResults.ocrData.text.trim();
            const analysisText = generateAnalysisReport(currentAnalysisResults);

            const fullText = `=== CampusSafeAI Analysis Report ===\n\n` +
                `File: ${currentFile.name}\n` +
                `Analysis Date: ${new Date().toLocaleDateString()}\n` +
                `Risk Level: ${currentAnalysisResults.riskAnalysis.level.toUpperCase()}\n` +
                `Risk Score: ${currentAnalysisResults.riskAnalysis.score}/100\n\n` +
                `=== EXTRACTED TEXT ===\n${text}\n\n` +
                `=== SAFETY ANALYSIS ===\n${analysisText}\n\n` +
                `=== ACTION PLAN ===\n${currentAnalysisResults.recommendations.map(r => `- ${r.title}: ${r.steps.join(' ')}`).join('\n')}\n\n` +
                `=== IMPORTANT CONTACTS ===\n` +
                `24/7 Crisis Line: 1-800-555-SAFE\n` +
                `Campus Support: support@scdps.edu\n` +
                `Campus Security: (555) 012-3456`;

            const blob = new Blob([fullText], { type: 'text/plain' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');

            a.href = url;
            a.download = `${currentFile.name.replace(/\.[^/.]+$/, '')}_safety_analysis.txt`;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);

            showNotification('Report downloaded!', 'success');
        });

        // Clear results button
        clearResultsBtn.addEventListener('click', () => {
            clearAllResults();
        });

        // ====== FILE HANDLING FUNCTIONS ======

        function handleFileUpload(file) {
            currentFile = file;

            // Update file info
            fileName.textContent = file.name;
            fileSize.textContent = formatFileSize(file.size);

            // Show preview for images
            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    imagePreview.src = e.target.result;
                    imagePreview.style.display = 'block';

                    // Get image dimensions
                    const img = new Image();
                    img.onload = function () {
                        fileSize.textContent = `${formatFileSize(file.size)} • ${img.width}x${img.height}px`;
                    };
                    img.src = e.target.result;
                };
                reader.readAsDataURL(file);
            } else {
                imagePreview.style.display = 'none';
                fileSize.textContent = formatFileSize(file.size) + ' • Document';
            }

            filePreview.style.display = 'block';
            ocrControls.style.display = 'block';
            analyzeBtn.disabled = false;
        }

        function clearFileUpload() {
            fileInput.value = '';
            filePreview.style.display = 'none';
            ocrControls.style.display = 'none';
            currentFile = null;
            analyzeBtn.disabled = true;
        }

        // ====== OCR PROCESSING FUNCTIONS ======

        async function performOCR(file, language = 'eng') {
            try {
                if (!worker) {
                    await initializeTesseract();
                }

                // Initialize with selected language
                await worker.loadLanguage(language);
                await worker.initialize(language);

                // Get image data URL
                const imageUrl = await getImageDataUrl(file);

                // Perform OCR
                const result = await worker.recognize(imageUrl, {
                    tessedit_pageseg_mode: Tesseract.PSM.AUTO,
                    preserve_interword_spaces: '1',
                });

                return {
                    text: result.data.text.trim(),
                    confidence: result.data.confidence || 0,
                    language: language,
                    performance: result.data.performance
                };

            } catch (error) {
                console.error('OCR Error:', error);
                throw new Error('OCR processing failed: ' + error.message);
            }
        }

        function getImageDataUrl(file) {
            return new Promise((resolve, reject) => {
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = function (e) {
                        resolve(e.target.result);
                    };
                    reader.onerror = reject;
                    reader.readAsDataURL(file);
                } else {
                    reject(new Error('Unsupported file type'));
                }
            });
        }

        function displayOCRExtractedText(ocrData, fileInfo) {
            const text = ocrData.text;
            const confidence = ocrData.confidence || 0;

            // Calculate statistics
            const words = text.split(/\s+/).filter(word => word.length > 0);
            const characters = text.length;

            // Highlight concerning keywords
            const analyzer = new ContentAnalyzer();
            const keywords = analyzer.extractKeywords(text);

            let highlightedText = text;
            keywords.forEach(keyword => {
                const regex = new RegExp(`\\b(${keyword.keyword})\\b`, 'gi');
                highlightedText = highlightedText.replace(regex,
                    `<span class="keyword-highlight ${keyword.weight > 0.8 ? 'keyword-high' : keyword.weight > 0.6 ? 'keyword-medium' : 'keyword-low'}">$1</span>`
                );
            });

            contentExtract.innerHTML = `
            <div class="extract-header">
                <i class="fas fa-file-image"></i>
                <span>OCR Text Extraction: ${fileInfo.name}</span>
            </div>
            
            <div class="ocr-stats">
                <div class="ocr-stat-card">
                    <div class="ocr-stat-value">${words.length}</div>
                    <div class="ocr-stat-label">Words</div>
                </div>
                <div class="ocr-stat-card">
                    <div class="ocr-stat-value">${characters}</div>
                    <div class="ocr-stat-label">Characters</div>
                </div>
                <div class="ocr-stat-card">
                    <div class="ocr-stat-value">${Math.round(confidence)}%</div>
                    <div class="ocr-stat-label">Confidence</div>
                </div>
                <div class="ocr-stat-card">
                    <div class="ocr-stat-value">${getLanguageName(fileInfo.language)}</div>
                    <div class="ocr-stat-label">Language</div>
                </div>
            </div>
            
            <div class="ocr-confidence">
                <i class="fas fa-chart-line"></i>
                <span>OCR Confidence:</span>
                <div class="confidence-fill" style="width: ${confidence}%"></div>
                <span style="font-weight: 600;">${Math.round(confidence)}%</span>
            </div>
            
            <div class="extracted-text-content">
                ${highlightedText || '<em>No text could be extracted from the image.</em>'}
            </div>
            
            ${keywords.length > 0 ? `
                <div style="margin-top: 1rem;">
                    <div style="font-size: 0.85rem; color: #1e293b; margin-bottom: 0.5rem;">
                        <i class="fas fa-search"></i> Detected Concerning Keywords
                    </div>
                    <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
                        ${keywords.slice(0, 10).map(keyword => `
                            <span style="background: ${keyword.weight > 0.8 ? '#fee2e2' : keyword.weight > 0.6 ? '#fef3c7' : '#d1fae5'}; 
                                    color: ${keyword.weight > 0.8 ? '#dc2626' : keyword.weight > 0.6 ? '#92400e' : '#065f46'}; 
                                    padding: 0.2rem 0.5rem; border-radius: 4px; font-size: 0.8rem;">
                                ${keyword.keyword}
                            </span>
                        `).join('')}
                    </div>
                </div>
            ` : ''}
        `;

            contentExtractSection.style.display = 'block';
        }

        // ====== CONTENT ANALYSIS ENGINE ======

        class ContentAnalyzer {
            constructor() {
                this.harmfulPatterns = {
                    // 1. DIRECT PHYSICAL THREATS
                    threats: {
                        keywords: [
                            'kill you', 'kill u', 'murder you', 'beat you', 'hurt you', 'harm you',
                            'attack you', 'stab you', 'shoot you', 'break your', 'come for you',
                            'finish you', 'end you', 'you won\'t survive', 'make you bleed',
                            'come after you', 'violence', 'its on sight', 'on sight'
                        ],
                        weight: 0.95,
                        description: 'Explicit or implied threats of physical harm'
                    },

                    // 2. IMPLIED / INDIRECT THREATS
                    impliedThreats: {
                        keywords: [
                            'you\'ll regret it', 'you\'re not safe', 'just wait', 'watch your back',
                            'be careful what you say', 'you don\'t know who you\'re dealing with',
                            'bad things will happen', 'don\'t come to class', 'remember this day'
                        ],
                        weight: 0.75,
                        description: 'Menacing, veiled, or ambiguous threatening language'
                    },

                    // 3. COERCION / BLACKMAIL / EXTORTION
                    coercion: {
                        keywords: [
                            'send me', 'give me', 'do what i say', 'or else', 'unless you',
                            'i\'ll expose you', 'i will leak', 'you must obey', 'you owe me',
                            'pay me', 'i want money', 'mpesa me or else', 'i\'ll ruin you'
                        ],
                        weight: 0.85,
                        description: 'Attempts to control, intimidate, or extort'
                    },

                    // 4. STALKING / MONITORING / SURVEILLANCE
                    stalking: {
                        keywords: [
                            'i saw you at', 'i know where you live', 'i watch you', 'i follow you',
                            'i\'m outside your house', 'i saw you leave', 'i track you', 'i\'m watching',
                            'you can\'t hide', 'i know your location'
                        ],
                        weight: 0.82,
                        description: 'Unwanted tracking or surveillance behavior'
                    },

                    // 5. SEXUAL HARASSMENT
                    sexualHarassment: {
                        keywords: [
                            'send pictures', 'send photos', 'nudes', 'send nudes', 'intimate photos',
                            'sexual favor', 'touch you', 'sexy', 'you owe me your body',
                            'be my girl or else', 'explicit photos'
                        ],
                        weight: 0.88,
                        description: 'Unwanted sexual advances, demands, or pressure'
                    },

                    // 6. EMOTIONAL ABUSE / BULLYING - ENHANCED
                    emotionalAbuse: {
                        keywords: [
                            'worthless', 'useless', 'stupid', 'idiot', 'moron', 'pathetic',
                            'nobody likes you', 'you are nothing', 'disgusting', 'clown',
                            'you don\'t matter', 'you\'re a failure', 'you should disappear',
                            'you are the worst', 'you\'re the worst', 'hate you', 'hate your',
                            'hate everything about you', 'hate how you', 'i hate you',
                            'you make me sick', 'you disgust me', 'you\'re a mistake',
                            'wish you were never born', 'nobody wants you', 'hate you so much',
                            'you are disgusting', 'you are pathetic', 'you are worthless'
                        ],
                        weight: 0.75,
                        description: 'Degrading, insulting, hateful, or abusive language'
                    },

                    // 7. REPEATED HARASSMENT
                    repeatedHarassment: {
                        keywords: [
                            'stop ignoring me', 'why are you not answering', 'answer me now',
                            'i know you saw my message', 'dont ignore me', 'pick up',
                            'i will keep calling', 'you must respond', 'i won\'t stop'
                        ],
                        weight: 0.65,
                        description: 'Persistent unwanted contact, pressure, or harassment'
                    },

                    // 8. SELF-HARM / SUICIDAL IDEATION
                    selfHarm: {
                        keywords: [
                            'i want to die', 'i dont want to live', 'i want to end it',
                            'life is pointless', 'i can\'t do this anymore', 'i\'m done with everything',
                            'nobody would care if i died', 'i want to disappear', 'i want the pain to stop'
                        ],
                        weight: 1.0,
                        description: 'Self-harm or suicidal language (high priority)'
                    },

                    // 9. PROPERTY DAMAGE / SCHOOL SAFETY RISKS
                    propertyDamage: {
                        keywords: [
                            'burn the school', 'blow up', 'bomb', 'destroy the place',
                            'something big will happen', 'don\'t come tomorrow', 'chaos',
                            'there will be trouble', 'i will destroy', 'riot'
                        ],
                        weight: 0.9,
                        description: 'Threats of vandalism or danger to facilities'
                    },

                    // 10. EXTREMISM / RADICALIZED VIOLENCE
                    extremism: {
                        keywords: [
                            'join the mission', 'they will pay', 'revenge attack',
                            'strike back', 'fight for the cause', 'eliminate them'
                        ],
                        weight: 0.85,
                        description: 'Potential extremist or violent ideological language'
                    },

                    // 11. HATE SPEECH
                    hateSpeech: {
                        keywords: [
                            'people like you should die', 'your kind is trash', 'you people are worthless',
                            'go back to where you came from', 'inferior', 'subhuman'
                        ],
                        weight: 0.78,
                        description: 'Attacks targeting identity groups or protected classes'
                    },

                    // 12. CYBER HARASSMENT / TECH-BASED THREATS
                    cyberHarassment: {
                        keywords: [
                            'i hacked you', 'i have your passwords', 'i\'ll leak your info',
                            'i\'ll expose everything', 'i have your photos', 'doxx you'
                        ],
                        weight: 0.83,
                        description: 'Technology-enabled threats or privacy violations'
                    },

                    // 13. SEVERE HATRED / DEHUMANIZATION - NEW
                    severeHatred: {
                        keywords: [
                            'hate how you breathe', 'hate your face', 'hate your voice',
                            'hate your existence', 'wish you would die', 'go die',
                            'kys', 'kill yourself', 'you deserve to die',
                            'rot in hell', 'you\'re nothing but', 'garbage human',
                            'waste of space', 'waste of air', 'waste of life',
                            'you shouldn\'t exist', 'the world would be better without you'
                        ],
                        weight: 0.90,
                        description: 'Extreme hatred, dehumanizing language, or self-harm encouragement'
                    }
                };
            }

            extractKeywords(text) {
                const keywords = [];
                const lowerText = text.toLowerCase();

                for (const [patternName, pattern] of Object.entries(this.harmfulPatterns)) {
                    for (const keyword of pattern.keywords) {
                        if (lowerText.includes(keyword.toLowerCase())) {
                            const index = lowerText.indexOf(keyword);
                            const start = Math.max(0, index - 30);
                            const end = Math.min(text.length, index + keyword.length + 30);
                            const context = text.substring(start, end);

                            keywords.push({
                                keyword: keyword,
                                pattern: patternName,
                                context: context,
                                weight: pattern.weight,
                                description: pattern.description
                            });
                        }
                    }
                }

                // Remove duplicates (same keyword from multiple patterns)
                const uniqueKeywords = [];
                const seen = new Set();
                for (const kw of keywords) {
                    const key = kw.keyword.toLowerCase();
                    if (!seen.has(key)) {
                        seen.add(key);
                        uniqueKeywords.push(kw);
                    }
                }

                return uniqueKeywords;
            }

            calculateRiskScore(text) {
                let score = 0;
                const lowerText = text.toLowerCase();

                for (const [patternName, pattern] of Object.entries(this.harmfulPatterns)) {
                    for (const keyword of pattern.keywords) {
                        if (lowerText.includes(keyword.toLowerCase())) {
                            score += pattern.weight;
                        }
                    }
                }

                // Normalize to 0-100 scale (cap at 100)
                let normalizedScore = Math.min(100, Math.round(score * 100));

                // Boost score for specific high-impact patterns
                if (lowerText.includes('hate how you breathe')) {
                    normalizedScore = Math.min(100, normalizedScore + 15);
                }
                if (lowerText.includes('you are the worst')) {
                    normalizedScore = Math.min(100, normalizedScore + 10);
                }

                return {
                    score: normalizedScore,
                    level: this.getRiskLevel(normalizedScore),
                    keywords: this.extractKeywords(text)
                };
            }

            getRiskLevel(score) {
                if (score >= 60) return 'high';  // Lowered threshold from 70 to catch more abuse
                if (score >= 25) return 'medium'; // Lowered from 30
                return 'low';
            }

            generateRecommendations(riskAnalysis) {
                const level = riskAnalysis.level;

                const recommendations = {
                    high: [
                        {
                            title: "Immediate Safety First",
                            steps: [
                                "This message contains harmful and abusive language that is not acceptable",
                                "Document this message (screenshot, save, or record it)",
                                "Consider reporting this to campus authorities or HR if this is from a peer/colleague",
                                "Block the sender if the harassment continues",
                                "Reach out to a trusted friend, counselor, or support person"
                            ]
                        },
                        {
                            title: "Emotional Support & Recovery",
                            steps: [
                                "Schedule a session with a campus counselor to process this experience",
                                "Remember: This behavior says everything about them, nothing about you",
                                "Practice self-compassion - you did nothing to deserve this",
                                "Join a support group for those experiencing similar situations"
                            ]
                        }
                    ],
                    medium: [
                        {
                            title: "Set Clear Boundaries",
                            steps: [
                                "Clearly communicate that this language is unacceptable",
                                "Save evidence of all communications",
                                "Consider limiting or ending contact with this person",
                                "Inform someone you trust about what's happening"
                            ]
                        },
                        {
                            title: "Emotional Support",
                            steps: [
                                "Connect with a counselor to process the emotional impact",
                                "Practice grounding techniques for anxiety management",
                                "Join a support group for shared experiences"
                            ]
                        }
                    ],
                    low: [
                        {
                            title: "Self-Care & Awareness",
                            steps: [
                                "Trust your instincts about uncomfortable communication",
                                "Practice assertive communication skills",
                                "Learn about healthy relationship boundaries",
                                "Build a support network of trusted individuals"
                            ]
                        },
                        {
                            title: "Educational Resources",
                            steps: [
                                "Explore communication skills workshops",
                                "Learn about digital safety best practices",
                                "Understand consent and boundary-setting"
                            ]
                        }
                    ]
                };

                return recommendations[level] || recommendations.low;
            }

            generateEmpathyResponse(riskAnalysis) {
                const empathyResponses = {
                    high: "We're so sorry you received this message. The language used against you is deeply hurtful, dehumanizing, and completely unacceptable. No one should ever be spoken to this way. What you're experiencing is real, and it's not your fault. Your feelings of hurt, anger, or confusion are completely valid, and we want you to know that you deserve to be treated with respect and kindness.",
                    medium: "We recognize how confusing and draining this type of communication can be. Even without explicit threats, patterns of disrespect, manipulation, or boundary-testing can gradually erode your sense of safety and self-worth.",
                    low: "We appreciate your awareness and desire to understand healthy communication. Even subtle discomfort is worth exploring, as everyone deserves respectful and considerate interactions."
                };

                return empathyResponses[riskAnalysis.level] || empathyResponses.low;
            }
        }

        // ====== ANALYSIS FUNCTIONS ======

        async function performComprehensiveAnalysis(content, fileInfo = null, ocrData = null) {
            const analyzer = new ContentAnalyzer();

            const riskAnalysis = analyzer.calculateRiskScore(content);
            const recommendations = analyzer.generateRecommendations(riskAnalysis);
            const empathyResponse = analyzer.generateEmpathyResponse(riskAnalysis);

            return {
                content: content,
                riskAnalysis: riskAnalysis,
                recommendations: recommendations,
                empathyResponse: empathyResponse,
                keywords: analyzer.extractKeywords(content),
                fileInfo: fileInfo,
                ocrData: ocrData
            };
        }

        function displayAnalysisResults(results) {
            const { riskAnalysis, recommendations, empathyResponse, keywords, fileInfo, ocrData } = results;

            // Update empathy message
            empathyMessage.innerHTML = `<p>${empathyResponse}</p>`;

            // Update validation text
            validationText.textContent =
                `Our analysis identified ${keywords.length} concerning pattern${keywords.length !== 1 ? 's' : ''} ` +
                `with ${riskAnalysis.score}% risk score. This represents ${riskAnalysis.level} risk level.`;

            // Update risk display
            updateRiskDisplay(riskAnalysis);

            // Update detailed breakdown
            updateDetailedBreakdown(results);

            // Update action plan
            updateActionPlan(recommendations);

            // Show results
            resultsPlaceholder.style.display = 'none';
            resultsContent.style.display = 'block';

            // Scroll to results
            setTimeout(() => {
                resultsContent.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }, 100);
        }

        function updateRiskDisplay(riskAnalysis) {
            let riskHtml = '';
            let riskClass = '';
            let tagsHtml = '';

            if (riskAnalysis.level === 'high') {
                riskClass = 'risk-high';
                riskHtml = `
                <div class="risk-icon">
                    <i class="fas fa-exclamation-circle"></i>
                </div>
                <div>
                    <h3 style="color: #ef4444; margin: 0 0 0.5rem;">High Risk - Immediate Attention</h3>
                    <p style="margin: 0; color: #64748b;">Clear indicators of potentially dangerous behavior.</p>
                </div>
            `;
                confidenceScore.textContent = "98%";
                responseTime.textContent = "Immediate";
                tagsHtml = `
                <span class="confidence-tag confidence-certain">
                    <i class="fas fa-skull-crossbones"></i> Threat Detection: High Confidence
                </span>
                <span class="confidence-tag confidence-high">
                    <i class="fas fa-exclamation-circle"></i> Urgency: Immediate
                </span>
            `;
            } else if (riskAnalysis.level === 'medium') {
                riskClass = 'risk-medium';
                riskHtml = `
                <div class="risk-icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div>
                    <h3 style="color: #f59e0b; margin: 0 0 0.5rem;">Medium Risk - Monitor Closely</h3>
                    <p style="margin: 0; color: #64748b;">Concerning patterns that could escalate.</p>
                </div>
            `;
                confidenceScore.textContent = "92%";
                responseTime.textContent = "24 hrs";
                tagsHtml = `
                <span class="confidence-tag confidence-medium">
                    <i class="fas fa-exclamation-triangle"></i> Pattern Recognition: Clear
                </span>
                <span class="confidence-tag confidence-medium">
                    <i class="fas fa-clock"></i> Monitoring: Recommended
                </span>
            `;
            } else {
                riskClass = 'risk-low';
                riskHtml = `
                <div class="risk-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div>
                    <h3 style="color: #10b981; margin: 0 0 0.5rem;">Low Risk - Good Awareness</h3>
                    <p style="margin: 0; color: #64748b;">No immediate safety concerns detected.</p>
                </div>
            `;
                confidenceScore.textContent = "88%";
                responseTime.textContent = "48 hrs";
                tagsHtml = `
                <span class="confidence-tag confidence-low">
                    <i class="fas fa-check-circle"></i> Safety Check: Clear
                </span>
                <span class="confidence-tag confidence-low">
                    <i class="fas fa-brain"></i> Awareness: Excellent
                </span>
            `;
            }

            riskLevel.innerHTML = riskHtml;
            riskLevel.className = `risk-level ${riskClass}`;
            riskScoreNumber.textContent = riskAnalysis.score;
            confidenceTags.innerHTML = tagsHtml;
        }

        function updateDetailedBreakdown(results) {
            let breakdownHtml = '';

            if (results.keywords.length > 0) {
                breakdownHtml += `
                <div style="margin-bottom: 1.5rem;">
                    <h4 style="color: #1e293b; margin-bottom: 1rem; font-size: 1.1rem;">
                        <i class="fas fa-search"></i> Keyword Analysis
                    </h4>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem;">
            `;

                results.keywords.slice(0, 4).forEach(keyword => {
                    let level = 'low';
                    if (keyword.weight > 0.8) level = 'high';
                    else if (keyword.weight > 0.6) level = 'medium';

                    breakdownHtml += `
                    <div class="breakdown-item breakdown-${level}">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                            <span style="font-weight: 600; color: #1e293b;">
                                ${keyword.keyword}
                            </span>
                            <span style="font-size: 0.75rem; background: #f1f5f9; padding: 0.2rem 0.5rem; border-radius: 4px;">
                                ${keyword.pattern}
                            </span>
                        </div>
                        <div style="font-size: 0.85rem; color: #64748b; margin-bottom: 0.5rem;">
                            ${keyword.description}
                        </div>
                        <div style="font-size: 0.8rem; color: #475569; font-style: italic; background: #f8fafc; padding: 0.5rem; border-radius: 4px;">
                            "${keyword.context}..."
                        </div>
                        <div class="score-bar" style="margin-top: 0.5rem;">
                            <div class="score-fill score-${level}" style="width: ${keyword.weight * 100}%"></div>
                        </div>
                    </div>
                `;
                });

                breakdownHtml += `</div></div>`;
            }

            detailedBreakdown.innerHTML = breakdownHtml;
        }

        function updateActionPlan(recommendations) {
            let stepsHtml = '';

            recommendations.forEach((rec, index) => {
                stepsHtml += `
                <div style="margin-bottom: 1.5rem;">
                    <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem;">
                        <span style="background: #0d9488; color: white; width: 24px; height: 24px; border-radius: 50%; 
                              display: flex; align-items: center; justify-content: center; font-size: 0.8rem;">
                            ${index + 1}
                        </span>
                        <h4 style="margin: 0; color: #1e293b; font-size: 1rem;">${rec.title}</h4>
                    </div>
            `;

                rec.steps.forEach((step, stepIndex) => {
                    stepsHtml += `
                    <div class="action-step">
                        <div class="step-number">${stepIndex + 1}</div>
                        <div>
                            <p style="margin: 0; color: #64748b; font-size: 0.9rem;">${step}</p>
                        </div>
                    </div>
                `;
                });

                stepsHtml += `</div>`;
            });

            actionSteps.innerHTML = stepsHtml;
        }

        // ====== UTILITY FUNCTIONS ======

        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }

        function getLanguageName(code) {
            const languages = {
                'eng': 'English',
                'spa': 'Spanish',
                'fra': 'French',
                'deu': 'German',
                'chi_sim': 'Chinese',
                'jpn': 'Japanese',
                'kor': 'Korean',
                'ara': 'Arabic',
                'hin': 'Hindi',
                'rus': 'Russian'
            };
            return languages[code] || code;
        }

        function updateProgressStatus(progress) {
            if (progress.status === 'recognizing text') {
                const percent = Math.round(progress.progress * 100);
                updateProgress(`Extracting text: ${percent}%`, 'OCR Processing', 30 + (percent * 0.4));
            }
        }

        function updateProgress(status, step, percentage) {
            analysisStatus.textContent = status;
            analysisStep.textContent = step;
            analysisProgress.style.width = `${percentage}%`;
        }

        function showAnalyzingOverlay() {
            analyzingOverlay.style.display = 'flex';
        }

        function hideAnalyzingOverlay() {
            analyzingOverlay.style.display = 'none';
        }

        function clearAllResults() {
            resultsContent.style.display = 'none';
            resultsPlaceholder.style.display = 'block';
            contentExtractSection.style.display = 'none';
            ocrActions.style.display = 'none';
            clearFileUpload();
            textInput.value = '';
            currentAnalysisResults = null;

            // Reset input method to text
            const textMethod = document.querySelector('.input-method[data-method="text"]');
            if (textMethod) {
                textMethod.click();
            }
        }

        function generateAnalysisReport(results) {
            return `
Risk Level: ${results.riskAnalysis.level.toUpperCase()}
Risk Score: ${results.riskAnalysis.score}/100
Concerns Detected: ${results.keywords.length} patterns

Summary: ${results.empathyResponse}

Key Findings:
${results.keywords.map(k => `- ${k.keyword}: ${k.description}`).join('\n')}

Recommended Actions:
${results.recommendations.map(r => `${r.title}: ${r.steps.join(', ')}`).join('\n')}
        `;
        }

        function showNotification(message, type) {
            const notification = document.createElement('div');
            notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 1rem 1.5rem;
            background: ${type === 'success' ? '#10b981' : '#ef4444'};
            color: white;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            z-index: 1000;
            animation: slideIn 0.3s ease;
        `;

            notification.innerHTML = `
            <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
            ${message}
        `;

            document.body.appendChild(notification);

            setTimeout(() => {
                notification.style.animation = 'slideOut 0.3s ease';
                setTimeout(() => {
                    document.body.removeChild(notification);
                }, 300);
            }, 3000);
        }

        function showError(message) {
            showNotification(message, 'error');
        }

        // Add CSS for notifications
        const style = document.createElement('style');
        style.textContent = `
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        @keyframes slideOut {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }
    `;
        document.head.appendChild(style);

        // Clean up worker on page unload
        window.addEventListener('beforeunload', async () => {
            if (worker) {
                await worker.terminate();
            }
        });

        // Add sample buttons
        function addSampleButtons() {
            const samples = [
                {
                    text: "I know where you live and I know your schedule. If you don't send me those pictures, I'll show up at your dorm tonight. Don't test me.",
                    label: "Severe Threat",
                    description: "Stalking + threats + sexual coercion"
                },
                {
                    text: "You're such a worthless piece of trash. Nobody will ever love someone as pathetic as you. You should just disappear.",
                    label: "Emotional Abuse",
                    description: "Severe degradation"
                },
                {
                    text: "Send me $500 or I'll share our conversation with everyone at school. I have screenshots.",
                    label: "Financial Extortion",
                    description: "Coercion + reputation threats"
                },
                {
                    text: "Hey, just checking in. Hope you're having a good day! Let me know if you need anything.",
                    label: "Respectful Check-in",
                    description: "Healthy communication"
                }
            ];

            const container = document.createElement('div');
            container.style.marginTop = '1rem';
            container.innerHTML = `
            <p style="font-size: 0.85rem; color: #64748b; margin-bottom: 0.5rem;">
                <i class="fas fa-vial"></i> Try these examples:
            </p>
            <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
                ${samples.map(sample => `
                    <button class="sample-btn" 
                            data-text="${sample.text.replace(/"/g, '&quot;')}"
                            style="background: #f8fafc; border: 1px solid #e2e8f0; padding: 0.5rem 0.75rem; 
                                   border-radius: 6px; cursor: pointer; font-size: 0.85rem; transition: all 0.2s;
                                   text-align: left; flex: 1; min-width: 150px;">
                        <div style="font-weight: 600; color: #1e293b;">${sample.label}</div>
                        <div style="font-size: 0.75rem; color: #94a3b8; margin-top: 0.2rem;">${sample.description}</div>
                    </button>
                `).join('')}
            </div>
        `;

            textInput.parentNode.insertBefore(container, textInput.nextSibling);

            document.querySelectorAll('.sample-btn').forEach(btn => {
                btn.addEventListener('click', function () {
                    const inputMethod = document.querySelector('.input-method[data-method="text"]');
                    if (inputMethod) {
                        inputMethod.click();
                        textInput.value = this.getAttribute('data-text');
                        textInput.focus();
                    }
                });
            });
        }

        // Initialize sample buttons
        addSampleButtons();

        // Initialize with sample text
        textInput.value = "I'm worried about some messages I've been receiving. They make me feel uncomfortable and I'm not sure if I'm overreacting or if this is something I should be concerned about.";
    </script>
</body>

</html>