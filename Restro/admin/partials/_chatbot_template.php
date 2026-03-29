<?php
if (!isset($panelType)) $panelType = 'admin';
if (!isset($panelTitle)) $panelTitle = 'Admin Assistant';
?>

<div id="<?php echo $panelType; ?>-chatbot" class="chatbot-container" style="display: none;">
    <div class="chat-header">
        <h5><i class="fas fa-robot"></i> <?php echo $panelTitle; ?></h5>
        <button class="close-btn" onclick="toggleChat()"><i class="fas fa-times"></i></button>
    </div>
    
    <div id="chat-messages" class="chat-messages"></div>
    
    <div class="quick-actions">
        <?php foreach ($quickActions as $action): ?>
            <button class="action-btn" onclick="sendMessage('<?php echo $action['command']; ?>')">
                <?php echo $action['icon']; ?> <?php echo $action['text']; ?>
            </button>
        <?php endforeach; ?>
    </div>
    
    <div class="chat-input">
        <input type="text" id="user-input" placeholder="Type your message..." onkeypress="handleKeyPress(event)">
        <button onclick="sendMessage()"><i class="fas fa-paper-plane"></i></button>
    </div>
</div>

<div id="chat-toggle" class="chat-toggle" onclick="toggleChat()">
    <i class="fas fa-comments"></i>
</div>