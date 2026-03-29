<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once(__DIR__ . '/../config/config.php');

// Start the chatbot container
?>
<div class="floating-chatbot">
    <div class="chat-button" id="chat-button">
        <i class="fas fa-headset"></i>
    </div>
    
    <div class="chat-window" id="chat-window">
        <div class="chat-header">
            <h5><i class="fas fa-robot"></i> Admin Assistant</h5>
            <div class="header-buttons">
                <button class="minimize-btn" id="minimize-chat">
                    <i class="fas fa-minus"></i>
                </button>
            </div>
        </div>
        
        <div class="chat-messages" id="chat-messages">
            <div class="message bot-message">
                Hello! 👋 I'm your Admin Assistant. I can help you with:
                • System overview and statistics
                • User management
                • Inventory control
                • Sales reports
                
                Type 'help' to see all available commands.
            </div>
        </div>
        
        <div class="quick-actions">
            <button class="quick-action-btn" data-message="show system stats">
                <i class="fas fa-chart-line"></i> System Stats
            </button>
            <button class="quick-action-btn" data-message="list active users">
                <i class="fas fa-users"></i> Active Users
            </button>
            <button class="quick-action-btn" data-message="check inventory">
                <i class="fas fa-boxes"></i> Inventory
            </button>
            <button class="quick-action-btn" data-message="sales summary">
                <i class="fas fa-cash-register"></i> Sales Report
            </button>
        </div>
        
        <div class="chat-input">
            <input type="text" id="user-message" placeholder="Ask about system stats, users, or type 'help'..." aria-label="Type your message">
            <button id="send-message">
                <i class="fas fa-paper-plane"></i>
            </button>
        </div>
    </div>
</div>

<style>
.floating-chatbot {
    position: relative;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

.chat-button {
    width: 60px;
    height: 60px;
    background: #2dce89;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-shadow: 0 4px 12px rgba(45, 206, 137, 0.3);
    transition: all 0.3s ease;
    position: fixed;
    bottom: 20px;
    right: 20px;
    z-index: 10000;
}

.chat-button:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 16px rgba(45, 206, 137, 0.4);
}

.chat-button i {
    color: white;
    font-size: 24px;
}

.chat-window {
    position: fixed;
    bottom: 80px;
    right: 20px;
    width: 380px;
    height: 500px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
    display: none;
    flex-direction: column;
    overflow: hidden;
    z-index: 10000;
    opacity: 0;
    transform: translateY(20px);
    transition: all 0.3s ease;
}

.chat-window.active {
    display: flex;
    opacity: 1;
    transform: translateY(0);
}

.chat-window.active {
    display: flex;
}

.chat-header {
    padding: 15px 20px;
    background: #2dce89;
    color: white;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.chat-header h5 {
    margin: 0;
    font-size: 1.1em;
}

.chat-header h5 i {
    margin-right: 8px;
}

.header-buttons {
    display: flex;
    gap: 10px;
}

.action-btn, .minimize-btn {
    background: none;
    border: none;
    color: white;
    cursor: pointer;
    padding: 5px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: transform 0.2s ease;
}

.action-btn:hover, .minimize-btn:hover {
    transform: scale(1.1);
}

.chat-messages {
    flex: 1;
    padding: 20px;
    overflow-y: auto;
    background: #f8f9fa;
}

.message {
    margin-bottom: 15px;
    max-width: 85%;
    padding: 12px 16px;
    border-radius: 15px;
    word-wrap: break-word;
    white-space: pre-line;
}

.bot-message {
    background: #e9ecef;
    margin-right: auto;
    border-bottom-left-radius: 5px;
}

.user-message {
    background: #2dce89;
    color: white;
    margin-left: auto;
    border-bottom-right-radius: 5px;
}

.quick-actions {
    padding: 10px;
    background: #f8f9fa;
    border-top: 1px solid #e9ecef;
    display: flex;
    gap: 8px;
    overflow-x: auto;
    white-space: nowrap;
}

.quick-action-btn {
    background: white;
    border: 1px solid #2dce89;
    color: #2dce89;
    padding: 8px 12px;
    border-radius: 20px;
    cursor: pointer;
    transition: all 0.3s ease;
    font-size: 0.9em;
    white-space: nowrap;
}

.quick-action-btn:hover {
    background: #2dce89;
    color: white;
}

.quick-action-btn i {
    margin-right: 5px;
}

.chat-input {
    padding: 15px;
    background: white;
    border-top: 1px solid #eee;
    display: flex;
    gap: 10px;
}

.chat-input input {
    flex: 1;
    padding: 10px 15px;
    border: 1px solid #ddd;
    border-radius: 20px;
    outline: none;
    transition: border-color 0.3s ease;
}

.chat-input input:focus {
    border-color: #2dce89;
}

.chat-input button {
    background: #2dce89;
    color: white;
    border: none;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
}

.chat-input button:hover {
    background: #26ab73;
    transform: scale(1.05);
}

.typing-indicator {
    padding: 15px;
    background: #e9ecef;
    border-radius: 15px;
    margin-bottom: 15px;
    display: none;
}

.typing-indicator span {
    display: inline-block;
    width: 8px;
    height: 8px;
    background: #2dce89;
    border-radius: 50%;
    margin-right: 5px;
    animation: typing 1s infinite;
}

.typing-indicator span:nth-child(2) {
    animation-delay: 0.2s;
}

.typing-indicator span:nth-child(3) {
    animation-delay: 0.4s;
}

@keyframes typing {
    0%, 100% {
        transform: translateY(0);
    }
    50% {
        transform: translateY(-5px);
    }
}

@media (max-width: 480px) {
    .chat-window {
        width: calc(100vw - 40px);
        height: calc(100vh - 100px);
        bottom: 70px;
    }
    
    .floating-chatbot {
        bottom: 10px;
        right: 10px;
    }
    
    .quick-actions {
        padding: 8px;
    }
    
    .quick-action-btn {
        padding: 6px 10px;
        font-size: 0.8em;
    }
}


</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const chatButton = document.getElementById('chat-button');
    const chatWindow = document.getElementById('chat-window');
    const minimizeChat = document.getElementById('minimize-chat');
    const messagesContainer = document.getElementById('chat-messages');
    const userInput = document.getElementById('user-message');
    const sendButton = document.getElementById('send-message');
    const quickActionButtons = document.querySelectorAll('.quick-action-btn');

    // Toggle chat window
    chatButton.addEventListener('click', () => {
        chatWindow.classList.toggle('active');
        chatButton.style.display = chatWindow.classList.contains('active') ? 'none' : 'block';
        if (chatWindow.classList.contains('active')) {
            userInput.focus();
        }
    });

    // Minimize chat window
    minimizeChat.addEventListener('click', () => {
        chatWindow.classList.remove('active');
        chatButton.style.display = 'block';
    });

    // Quick action buttons
    quickActionButtons.forEach(button => {
        button.addEventListener('click', () => {
            const message = button.dataset.message;
            userInput.value = message;
            sendMessage();
        });
    });

    // Handle message sending
    function sendMessage() {
        const message = userInput.value.trim();
        if (message) {
            // Add user message
            addMessage(message, 'user');
            
            // Show typing indicator
            showTypingIndicator();
            
            // Send to server
            fetch('api/chatbot.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ message: message })
            })
            .then(response => response.json())
            .then(data => {
                hideTypingIndicator();
                if (data.status === 'success') {
                    addMessage(data.response, 'bot');
                } else {
                    addMessage("I'm sorry, I encountered an error. Please try again.", 'bot');
                }
            })
            .catch(error => {
                hideTypingIndicator();
                addMessage("I'm sorry, I encountered an error. Please try again.", 'bot');
                console.error('Error:', error);
            });

            // Clear input
            userInput.value = '';
        }
    }

    // Add message to chat
    function addMessage(text, sender) {
        const messageDiv = document.createElement('div');
        messageDiv.className = `message ${sender}-message`;
        messageDiv.textContent = text;
        messagesContainer.appendChild(messageDiv);
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
    }

    // Show typing indicator
    function showTypingIndicator() {
        const typingDiv = document.createElement('div');
        typingDiv.className = 'typing-indicator';
        typingDiv.innerHTML = '<span></span><span></span><span></span>';
        typingDiv.id = 'typing-indicator';
        messagesContainer.appendChild(typingDiv);
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
    }

    // Hide typing indicator
    function hideTypingIndicator() {
        const typingIndicator = document.getElementById('typing-indicator');
        if (typingIndicator) {
            typingIndicator.remove();
        }
    }

    // Send message on button click
    sendButton.addEventListener('click', sendMessage);

    // Send message on Enter key
    userInput.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') {
            sendMessage();
        }
    });

    // Save chat state in localStorage
    function saveChatState() {
        localStorage.setItem('adminChatWindowActive', chatWindow.classList.contains('active'));
    }

    // Restore chat state from localStorage
    function restoreChatState() {
        const isActive = localStorage.getItem('adminChatWindowActive') === 'true';
        if (isActive) {
            chatWindow.classList.add('active');
        }
    }

    // Save state when toggling
    chatButton.addEventListener('click', saveChatState);
    minimizeChat.addEventListener('click', saveChatState);

    // Restore state on page load
    restoreChatState();
});</script>
</script>