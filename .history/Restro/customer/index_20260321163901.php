<?php
session_start();
include('config/config.php');
//login 
if (isset($_POST['login'])) {
    $customer_email = $_POST['customer_email'];
    $plain_password = $_POST['customer_password'];
    
    // Updated: Support both modern password_hash() and legacy sha1(md5()) for backward compatibility
    $stmt = $mysqli->prepare("SELECT customer_email, customer_password, customer_id FROM rpos_customers WHERE customer_email = ?"); //sql to log in user
    $stmt->bind_param('s', $customer_email); //bind email parameter only
    $stmt->execute(); //execute bind 
    $stmt->bind_result($db_customer_email, $db_customer_password, $customer_id); //bind result
    $rs = $stmt->fetch();
    
    if ($rs) {
        // Try modern password_hash() first (works with mobile API registration)
        if (password_verify($plain_password, $db_customer_password)) {
            $_SESSION['customer_id'] = $customer_id;
            header("location:dashboard.php");
        } else {
            // Fallback: Try legacy sha1(md5()) for old accounts
            $legacy_password = sha1(md5($plain_password));
            if ($legacy_password === $db_customer_password) {
                $_SESSION['customer_id'] = $customer_id;
                // TODO: Consider rehashing old password to modern format on next login
                header("location:dashboard.php");
            } else {
                $err = "Incorrect Authentication Credentials ";
            }
        }
    } else {
        $err = "Incorrect Authentication Credentials ";
    }
}
require_once('partials/_head.php');
?>
<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        background: whitesmoke;
        min-height: 100vh;
        display: flex;
        justify-content: center;
        align-items: center;
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
    }

    .login-container {
        width: 100%;
        max-width: 380px;
        background: white;
        padding: 25px 30px;
        border-radius: 15px;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
    }

    .login-logo {
        width: 90px;
        height: 90px;
        margin: 0 auto 15px;
        display: flex;
        justify-content: center;
        align-items: center;
    }

    .login-logo img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        border-radius: 50%;
    }

    .samvien-title {
        text-align: center;
        margin-bottom: 8px;
    }

    .samvien-title h3 {
        font-size: 20px;
        font-weight: 700;
        color: #1a1a1a;
        margin-bottom: 0;
    }

    .login-title {
        margin-bottom: 20px;
    }

    .login-title h2 {
        font-size: 22px;
        font-weight: 700;
        color: #1a1a1a;
        margin-bottom: 4px;
    }

    .login-title p {
        font-size: 13px;
        color: #888;
        font-weight: 400;
    }

    .form-group {
        margin-bottom: 12px;
    }

    .form-group label {
        display: block;
        margin-bottom: 6px;
        font-size: 12px;
        color: #666;
        font-weight: 500;
    }

    .input-wrapper {
        position: relative;
        display: flex;
        align-items: center;
    }

    .input-icon {
        position: absolute;
        left: 0;
        top: 50%;
        transform: translateY(-50%);
        padding: 0 12px;
        color: #999;
        font-size: 16px;
        pointer-events: none;
    }

    .form-control {
        width: 100%;
        padding: 10px 12px 10px 42px;
        border: 1px solid #e0e0e0;
        border-radius: 10px;
        font-size: 13px;
        transition: all 0.3s ease;
        background-color: #f8f8f8;
        font-family: inherit;
    }

    .form-control:focus {
        outline: none;
        border-color: #667eea;
        background-color: #fff;
        box-shadow: 0 0 0 2px rgba(102, 126, 234, 0.1);
    }

    .form-control::placeholder {
        color: #bbb;
    }

    .toggle-password {
        position: absolute;
        right: 12px;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        cursor: pointer;
        color: #999;
        font-size: 16px;
        padding: 0;
        width: 24px;
        height: 24px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .toggle-password:hover {
        color: #667eea;
    }

    .forgot-password {
        text-align: right;
        margin-bottom: 12px;
    }

    .forgot-password a {
        font-size: 13px;
        color: #667eea;
        text-decoration: none;
        font-weight: 500;
    }

    .forgot-password a:hover {
        text-decoration: underline;
    }

    .error-message {
        background-color: #fee;
        color: #c33;
        padding: 10px;
        border-radius: 6px;
        margin-bottom: 12px;
        font-size: 12px;
        border-left: 3px solid #c33;
    }

    .success-message {
        background-color: #efe;
        color: #3c3;
        padding: 10px;
        border-radius: 6px;
        margin-bottom: 12px;
        font-size: 12px;
        border-left: 3px solid #3c3;
    }

    .btn {
        width: 100%;
        padding: 10px;
        border: none;
        border-radius: 10px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        margin-top: 6px;
    }

    .btn-login {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        box-shadow: 0 3px 12px rgba(102, 126, 234, 0.3);
    }

    .btn-login:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 16px rgba(102, 126, 234, 0.5);
    }

    .btn-login:active {
        transform: translateY(0);
    }

    .divider {
        display: flex;
        align-items: center;
        margin: 12px 0;
        color: #ccc;
    }

    .divider::before,
    .divider::after {
        content: '';
        flex: 1;
        height: 1px;
        background: #e0e0e0;
    }

    .divider span {
        padding: 0 8px;
        font-size: 12px;
        color: #999;
        font-weight: 500;
    }

    .btn-signup {
        background: white;
        color: #667eea;
        border: 2px solid #667eea;
    }

    .btn-signup:hover {
        background-color: #f5f5f5;
        transform: translateY(-1px);
    }

    .btn-signup:active {
        transform: translateY(0);
    }

    @media (max-width: 480px) {
        .login-container {
            padding: 20px 20px;
            margin: 15px;
            max-width: 100%;
        }

        .login-logo {
            width: 70px;
            height: 70px;
            margin: 0 auto 10px;
        }

        .login-title h2 {
            font-size: 20px;
        }

        .form-control {
            padding: 8px 10px 8px 38px;
            font-size: 12px;
        }
    }
</style>
<body>
    <div class="login-container">
        <!-- Logo -->
        <div class="login-logo">
            <img src="assets/img/icons/favicon.png" alt="SamVien Canteen Logo">
        </div>

        <!-- SamVien Title -->
        <div class="samvien-title">
            <h3>SamVien</h3>
        </div>

        <!-- Login Title -->
        <div class="login-title">
            <h2>Customer Login</h2>
            <p>Enter your credentials to continue</p>
        </div>

        <!-- Display Messages -->
        <?php if (isset($err)) { ?>
            <div class="error-message"><?php echo $err; ?></div>
        <?php } ?>

        <!-- Login Form -->
        <form method="post" role="form">
            <!-- Email Address -->
            <div class="form-group">
                <div class="input-wrapper">
                    <i class="input-icon fas fa-envelope"></i>
                    <input class="form-control" required name="customer_email" placeholder="Email address" type="email">
                </div>
            </div>

            <!-- Password -->
            <div class="form-group">
                <div class="input-wrapper">
                    <i class="input-icon fas fa-lock"></i>
                    <input class="form-control" required name="customer_password" id="password" placeholder="Password" type="password">
                    <button type="button" class="toggle-password" onclick="togglePassword('password')">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>

            <!-- Forgot Password Link -->
            <div class="forgot-password">
                <a href="../admin/forgot_pwd.php" target="_blank">Forgot Password?</a>
            </div>

            <!-- Login Button -->
            <button type="submit" name="login" class="btn btn-login">Login</button>

            <!-- Divider -->
            <div class="divider">
                <span>or</span>
            </div>

            <!-- Sign Up Button -->
            <button type="button" class="btn btn-signup" onclick="window.location.href='create_account.php'">Sign Up</button>
        </form>
    </div>

    <!-- FontAwesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <script>
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const button = event.target.closest('.toggle-password');
            const icon = button.querySelector('i');

            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                field.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
    </script>
</body>
</html>