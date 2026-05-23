<?php
// Start session at the very beginning
require_once 'includes/session-init.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Chat Support | SafeCampus Digital Protection Suite</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
               
        .btn-modal {
            flex: 1;
            padding: 1rem;
            border-radius: 10px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            font-family: inherit;
            font-size: 1rem;
        }
        
        .btn-primary {
            background: var(--gradient-primary);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow);
        }
        
        .btn-secondary {
            background: white;
            color: var(--primary);
            border: 1.5px solid var(--primary);
        }
        
        .btn-secondary:hover {
            background: var(--primary);
            color: white;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <?php include 'includes/main-navbar.php'; ?>

    <!-- Welcome Modal -->
    <div class="welcome-modal" id="welcomeModal">
        <div class="modal-content">
            <div class="modal-icon">
                <i class="fas fa-comments"></i>
            </div>
            <h2 class="modal-title">Welcome to Live Chat Support</h2>
            <p class="modal-text">Choose how you'd like to connect with our support specialists. Your privacy is our priority.</p>
            
            <div class="anonymity-options">
                <div class="anonymity-option selected" data-anonymity="anonymous">
                    <div class="option-icon">
                        <i class="fas fa-user-secret"></i>
                    </div>
                    <div class="option-text">
                        <h4>Completely Anonymous</h4>
                        <p>No personal information required. Perfect for initial conversations.</p>
                    </div>
                </div>
                
                <div class="anonymity-option" data-anonymity="identified">
                    <div class="option-icon">
                        <i class="fas fa-user-check"></i>
                    </div>
                    <div class="option-text">
                        <h4>Identified Session</h4>
                        <p>Connect your account for personalized support and follow-up.</p>
                    </div>
                </div>
            </div>
            
            <div class="modal-actions">
                <button class="btn-modal btn-secondary" id="cancelChat">
                    Cancel
                </button>
                <button class="btn-modal btn-primary" id="startChatBtn">
                    Start Chat
                </button>
            </div>
        </div>
    </div>

    <!-- End Chat Modal -->
    <div class="welcome-modal end-chat-modal" id="endChatModal">
        <div class="modal-content">
            <div class="modal-icon">
                <i class="fas fa-star"></i>
            </div>
            <h2 class="modal-title">Rate Your Chat Experience</h2>
            <p class="modal-text">Your feedback helps us improve our support services.</p>
            
            <div class="rating-stars" id="ratingStars">
                <i class="fas fa-star star" data-rating="1"></i>
                <i class="fas fa-star star" data-rating="2"></i>
                <i class="fas fa-star star" data-rating="3"></i>
                <i class="fas fa-star star" data-rating="4"></i>
                <i class="fas fa-star star" data-rating="5"></i>
            </div>
            
            <textarea class="feedback-input" id="feedbackInput" placeholder="Optional: Share any additional feedback about your chat experience..."></textarea>
            
            <div class="modal-actions">
                <button class="btn-modal btn-secondary" id="skipFeedback">
                    Skip Feedback
                </button>
                <button class="btn-modal btn-primary" id="submitFeedback">
                    Submit Feedback
                </button>
            </div>
        </div>
    </div>

    <!-- Chat Container -->
    <section class="chat-container">
        <div class="container">
            <div class="chat-header">
                <h1 class="chat-title">Live Chat Support</h1>
                <p class="chat-subtitle">Connect instantly with a trained support specialist. Our chat is confidential, encrypted, and available 24/7.</p>
            </div>
            
            <div class="chat-main">
                <!-- Chat Info Panel -->
                <div class="chat-info">
                    <div class="info-section">
                        <h3 class="info-title">
                            <i class="fas fa-user-shield"></i>
                            Your Support Specialist
                        </h3>
                        
                        <div class="specialist-card">
                            <div class="specialist-avatar" id="specialistAvatar">
                                <i class="fas fa-user-md"></i>
                            </div>
                            <div class="specialist-name" id="specialistName">Alex Morgan</div>
                            <div class="specialist-role" id="specialistRole">Crisis Counselor & Digital Safety Advocate</div>
                            <p class="specialist-bio" id="specialistBio">Specializes in technology-facilitated gender-based violence, with 8 years of experience supporting students.</p>
                            <div class="specialist-status">
                                <div class="status-dot"></div>
                                <span id="specialistStatus">Online Now</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="info-section">
                        <h3 class="info-title">
                            <i class="fas fa-lock"></i>
                            Chat Privacy & Security
                        </h3>
                        
                        <ul class="info-list">
                            <li>
                                <i class="fas fa-shield-alt"></i>
                                <span>End-to-end encrypted conversation</span>
                            </li>
                            <li>
                                <i class="fas fa-user-secret"></i>
                                <span>No identifying information stored</span>
                            </li>
                            <li>
                                <i class="fas fa-clock"></i>
                                <span>Chat history automatically deleted after 24 hours</span>
                            </li>
                            <li>
                                <i class="fas fa-file-export"></i>
                                <span>You can export chat transcript anytime</span>
                            </li>
                            <li>
                                <i class="fas fa-ban"></i>
                                <span>Block or report inappropriate behavior</span>
                            </li>
                        </ul>
                    </div>
                    
                    <div class="info-section">
                        <h3 class="info-title">
                            <i class="fas fa-bolt"></i>
                            Quick Actions
                        </h3>
                        
                        <ul class="info-list">
                            <li>
                                <i class="fas fa-download"></i>
                                <span><a href="#" id="exportChat" style="color: var(--primary); text-decoration: none;">Export chat transcript</a></span>
                            </li>
                            <li>
                                <i class="fas fa-print"></i>
                                <span><a href="#" id="printChat" style="color: var(--primary); text-decoration: none;">Print conversation</a></span>
                            </li>
                            <li>
                                <i class="fas fa-file-medical"></i>
                                <span><a href="#" id="safetyPlan" style="color: var(--primary); text-decoration: none;">Create safety plan</a></span>
                            </li>
                            <li>
                                <i class="fas fa-flag"></i>
                                <span><a href="report.php" style="color: var(--primary); text-decoration: none;">Submit formal report</a></span>
                            </li>
                        </ul>
                    </div>
                </div>
                
                <!-- Chat Window -->
                <div class="chat-window" id="chatWindow">
                    <div class="chat-header-bar">
                        <div class="chat-header-left">
                            <div class="chat-avatar">
                                <i class="fas fa-user-md"></i>
                            </div>
                            <div class="chat-header-info">
                                <h3 id="chatWithName">Alex Morgan</h3>
                                <p id="chatWithRole">Crisis Counselor</p>
                            </div>
                        </div>
                        
                        <div class="chat-actions">
                            <button class="chat-action-btn" id="minimizeChat" title="Minimize">
                                <i class="fas fa-minus"></i>
                            </button>
                            <button class="chat-action-btn" id="endChatBtn" title="End Chat">
                                <i class="fas fa-phone-slash"></i>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Chat Messages Area -->
                    <div class="chat-messages" id="chatMessages">
                        <!-- Messages will be dynamically inserted here -->
                        <div class="message support">
                            <div class="message-avatar">
                                <i class="fas fa-user-md"></i>
                            </div>
                            <div class="message-content">
                                <div class="message-text">Hello! I'm Alex, your support specialist. I'm here to listen and help. How can I support you today?</div>
                                <div class="message-time">Just now</div>
                                
                                <div class="quick-responses">
                                    <div class="quick-response" data-response="I'm experiencing online harassment">Online harassment</div>
                                    <div class="quick-response" data-response="I need help with digital safety">Digital safety</div>
                                    <div class="quick-response" data-response="I want to report an incident">Reporting help</div>
                                    <div class="quick-response" data-response="I need emotional support">Emotional support</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- File Upload Preview -->
                    <div id="filePreviewContainer"></div>
                    
                    <!-- Chat Input Area -->
                    <div class="chat-input-area">
                        <div class="input-options">
                            <button class="input-option" id="attachFile" title="Attach file">
                                <i class="fas fa-paperclip"></i>
                            </button>
                            <button class="input-option" id="sendImage" title="Send image">
                                <i class="fas fa-image"></i>
                            </button>
                            <button class="input-option" id="sendLocation" title="Send location (emergency)">
                                <i class="fas fa-map-marker-alt"></i>
                            </button>
                            <button class="input-option" id="emojiPicker" title="Insert emoji">
                                <i class="far fa-smile"></i>
                            </button>
                        </div>
                        
                        <div class="chat-input-container">
                            <textarea class="chat-input" id="chatInput" placeholder="Type your message here... Press Enter to send. Shift+Enter for new line." rows="3"></textarea>
                            <button class="send-btn" id="sendMessage" disabled>
                                <i class="fas fa-paper-plane"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Resources Panel -->
            <div class="resources-panel">
                <h3 class="info-title">
                    <i class="fas fa-life-ring"></i>
                    Helpful Resources During Chat
                </h3>
                
                <div class="resources-list">
                    <a href="resources.php#digital-safety" class="resource-item">
                        <div class="resource-icon">
                            <i class="fas fa-lock"></i>
                        </div>
                        <div class="resource-text">
                            <h4>Digital Safety Checklist</h4>
                            <p>Secure your accounts and privacy settings</p>
                        </div>
                    </a>
                    
                    <a href="resources.php#safety-planning" class="resource-item">
                        <div class="resource-icon">
                            <i class="fas fa-file-medical"></i>
                        </div>
                        <div class="resource-text">
                            <h4>Safety Planning Workbook</h4>
                            <p>Create a personalized safety plan</p>
                        </div>
                    </a>
                    
                    <a href="help.php#emergency" class="resource-item">
                        <div class="resource-icon">
                            <i class="fas fa-phone-alt"></i>
                        </div>
                        <div class="resource-text">
                            <h4>Emergency Contacts</h4>
                            <p>Immediate help when you need it most</p>
                        </div>
                    </a>
                    
                    <a href="report.php" class="resource-item">
                        <div class="resource-icon">
                            <i class="fas fa-flag"></i>
                        </div>
                        <div class="resource-text">
                            <h4>Anonymous Reporting</h4>
                            <p>Submit a formal report confidentially</p>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/main-footer.php'; ?>

    <script>
        // Mobile menu toggle
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const navLinks = document.getElementById('navLinks');
        
        mobileMenuBtn.addEventListener('click', () => {
            navLinks.classList.toggle('active');
            mobileMenuBtn.innerHTML = navLinks.classList.contains('active') 
                ? '<i class="fas fa-times"></i>' 
                : '<i class="fas fa-bars"></i>';
        });
        
        // Chat State Management
        let chatActive = false;
        let chatMessages = [];
        let selectedAnonymity = 'anonymous';
        let currentSpecialist = {
            name: "Alex Morgan",
            role: "Crisis Counselor & Digital Safety Advocate",
            bio: "Specializes in technology-facilitated gender-based violence, with 8 years of experience supporting students.",
            status: "Online Now"
        };
        
        // Sample support specialists
        const specialists = [
            {
                name: "Alex Morgan",
                role: "Crisis Counselor & Digital Safety Advocate",
                bio: "Specializes in technology-facilitated gender-based violence, with 8 years of experience supporting students.",
                emoji: "👨‍⚕️"
            },
            {
                name: "Dr. Sarah Chen",
                role: "Clinical Psychologist",
                bio: "Trauma-informed care specialist with expertise in digital harm recovery and emotional support.",
                emoji: "👩‍⚕️"
            },
            {
                name: "Jordan Williams",
                role: "Legal Advocate & Title IX Specialist",
                bio: "Provides guidance on legal rights, protection orders, and campus policy navigation.",
                emoji: "⚖️"
            },
            {
                name: "Maya Patel",
                role: "Digital Safety Technician",
                bio: "Helps with account security, content removal, and online privacy protection.",
                emoji: "💻"
            }
        ];
        
        // Sample pre-written responses for quick replies
        const quickResponses = [
            "I'm experiencing online harassment",
            "I need help with digital safety",
            "I want to report an incident",
            "I need emotional support",
            "Can you help me create a safety plan?",
            "I need information about my legal rights",
            "How do I secure my social media accounts?",
            "I'm being cyberstalked",
            "Someone shared my private images without consent"
        ];
        
        // Sample support responses
        const supportResponses = [
            "I understand this must be really difficult for you. Can you tell me more about what's been happening?",
            "You're not alone in this. Many students experience similar situations, and I'm here to help.",
            "Your safety is our top priority. Let's work together to create a plan that makes you feel secure.",
            "That sounds really concerning. Have you been able to document any of these incidents?",
            "I can help you understand your options for reporting this, whether you want to do it anonymously or formally.",
            "It's completely normal to feel overwhelmed in this situation. Take your time, I'm here to listen.",
            "Would you like me to connect you with additional resources or specialists who can help with this specific issue?",
            "Let's break this down into manageable steps. What feels most urgent to address right now?",
            "I want to make sure you have the support you need. Would you like information about counseling services?",
            "Remember, you have rights in this situation. Let me explain what protections are available to you."
        ];
        
        // Initialize the chat
        document.addEventListener('DOMContentLoaded', function() {
            // Show welcome modal
            document.getElementById('welcomeModal').style.display = 'flex';
            
            // Initialize chat input
            const chatInput = document.getElementById('chatInput');
            const sendBtn = document.getElementById('sendMessage');
            
            // Enable/disable send button based on input
            chatInput.addEventListener('input', function() {
                sendBtn.disabled = this.value.trim() === '';
            });
            
            // Send message on Enter (but allow Shift+Enter for new line)
            chatInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    if (!sendBtn.disabled) {
                        sendMessage();
                    }
                }
            });
        });
        
        // Anonymity selection
        document.querySelectorAll('.anonymity-option').forEach(option => {
            option.addEventListener('click', function() {
                document.querySelectorAll('.anonymity-option').forEach(opt => {
                    opt.classList.remove('selected');
                });
                this.classList.add('selected');
                selectedAnonymity = this.getAttribute('data-anonymity');
            });
        });
        
        // Start chat button
        document.getElementById('startChatBtn').addEventListener('click', function() {
            // Hide welcome modal
            document.getElementById('welcomeModal').style.display = 'none';
            
            // Set chat as active
            chatActive = true;
            
            // Assign random specialist
            const randomSpecialist = specialists[Math.floor(Math.random() * specialists.length)];
            currentSpecialist = randomSpecialist;
            
            // Update UI with specialist info
            document.getElementById('specialistName').textContent = randomSpecialist.name;
            document.getElementById('specialistRole').textContent = randomSpecialist.role;
            document.getElementById('specialistBio').textContent = randomSpecialist.bio;
            document.getElementById('specialistAvatar').innerHTML = randomSpecialist.emoji;
            
            document.getElementById('chatWithName').textContent = randomSpecialist.name;
            document.getElementById('chatWithRole').textContent = randomSpecialist.role.split('&')[0].trim();
            
            // Add welcome message if this is the first message
            if (chatMessages.length === 0) {
                const welcomeMsg = {
                    type: 'support',
                    text: `Hello! I'm ${randomSpecialist.name.split(' ')[0]}, your support specialist. I'm here to listen and help. How can I support you today?`,
                    time: new Date(),
                    quickResponses: quickResponses.slice(0, 4)
                };
                chatMessages.push(welcomeMsg);
                renderMessage(welcomeMsg);
            }
            
            // Show chat window with animation
            const chatWindow = document.getElementById('chatWindow');
            chatWindow.style.opacity = '0';
            chatWindow.style.transform = 'translateY(20px)';
            chatWindow.style.display = 'flex';
            chatWindow.style.flexDirection = 'column';
            
            setTimeout(() => {
                chatWindow.style.transition = 'all 0.5s ease';
                chatWindow.style.opacity = '1';
                chatWindow.style.transform = 'translateY(0)';
            }, 100);
            
            // Enable input
            document.getElementById('chatInput').focus();
        });
        
        // Cancel chat button
        document.getElementById('cancelChat').addEventListener('click', function() {
            document.getElementById('welcomeModal').style.display = 'none';
            // Redirect to help page
            window.location.href = 'help.php';
        });
        
        // Send message function
        function sendMessage() {
            const chatInput = document.getElementById('chatInput');
            const messageText = chatInput.value.trim();
            
            if (!messageText || !chatActive) return;
            
            // Add user message
            const userMessage = {
                type: 'user',
                text: messageText,
                time: new Date()
            };
            
            chatMessages.push(userMessage);
            renderMessage(userMessage);
            
            // Clear input and disable send button
            chatInput.value = '';
            document.getElementById('sendMessage').disabled = true;
            
            // Scroll to bottom
            scrollToBottom();
            
            // Show typing indicator
            showTypingIndicator();
            
            // Simulate support response after delay
            setTimeout(() => {
                // Remove typing indicator
                removeTypingIndicator();
                
                // Generate response
                const response = generateSupportResponse(messageText);
                const supportMessage = {
                    type: 'support',
                    text: response,
                    time: new Date(),
                    quickResponses: Math.random() > 0.7 ? quickResponses.slice(0, 3) : null
                };
                
                chatMessages.push(supportMessage);
                renderMessage(supportMessage);
                
                // Scroll to bottom
                scrollToBottom();
                
                // Check for trigger words to suggest resources
                checkForResourceSuggestions(messageText);
                
            }, 1500 + Math.random() * 2000); // Random delay between 1.5-3.5 seconds
        }
        
        // Generate support response
        function generateSupportResponse(userMessage) {
            const lowerMsg = userMessage.toLowerCase();
            
            // Check for specific keywords and provide tailored responses
            if (lowerMsg.includes('harass') || lowerMsg.includes('bully')) {
                return "I'm sorry you're experiencing harassment. This is never okay. Let's talk about what's been happening and explore options to make you feel safer.";
            } else if (lowerMsg.includes('stalk')) {
                return "Stalking can be very frightening. Your safety is important. Have you documented any of the incidents? We should create a safety plan.";
            } else if (lowerMsg.includes('image') || lowerMsg.includes('photo') || lowerMsg.includes('picture')) {
                return "Non-consensual image sharing is a serious violation. There are specific resources and legal options available for this situation.";
            } else if (lowerMsg.includes('threat') || lowerMsg.includes('danger')) {
                return "If you're in immediate danger, please call campus security at 254 712 345 678 or local police at 112. Let's also discuss safety planning.";
            } else if (lowerMsg.includes('sad') || lowerMsg.includes('depress') || lowerMsg.includes('anxious')) {
                return "It's understandable to feel this way given what you're experiencing. Would you like information about counseling services that could help?";
            } else if (lowerMsg.includes('report') || lowerMsg.includes('police') || lowerMsg.includes('authority')) {
                return "I can help you understand your reporting options, whether through campus channels, law enforcement, or both. What would you feel most comfortable with?";
            } else if (lowerMsg.includes('account') || lowerMsg.includes('hack') || lowerMsg.includes('password')) {
                return "Digital safety is important. I can guide you through securing your accounts or connect you with our tech specialist for more detailed help.";
            }
            
            // Otherwise, return a random supportive response
            return supportResponses[Math.floor(Math.random() * supportResponses.length)];
        }
        
        // Check for resource suggestions
        function checkForResourceSuggestions(userMessage) {
            const lowerMsg = userMessage.toLowerCase();
            let resourceType = null;
            
            if (lowerMsg.includes('safety') || lowerMsg.includes('secure') || lowerMsg.includes('privacy')) {
                resourceType = 'digital-safety';
            } else if (lowerMsg.includes('legal') || lowerMsg.includes('right') || lowerMsg.includes('law')) {
                resourceType = 'legal';
            } else if (lowerMsg.includes('counsel') || lowerMsg.includes('therapy') || lowerMsg.includes('mental')) {
                resourceType = 'counseling';
            } else if (lowerMsg.includes('report') || lowerMsg.includes('formal') || lowerMsg.includes('complaint')) {
                resourceType = 'reporting';
            }
            
            if (resourceType && Math.random() > 0.5) {
                setTimeout(() => {
                    const resourceMessage = {
                        type: 'support',
                        text: `Based on our conversation, you might find these resources helpful. You can access them anytime during our chat.`,
                        time: new Date(),
                        isResource: true,
                        resourceType: resourceType
                    };
                    
                    chatMessages.push(resourceMessage);
                    renderMessage(resourceMessage);
                    scrollToBottom();
                }, 1000);
            }
        }
        
        // Render message to chat
        function renderMessage(message) {
            const chatMessagesContainer = document.getElementById('chatMessages');
            const typingIndicator = document.getElementById('typingIndicator');
            
            // Remove typing indicator if present
            if (typingIndicator) {
                typingIndicator.remove();
            }
            
            const messageElement = document.createElement('div');
            messageElement.className = `message ${message.type}`;
            
            const timeString = formatTime(message.time);
            
            let quickResponseHTML = '';
            if (message.quickResponses && message.type === 'support') {
                quickResponseHTML = `
                    <div class="quick-responses">
                        ${message.quickResponses.map(response => 
                            `<div class="quick-response" data-response="${response}">${response}</div>`
                        ).join('')}
                    </div>
                `;
            }
            
            let resourceHTML = '';
            if (message.isResource && message.type === 'support') {
                let resourceText = '';
                let resourceLink = '';
                
                switch(message.resourceType) {
                    case 'digital-safety':
                        resourceText = 'Digital Safety Checklist';
                        resourceLink = 'resources.php#digital-safety';
                        break;
                    case 'legal':
                        resourceText = 'Legal Rights Guide';
                        resourceLink = 'resources.php#rights-policies';
                        break;
                    case 'counseling':
                        resourceText = 'Counseling Services';
                        resourceLink = 'help.php#counseling';
                        break;
                    case 'reporting':
                        resourceText = 'Anonymous Reporting';
                        resourceLink = 'report.php';
                        break;
                }
                
                resourceHTML = `
                    <div style="margin-top: 1rem; padding: 0.8rem; background: white; border-radius: 10px; border: 1px solid #e2e8f0;">
                        <p style="margin-bottom: 0.5rem; font-weight: 500;">📚 Suggested Resource:</p>
                        <a href="${resourceLink}" target="_blank" style="color: var(--primary); text-decoration: none; font-weight: 500;">
                            <i class="fas fa-external-link-alt"></i> ${resourceText}
                        </a>
                    </div>
                `;
            }
            
            messageElement.innerHTML = `
                <div class="message-avatar">
                    <i class="fas fa-${message.type === 'user' ? 'user' : 'user-md'}"></i>
                </div>
                <div class="message-content">
                    <div class="message-text">${message.text}</div>
                    <div class="message-time">${timeString}</div>
                    ${quickResponseHTML}
                    ${resourceHTML}
                </div>
            `;
            
            // Add to chat
            chatMessagesContainer.appendChild(messageElement);
            
            // Add event listeners to quick responses
            if (message.quickResponses) {
                messageElement.querySelectorAll('.quick-response').forEach(button => {
                    button.addEventListener('click', function() {
                        const responseText = this.getAttribute('data-response');
                        document.getElementById('chatInput').value = responseText;
                        document.getElementById('sendMessage').disabled = false;
                        document.getElementById('chatInput').focus();
                    });
                });
            }
        }
        
        // Show typing indicator
        function showTypingIndicator() {
            const chatMessagesContainer = document.getElementById('chatMessages');
            
            const typingElement = document.createElement('div');
            typingElement.className = 'typing-indicator';
            typingElement.id = 'typingIndicator';
            
            typingElement.innerHTML = `
                <div class="typing-dot"></div>
                <div class="typing-dot"></div>
                <div class="typing-dot"></div>
                <span style="font-size: 0.8rem; color: var(--gray); margin-left: 0.5rem;">${currentSpecialist.name.split(' ')[0]} is typing...</span>
            `;
            
            chatMessagesContainer.appendChild(typingElement);
            scrollToBottom();
        }
        
        // Remove typing indicator
        function removeTypingIndicator() {
            const typingIndicator = document.getElementById('typingIndicator');
            if (typingIndicator) {
                typingIndicator.remove();
            }
        }
        
        // Format time
        function formatTime(date) {
            const now = new Date();
            const diffMs = now - date;
            const diffMins = Math.floor(diffMs / 60000);
            
            if (diffMins < 1) return 'Just now';
            if (diffMins < 60) return `${diffMins}m ago`;
            
            const diffHours = Math.floor(diffMins / 60);
            if (diffHours < 24) return `${diffHours}h ago`;
            
            return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        }
        
        // Scroll to bottom of chat
        function scrollToBottom() {
            const chatMessagesContainer = document.getElementById('chatMessages');
            chatMessagesContainer.scrollTop = chatMessagesContainer.scrollHeight;
        }
        
        // Quick action buttons
        document.getElementById('sendMessage').addEventListener('click', sendMessage);
        
        // Quick response click
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('quick-response')) {
                const responseText = e.target.getAttribute('data-response');
                document.getElementById('chatInput').value = responseText;
                document.getElementById('sendMessage').disabled = false;
                document.getElementById('chatInput').focus();
            }
        });
        
        // File attachment
        document.getElementById('attachFile').addEventListener('click', function() {
            alert('In a live platform, this would open a file picker to upload screenshots, documents, or other evidence. Files would be encrypted and sent securely.');
        });
        
        // Send image
        document.getElementById('sendImage').addEventListener('click', function() {
            alert('Image upload feature: This would allow you to share screenshots or photos securely with your support specialist.');
        });
        
        // Send location (emergency)
        document.getElementById('sendLocation').addEventListener('click', function() {
            if (confirm('This would share your current location with emergency services only. Use only in case of immediate danger. Continue?')) {
                alert('Location would be shared securely with campus security for emergency response.');
            }
        });
        
        // Emoji picker
        document.getElementById('emojiPicker').addEventListener('click', function() {
            alert('Emoji picker would open, allowing you to add emojis to your messages for better emotional expression.');
        });
        
        // Export chat
        document.getElementById('exportChat').addEventListener('click', function(e) {
            e.preventDefault();
            alert('Chat transcript would be exported as a secure, encrypted PDF file that you can save or share with trusted support professionals.');
        });
        
        // Print chat
        document.getElementById('printChat').addEventListener('click', function(e) {
            e.preventDefault();
            alert('Print feature would generate a printer-friendly version of your conversation (excluding any identifying information).');
        });
        
        // Safety plan
        document.getElementById('safetyPlan').addEventListener('click', function(e) {
            e.preventDefault();
            alert('Safety planning tool would open, helping you create a personalized safety plan with actionable steps.');
        });
        
        // End chat
        document.getElementById('endChatBtn').addEventListener('click', function() {
            if (confirm('Are you sure you want to end the chat? You can return anytime for more support.')) {
                chatActive = false;
                document.getElementById('endChatModal').classList.add('active');
            }
        });
        
        // Star rating
        let selectedRating = 0;
        document.querySelectorAll('.star').forEach(star => {
            star.addEventListener('click', function() {
                const rating = parseInt(this.getAttribute('data-rating'));
                selectedRating = rating;
                
                // Update star display
                document.querySelectorAll('.star').forEach(s => {
                    const sRating = parseInt(s.getAttribute('data-rating'));
                    if (sRating <= rating) {
                        s.classList.add('active');
                    } else {
                        s.classList.remove('active');
                    }
                });
            });
            
            // Hover effect
            star.addEventListener('mouseover', function() {
                const rating = parseInt(this.getAttribute('data-rating'));
                document.querySelectorAll('.star').forEach(s => {
                    const sRating = parseInt(s.getAttribute('data-rating'));
                    if (sRating <= rating) {
                        s.style.color = '#fbbf24';
                    }
                });
            });
            
            star.addEventListener('mouseout', function() {
                document.querySelectorAll('.star').forEach(s => {
                    const sRating = parseInt(s.getAttribute('data-rating'));
                    if (sRating > selectedRating) {
                        s.style.color = '#e2e8f0';
                    }
                });
            });
        });
        
        // Submit feedback
        document.getElementById('submitFeedback').addEventListener('click', function() {
            const feedback = document.getElementById('feedbackInput').value;
            
            // In a real app, this would send to server
            console.log('Chat feedback:', {
                rating: selectedRating,
                feedback: feedback,
                chatDuration: 'simulated',
                specialist: currentSpecialist.name
            });
            
            alert(`Thank you for your feedback! ${selectedRating > 3 ? 'We\'re glad we could help.' : 'We appreciate your honesty and will use this to improve.'}`);
            
            // Close modal and redirect
            document.getElementById('endChatModal').classList.remove('active');
            setTimeout(() => {
                window.location.href = 'help.php';
            }, 500);
        });
        
        // Skip feedback
        document.getElementById('skipFeedback').addEventListener('click', function() {
            document.getElementById('endChatModal').classList.remove('active');
            setTimeout(() => {
                window.location.href = 'help.php';
            }, 500);
        });
        
        // Minimize chat (simulation)
        document.getElementById('minimizeChat').addEventListener('click', function() {
            alert('In a live platform, this would minimize the chat to a small floating button, allowing you to continue browsing while keeping the chat accessible.');
        });
        
        // Check if user is logged in
        const isLoggedIn = localStorage.getItem('isLoggedIn') === 'true';
        if (isLoggedIn) {
            const user = JSON.parse(localStorage.getItem('user') || '{}');
            // Update UI for logged in user
            document.querySelector('.anonymity-option[data-anonymity="identified"] .option-text h4').innerHTML = 
                `Identified Session<br><small>Logged in as ${user.name.split(' ')[0]}</small>`;
        }
    </script>
</body>
</html>