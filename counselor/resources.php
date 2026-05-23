<?php
require_once '../includes/session.php';
require_once '../config/database.php';
requireCounselorOrAdmin();

$database = new Database();
$db = $database->getConnection();
$user = getCurrentUser($db);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resources | SCDPS - Samburu TVC Edition Counselor</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .resources-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-top: 1.5rem;
        }
        
        .resource-card {
            background: white;
            border-radius: var(--radius);
            padding: 1.5rem;
            box-shadow: var(--shadow);
            border: 1px solid #f1f5f9;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .resource-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }
        
        .resource-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            margin-bottom: 1rem;
        }
        
        .resource-category {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 500;
            margin-bottom: 0.5rem;
        }
        
        .category-guide { background: rgba(59, 130, 246, 0.1); color: #1d4ed8; }
        .category-template { background: rgba(34, 197, 94, 0.1); color: #166534; }
        .category-tool { background: rgba(168, 85, 247, 0.1); color: #7c3aed; }
        .category-reference { background: rgba(245, 158, 11, 0.1); color: #92400e; }
        .category-training { background: rgba(239, 68, 68, 0.1); color: #991b1b; }
        
        .resource-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-top: 1rem;
        }
        
        .resource-tag {
            background: #f3f4f6;
            color: #6b7280;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.75rem;
        }
        
        .search-box {
            background: white;
            padding: 1.5rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            margin-bottom: 1.5rem;
        }
        
        .search-form {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 1rem;
        }
        
        .quick-links {
            background: white;
            padding: 1.5rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            margin-bottom: 1.5rem;
        }
        
        .links-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .link-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 8px;
            text-decoration: none;
            color: var(--dark);
            transition: background 0.3s ease;
        }
        
        .link-item:hover {
            background: var(--primary);
            color: white;
        }
        
        .link-icon {
            width: 40px;
            height: 40px;
            background: var(--primary);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <?php include 'includes/navbar.php'; ?>

    <!-- Content -->
    <section class="dashboard-content">
        <div class="container">
            <div class="dashboard-header">
                <h1><i class="fas fa-life-ring"></i> Counselor Resources</h1>
                <p>Tools, guides, and references for effective counseling support</p>
            </div>
            
            <!-- Quick Links -->
            <div class="quick-links">
                <h3><i class="fas fa-bolt"></i> Quick Access</h3>
                <div class="links-grid">
                    <a href="#trauma-informed" class="link-item">
                        <div class="link-icon">
                            <i class="fas fa-heart"></i>
                        </div>
                        <div>
                            <strong>Trauma-Informed Care</strong>
                            <small>Guides & Protocols</small>
                        </div>
                    </a>
                    
                    <a href="#crisis-intervention" class="link-item">
                        <div class="link-icon">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <div>
                            <strong>Crisis Intervention</strong>
                            <small>Emergency Protocols</small>
                        </div>
                    </a>
                    
                    <a href="#documentation" class="link-item">
                        <div class="link-icon">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <div>
                            <strong>Documentation</strong>
                            <small>Templates & Forms</small>
                        </div>
                    </a>
                    
                    <a href="#legal" class="link-item">
                        <div class="link-icon">
                            <i class="fas fa-gavel"></i>
                        </div>
                        <div>
                            <strong>Legal Resources</strong>
                            <small>Policies & Compliance</small>
                        </div>
                    </a>
                </div>
            </div>
            
            <!-- Search -->
            <div class="search-box">
                <form class="search-form">
                    <div>
                        <input type="text" placeholder="Search resources (guides, templates, protocols...)" 
                               class="form-control">
                    </div>
                    <div>
                        <select class="form-control">
                            <option value="">All Categories</option>
                            <option value="guide">Guides</option>
                            <option value="template">Templates</option>
                            <option value="tool">Tools</option>
                            <option value="reference">References</option>
                            <option value="training">Training</option>
                        </select>
                    </div>
                    <div>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Search
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Resources Grid -->
            <div class="resources-grid">
                <!-- Resource 1 -->
                <div class="resource-card">
                    <div class="resource-icon" style="background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);">
                        <i class="fas fa-book"></i>
                    </div>
                    <span class="resource-category category-guide">Guide</span>
                    <h4>Trauma-Informed Counseling Guide</h4>
                    <p>Comprehensive guide for providing trauma-informed care to survivors of TF-GBV.</p>
                    <div class="resource-tags">
                        <span class="resource-tag">TF-GBV</span>
                        <span class="resource-tag">Trauma</span>
                        <span class="resource-tag">Best Practices</span>
                    </div>
                    <div style="margin-top: 1rem;">
                        <a href="#" class="btn btn-primary btn-sm">
                            <i class="fas fa-download"></i> Download PDF
                        </a>
                        <a href="#" class="btn-link" style="margin-left: 1rem;">
                            <i class="fas fa-eye"></i> Preview
                        </a>
                    </div>
                </div>
                
                <!-- Resource 2 -->
                <div class="resource-card">
                    <div class="resource-icon" style="background: linear-gradient(135deg, #10b981 0%, #047857 100%);">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <span class="resource-category category-template">Template</span>
                    <h4>Case Progress Report Template</h4>
                    <p>Standardized template for documenting case progress and interventions.</p>
                    <div class="resource-tags">
                        <span class="resource-tag">Documentation</span>
                        <span class="resource-tag">Reporting</span>
                        <span class="resource-tag">Compliance</span>
                    </div>
                    <div style="margin-top: 1rem;">
                        <a href="#" class="btn btn-success btn-sm">
                            <i class="fas fa-download"></i> Download DOCX
                        </a>
                    </div>
                </div>
                
                <!-- Resource 3 -->
                <div class="resource-card">
                    <div class="resource-icon" style="background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);">
                        <i class="fas fa-tools"></i>
                    </div>
                    <span class="resource-category category-tool">Tool</span>
                    <h4>Risk Assessment Tool</h4>
                    <p>Interactive tool for assessing and documenting risk levels in TF-GBV cases.</p>
                    <div class="resource-tags">
                        <span class="resource-tag">Assessment</span>
                        <span class="resource-tag">Risk</span>
                        <span class="resource-tag">Safety</span>
                    </div>
                    <div style="margin-top: 1rem;">
                        <a href="#" class="btn btn-secondary btn-sm">
                            <i class="fas fa-external-link-alt"></i> Open Tool
                        </a>
                    </div>
                </div>
                
                <!-- Resource 4 -->
                <div class="resource-card">
                    <div class="resource-icon" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                        <i class="fas fa-gavel"></i>
                    </div>
                    <span class="resource-category category-reference">Reference</span>
                    <h4>Legal & Ethical Guidelines</h4>
                    <p>Reference for legal obligations, reporting requirements, and ethical considerations.</p>
                    <div class="resource-tags">
                        <span class="resource-tag">Legal</span>
                        <span class="resource-tag">Ethics</span>
                        <span class="resource-tag">Compliance</span>
                    </div>
                    <div style="margin-top: 1rem;">
                        <a href="#" class="btn btn-warning btn-sm">
                            <i class="fas fa-download"></i> View Guide
                        </a>
                    </div>
                </div>
                
                <!-- Resource 5 -->
                <div class="resource-card">
                    <div class="resource-icon" style="background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <span class="resource-category category-guide">Guide</span>
                    <h4>Crisis Intervention Protocol</h4>
                    <p>Step-by-step protocol for managing high-risk crisis situations.</p>
                    <div class="resource-tags">
                        <span class="resource-tag">Crisis</span>
                        <span class="resource-tag">Emergency</span>
                        <span class="resource-tag">Protocol</span>
                    </div>
                    <div style="margin-top: 1rem;">
                        <a href="#" class="btn btn-danger btn-sm">
                            <i class="fas fa-download"></i> Download Protocol
                        </a>
                    </div>
                </div>
                
                <!-- Resource 6 -->
                <div class="resource-card">
                    <div class="resource-icon" style="background: linear-gradient(135deg, #06b6d4 0%, #0e7490 100%);">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <span class="resource-category category-training">Training</span>
                    <h4>Cultural Competency Training</h4>
                    <p>Online training module for developing cultural competency in counseling.</p>
                    <div class="resource-tags">
                        <span class="resource-tag">Training</span>
                        <span class="resource-tag">Diversity</span>
                        <span class="resource-tag">Competency</span>
                    </div>
                    <div style="margin-top: 1rem;">
                        <a href="#" class="btn btn-info btn-sm">
                            <i class="fas fa-play-circle"></i> Start Training
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Section: Trauma-Informed Care -->
            <div class="dashboard-card" id="trauma-informed" style="margin-top: 2rem;">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-heart"></i> Trauma-Informed Care Resources
                    </h2>
                </div>
                <div class="card-content">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                        <div>
                            <h4>Core Principles</h4>
                            <ul style="list-style: none; padding: 0;">
                                <li style="padding: 0.5rem 0; border-bottom: 1px solid #f1f5f9;">
                                    <i class="fas fa-check" style="color: var(--success); margin-right: 0.5rem;"></i>
                                    Safety: Ensuring physical and emotional safety
                                </li>
                                <li style="padding: 0.5rem 0; border-bottom: 1px solid #f1f5f9;">
                                    <i class="fas fa-check" style="color: var(--success); margin-right: 0.5rem;"></i>
                                    Trustworthiness: Maintaining transparency and consistency
                                </li>
                                <li style="padding: 0.5rem 0; border-bottom: 1px solid #f1f5f9;">
                                    <i class="fas fa-check" style="color: var(--success); margin-right: 0.5rem;"></i>
                                    Peer Support: Leveraging lived experience for recovery
                                </li>
                                <li style="padding: 0.5rem 0; border-bottom: 1px solid #f1f5f9;">
                                    <i class="fas fa-check" style="color: var(--success); margin-right: 0.5rem;"></i>
                                    Collaboration: Working with survivors as partners
                                </li>
                            </ul>
                        </div>
                        <div>
                            <h4>Key Documents</h4>
                            <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                                <a href="#" class="btn-link">
                                    <i class="fas fa-file-pdf"></i> Trauma Assessment Guidelines
                                </a>
                                <a href="#" class="btn-link">
                                    <i class="fas fa-file-word"></i> Safety Planning Template
                                </a>
                                <a href="#" class="btn-link">
                                    <i class="fas fa-video"></i> Trauma-Informed Interview Techniques
                                </a>
                                <a href="#" class="btn-link">
                                    <i class="fas fa-book"></i> Self-Care Guide for Counselors
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>
</body>
</html>