<footer class="py-5">
  <div class="container">
    <div class="row align-items-center justify-content-xl-between">
      <div class="col-xl-6">
        <div class="copyright text-center text-xl-left text-muted">
        &copy; <?php echo date('Y'); ?> - Developed By Team BOTO
        </div>
      </div>
      <div class="col-xl-6">
        <ul class="nav nav-footer justify-content-center justify-content-xl-end">
          <li class="nav-item">
            <a href="" class="nav-link" target="_blank">SamVien Canteen</a>
          </li>
        </ul>
      </div>
    </div>
  </div>
</footer>

<!-- SamVien Assistant - Global Chatbot -->
<div class="floating-chatbot-wrapper">
  <?php require_once(__DIR__ . '/_floating_chatbot.php'); ?>
</div>

<style>
  .floating-chatbot-wrapper {
    position: fixed;
    bottom: 20px;
    right: 20px;
    z-index: 9999;
    pointer-events: auto;
  }
  
  /* Ensure the chatbot stays on top */
  #chat-button {
    position: relative;
    z-index: 10000;
  }
  
  /* Make sure chat window appears above other content */
  #chat-window {
    z-index: 10001;
  }
</style>

<!-- Core Scripts -->
<script src="../admin/assets/vendor/jquery/dist/jquery.min.js"></script>
<script src="../admin/assets/vendor/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
<script src="../admin/assets/js/argon.js?v=1.0.0"></script>