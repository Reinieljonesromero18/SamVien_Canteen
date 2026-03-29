<div id="<?php echo $panelType; ?>-chatbot" class="chatbot-container" style="display: none;">
    <div class="samvien-brand">
        <img src="../assets/img/brand/samvien-logo.png" alt="SamVien Logo" class="brand-logo">
        <span class="brand-text">SamVien Assistant</span>
    </div>
    <div class="chat-header">
        <span><?php echo $panelTitle; ?></span>
        <button onclick="toggleChat()" class="close-btn">&times;</button>
    </div>
    <div class="chat-messages" id="chat-messages">
        <!-- Messages will appear here -->
    </div>
    <div class="quick-actions">
        <?php foreach($quickActions as $action): ?>
        <button onclick="sendMessage('<?php echo $action['command']; ?>')" class="action-btn">
            <?php echo $action['icon'] . ' ' . $action['text']; ?>
        </button>
        <?php endforeach; ?>
    </div>
    <div class="chat-input">
        <input type="text" id="user-input" placeholder="Type your message here..." onkeypress="handleKeyPress(event)">
        <button onclick="sendMessage()">Send</button>
    </div>
</div>

<div id="chat-toggle" class="chat-toggle" onclick="toggleChat()">
    <i class="fas fa-robot"></i>
</div>

<style>
.chatbot-container {
    position: fixed;
    bottom: 80px;
    right: 20px;
    width: 350px;
    height: 550px;
    background: #fff;
    border-radius: 10px;
    box-shadow: 0 0 20px rgba(0,0,0,0.15);
    display: flex;
    flex-direction: column;
    z-index: 1000;
    font-family: 'Nunito', sans-serif;
}

.samvien-brand {
    background: linear-gradient(135deg, #1a237e, #0d47a1);
    padding: 12px 15px;
    display: flex;
    align-items: center;
    gap: 10px;
    border-radius: 10px 10px 0 0;
    border-bottom: 2px solid rgba(255,255,255,0.1);
}

.brand-logo {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    object-fit: cover;
}

.brand-text {
    color: white;
    font-size: 16px;
    font-weight: 600;
    letter-spacing: 0.5px;
}

.chat-header {
    background: #2c3e50;
    color: white;
    padding: 12px 15px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 14px;
}

.chat-header .close-btn {
    background: none;
    border: none;
    color: white;
    font-size: 20px;
    cursor: pointer;
    opacity: 0.8;
    transition: opacity 0.3s;
}

.chat-header .close-btn:hover {
    opacity: 1;
}

.chat-messages {
    flex: 1;
    padding: 15px;
    overflow-y: auto;
    background: #f8f9fa;
}

.quick-actions {
    padding: 10px;
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    border-top: 1px solid #eee;
    background: white;
}

.action-btn {
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 20px;
    padding: 6px 12px;
    font-size: 13px;
    cursor: pointer;
    transition: all 0.3s;
    color: #2c3e50;
}

.action-btn:hover {
    background: #e9ecef;
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.chat-input {
    padding: 15px;
    border-top: 1px solid #eee;
    display: flex;
    gap: 10px;
    background: white;
    border-radius: 0 0 10px 10px;
}

.chat-input input {
    flex: 1;
    padding: 10px;
    border: 1px solid #e9ecef;
    border-radius: 20px;
    outline: none;
    font-size: 14px;
    transition: border-color 0.3s;
}

.chat-input input:focus {
    border-color: #2c3e50;
}

.chat-input button {
    background: #2c3e50;
    color: white;
    border: none;
    padding: 8px 20px;
    border-radius: 20px;
    cursor: pointer;
    font-weight: 600;
    transition: all 0.3s;
}

.chat-input button:hover {
    background: #1a252f;
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.chat-toggle {
    position: fixed;
    bottom: 20px;
    right: 20px;
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, #1a237e, #0d47a1);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    z-index: 1000;
    box-shadow: 0 2px 10px rgba(0,0,0,0.2);
    transition: all 0.3s;
}

.chat-toggle:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.25);
}

.chat-toggle i {
    color: white;
    font-size: 20px;
}

.message {
    margin-bottom: 12px;
    padding: 10px 15px;
    border-radius: 15px;
    max-width: 85%;
    word-wrap: break-word;
    position: relative;
    animation: messageSlide 0.3s ease-out;
}

@keyframes messageSlide {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.user-message {
    background: #e3f2fd;
    margin-left: auto;
    border-radius: 15px 15px 0 15px;
    color: #1565c0;
}

.bot-message {
    background: white;
    margin-right: auto;
    border-radius: 15px 15px 15px 0;
    color: #2c3e50;
    box-shadow: 0 2px 6px rgba(0,0,0,0.05);
}

.chat-messages::-webkit-scrollbar {
    width: 6px;
}

.chat-messages::-webkit-scrollbar-track {
    background: #f8f9fa;
}

.chat-messages::-webkit-scrollbar-thumb {
    background: #cbd3da;
    border-radius: 3px;
}

.typing-indicator {
    padding: 10px 15px;
    background: white;
    border-radius: 15px;
    margin-bottom: 12px;
    display: inline-flex;
    align-items: center;
    box-shadow: 0 2px 6px rgba(0,0,0,0.05);
}

.typing-indicator span {
    display: inline-block;
    width: 6px;
    height: 6px;
    background: #90a4ae;
    border-radius: 50%;
    margin-right: 4px;
    animation: typing 1s infinite;
}

.typing-indicator span:nth-child(2) { animation-delay: 0.2s; }
.typing-indicator span:nth-child(3) { animation-delay: 0.4s; }

@keyframes typing {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-4px); }
}

@media (max-width: 480px) {
    .chatbot-container {
        width: 100%;
        height: 100%;
        bottom: 0;
        right: 0;
        border-radius: 0;
    }
    
    .samvien-brand,
    .chat-header {
        border-radius: 0;
    }
}
</style>

<script>
let isVisible = false;

function toggleChat() {
    const chatbot = document.getElementById('<?php echo $panelType; ?>-chatbot');
    const toggle = document.getElementById('chat-toggle');
    
    isVisible = !isVisible;
    chatbot.style.display = isVisible ? 'flex' : 'none';
    toggle.style.display = isVisible ? 'none' : 'flex';
    
    if (isVisible) {
        document.getElementById('user-input').focus();
    }
}

function handleKeyPress(event) {
    if (event.key === 'Enter') {
        sendMessage();
    }
}

function showTypingIndicator() {
    const messages = document.getElementById('chat-messages');
    const indicator = document.createElement('div');
    indicator.className = 'typing-indicator';
    indicator.id = 'typing-indicator';
    indicator.innerHTML = '<span></span><span></span><span></span>';
    messages.appendChild(indicator);
    messages.scrollTop = messages.scrollHeight;
}

function hideTypingIndicator() {
    const indicator = document.getElementById('typing-indicator');
    if (indicator) {
        indicator.remove();
    }
}

function appendMessage(text, isUser = false) {
    const messages = document.getElementById('chat-messages');
    const message = document.createElement('div');
    message.className = `message ${isUser ? 'user-message' : 'bot-message'}`;
    message.textContent = text;
    messages.appendChild(message);
    messages.scrollTop = messages.scrollHeight;
}

function sendMessage(predefinedMessage = null) {
    const input = document.getElementById('user-input');
    const message = predefinedMessage || input.value;
    
    if (!message.trim()) return;
    
    if (!predefinedMessage) {
        input.value = '';
    }
    
    appendMessage(message, true);
    showTypingIndicator();
    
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
        appendMessage(data.response);
    })
    .catch(error => {
        hideTypingIndicator();
        appendMessage('Sorry, I encountered an error. Please try again.');
        console.error('Error:', error);
    });
}

// Welcome message configuration
const welcomeMessages = {
    admin: "👋 Welcome to Admin System Control!\n\n" +
           "I can help you manage all aspects of the system, including:\n" +
           "• System overview and statistics\n" +
           "• User management and activities\n" +
           "• Inventory and stock levels\n" +
           "• Sales and revenue reports\n\n" +
           "Try the quick action buttons below or type 'help' for a complete guide.",
           
    cashier: "👋 Welcome to Cashier Assistant!\n\n" +
            "I can help you with:\n" +
            "• Processing orders and payments\n" +
            "• Checking product availability\n" +
            "• Managing customer information\n" +
            "• Viewing your daily summary\n\n" +
            "Try the quick actions below or ask me anything!",
            
    customer: "👋 Welcome to SamVien Canteen!\n\n" +
             "I can help you with:\n" +
             "• Browsing our menu\n" +
             "• Placing orders\n" +
             "• Checking order status\n" +
             "• Finding today's specials\n\n" +
             "How can I assist you today?"
};

// Send welcome message when chat is first opened
document.addEventListener('DOMContentLoaded', () => {
    setTimeout(() => {
        appendMessage(welcomeMessages['<?php echo $panelType; ?>']);
    }, 500);
});
</script>