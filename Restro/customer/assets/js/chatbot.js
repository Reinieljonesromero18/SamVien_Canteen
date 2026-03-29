class Chatbot {
    constructor() {
        this.initialized = false;
        this.messageQueue = [];
        this.isProcessing = false;
        this.init();
    }

    init() {
        // Prevent multiple initializations
        if (this.initialized) return;
        this.initialized = true;

        // Create and inject HTML elements
        this.createElements();
        
        // Initialize variables
        this.isWindowOpen = false;
        this.isMinimized = false;
        
        // Setup event listeners
        this.setupEventListeners();
        
        // Start the prompt animation
        this.startPromptAnimation();
        
        // Send initial greeting
        this.sendMessage('hi');
    }

    createElements() {
        // Create chatbot HTML structure
        const chatbotHTML = `
            <div class="chatbot-head">
                <i class="fas fa-comments"></i>
            </div>
            <div class="chatbot-prompt">Can I help you?</div>
            <div class="chatbot-window">
                <div class="chatbot-header">
                    <h5 class="chatbot-title">SamVien Assistant</h5>
                    <div class="chatbot-controls">
                        <button class="chatbot-control-btn minimize-btn">
                            <i class="fas fa-window-minimize"></i>
                        </button>
                        <button class="chatbot-control-btn close-btn">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
                <div class="chatbot-messages">
                    <div class="message bot">
                        <div class="message-content">
                            Hello! How can I assist you today?
                        </div>
                    </div>
                </div>
                <div class="typing-indicator">...</div>
                <div class="chatbot-input-area">
                    <input type="text" class="chatbot-input" placeholder="Type your message...">
                </div>
            </div>
        `;

        // Create container and inject HTML
        const container = document.createElement('div');
        container.id = 'chatbot-container';
        container.innerHTML = chatbotHTML;
        document.body.appendChild(container);

        // Store element references
        this.elements = {
            head: document.querySelector('.chatbot-head'),
            prompt: document.querySelector('.chatbot-prompt'),
            window: document.querySelector('.chatbot-window'),
            messages: document.querySelector('.chatbot-messages'),
            input: document.querySelector('.chatbot-input'),
            typingIndicator: document.querySelector('.typing-indicator'),
            minimizeBtn: document.querySelector('.minimize-btn'),
            closeBtn: document.querySelector('.close-btn')
        };
    }

    setupEventListeners() {
        // Chathead click event
        this.elements.head.addEventListener('click', () => {
            if (this.isMinimized) {
                this.maximizeWindow();
            } else {
                this.toggleWindow();
            }
        });

        // Input keypress event
        this.elements.input.addEventListener('keypress', (e) => {
            if (e.key === 'Enter' && e.target.value.trim()) {
                this.handleUserInput(e.target.value.trim());
                e.target.value = '';
            }
        });

        // Control button events
        this.elements.minimizeBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            this.minimizeWindow();
        });

        this.elements.closeBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            this.closeWindow();
        });
    }

    startPromptAnimation() {
        let isPromptVisible = false;
        
        setInterval(() => {
            if (!this.isWindowOpen && !this.isMinimized) {
                this.elements.head.classList.add('pulse');
                this.elements.prompt.style.display = isPromptVisible ? 'none' : 'block';
                isPromptVisible = !isPromptVisible;
                
                setTimeout(() => {
                    this.elements.head.classList.remove('pulse');
                }, 500);
            }
        }, 5000);
    }

    toggleWindow() {
        this.isWindowOpen = !this.isWindowOpen;
        this.elements.window.style.display = this.isWindowOpen ? 'block' : 'none';
        this.elements.prompt.style.display = 'none';
    }

    minimizeWindow() {
        this.isMinimized = true;
        this.isWindowOpen = false;
        this.elements.window.style.display = 'none';
    }

    maximizeWindow() {
        this.isMinimized = false;
        this.isWindowOpen = true;
        this.elements.window.style.display = 'block';
    }

    closeWindow() {
        this.isWindowOpen = false;
        this.isMinimized = false;
        this.elements.window.style.display = 'none';
    }

    async handleUserInput(message) {
        if (this.isProcessing) {
            this.messageQueue.push(message);
            return;
        }
        
        this.isProcessing = true;
        
        // Add user message to chat
        this.addMessage('user', message);
        
        // Show typing indicator
        this.elements.typingIndicator.style.display = 'block';
        
        // Add slight delay to simulate thinking
        await new Promise(resolve => setTimeout(resolve, 500 + Math.random() * 1000));
        
        try {
            // Make API call to get response
            const response = await this.getResponse(message);
            
            // Hide typing indicator
            this.elements.typingIndicator.style.display = 'none';
            
            // Add bot response to chat
            if (response) {
                this.addMessage('bot', response);
            } else {
                throw new Error('Empty response from server');
            }
            
        } catch (error) {
            console.error('Error in handleUserInput:', error);
            
            // Hide typing indicator
            this.elements.typingIndicator.style.display = 'none';
            
            // Show different error messages based on the error type
            let errorMessage;
            if (error.message === 'Network response was not ok') {
                errorMessage = "I'm having trouble connecting to the server. Please check your internet connection and try again. 🌐";
            } else if (error.message === 'Invalid response from server') {
                errorMessage = "I'm still learning about this topic. Could you rephrase your question or ask about something else? 📚";
            } else if (error.message === 'Empty response from server') {
                errorMessage = "I understand your question, but I'm not sure how to help with that specific request. Could you try asking in a different way? 🤔";
            } else {
                errorMessage = "Let me gather my thoughts. Could you rephrase your question? I want to make sure I provide the most helpful response. �";
            }
            this.addMessage('bot', errorMessage);
        }
        
        this.isProcessing = false;
        
        // Process next message in queue if any
        if (this.messageQueue.length > 0) {
            const nextMessage = this.messageQueue.shift();
            this.handleUserInput(nextMessage);
        }
    }

    addMessage(type, content) {
        const messageDiv = document.createElement('div');
        messageDiv.className = `message ${type}`;
        
        // Format the content
        let formattedContent = content;
        
        // Convert newlines to <br> tags
        formattedContent = formattedContent.replace(/\n/g, '<br>');
        
        // Add some delay for animation
        setTimeout(() => {
            messageDiv.innerHTML = `<div class="message-content">${formattedContent}</div>`;
            this.elements.messages.appendChild(messageDiv);
            
            // Smooth scroll to bottom
            this.elements.messages.scrollTo({
                top: this.elements.messages.scrollHeight,
                behavior: 'smooth'
            });
            
            // Add entrance animation
            messageDiv.style.opacity = '0';
            messageDiv.style.transform = 'translateY(20px)';
            
            requestAnimationFrame(() => {
                messageDiv.style.transition = 'all 0.3s ease';
                messageDiv.style.opacity = '1';
                messageDiv.style.transform = 'translateY(0)';
            });
        }, type === 'bot' ? 400 : 0);
    }

    async getResponse(message) {
        try {
            const response = await fetch('api/chatbot.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ message })
            });
            
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            
            const data = await response.json();
            
            // Check if we got a valid response
            if (data.status === 'success' && data.response) {
                return data.response;
            } else {
                console.error('Invalid response from server:', data);
                throw new Error('Invalid response from server');
            }
        } catch (error) {
            console.error('Error in getResponse:', error);
            throw error;
        }
    }
}

// Initialize chatbot when document is ready
document.addEventListener('DOMContentLoaded', () => {
    window.chatbot = new Chatbot();
});