<?php
session_start();
include('config/config.php');
//login 
if (isset($_POST['addCustomer'])) {
    //Prevent Posting Blank Values
    if (empty($_POST["customer_phoneno"]) || empty($_POST["customer_name"]) || empty($_POST['customer_email']) || empty($_POST['customer_password']) || empty($_POST['customer_password_confirm'])) {
        $err = "Blank Values Not Accepted";
    } else if ($_POST['customer_password'] !== $_POST['customer_password_confirm']) {
        $err = "Passwords Do Not Match";
    } else {
        $customer_name = $_POST['customer_name'];
        $customer_phoneno = $_POST['customer_phoneno'];
        $customer_email = $_POST['customer_email'];
        $customer_password = password_hash($_POST['customer_password'], PASSWORD_DEFAULT); //Hash password securely
        $customer_id = $_POST['customer_id'];

        //Insert Captured information to a database table
        $postQuery = "INSERT INTO rpos_customers (customer_id, customer_name, customer_phoneno, customer_email, customer_password) VALUES(?,?,?,?,?)";
        $postStmt = $mysqli->prepare($postQuery);
        //bind paramaters
        $rc = $postStmt->bind_param('sssss', $customer_id, $customer_name, $customer_phoneno, $customer_email, $customer_password);
        $postStmt->execute();
        //declare a varible which will be passed to alert function
        if ($postStmt) {
            $success = "Customer Account Created" && header("refresh:1; url=index.php");
        } else {
            $err = "Please Try Again Or Try Later";
        }
    }
}
require_once('partials/_head.php');
require_once('config/code-generator.php');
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

    .signup-container {
        width: 100%;
        max-width: 400px;
        background: white;
        padding: 25px 30px;
        border-radius: 15px;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
    }

    .signup-header {
        display: flex;
        align-items: center;
        margin-bottom: 20px;
        position: relative;
    }

    .back-btn {
        background: none;
        border: none;
        font-size: 24px;
        cursor: pointer;
        color: #333;
        padding: 0;
        width: 32px;
        height: 32px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .back-btn:hover {
        opacity: 0.7;
    }

    .signup-header h1 {
        position: absolute;
        left: 50%;
        transform: translateX(-50%);
        font-size: 20px;
        font-weight: 600;
        color: #333;
    }

    .signup-title {
        margin-bottom: 12px;
    }

    .signup-title h2 {
        font-size: 22px;
        font-weight: 700;
        color: #1a1a1a;
        margin-bottom: 4px;
    }

    .signup-title p {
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

    .terms-group {
        display: flex;
        align-items: center;
        margin: 12px 0;
    }

    .terms-group label {
        display: flex;
        align-items: center;
        cursor: pointer;
        margin: 0;
        font-size: 12px;
        color: #333;
    }

    .terms-group input[type="checkbox"] {
        width: 16px;
        height: 16px;
        margin-right: 8px;
        cursor: pointer;
        accent-color: #667eea;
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

    .btn-signup {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        box-shadow: 0 3px 12px rgba(102, 126, 234, 0.3);
    }

    .btn-signup:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 16px rgba(102, 126, 234, 0.5);
    }

    .btn-signup:active {
        transform: translateY(0);
    }

    .login-link {
        text-align: center;
        margin-top: 12px;
        font-size: 13px;
        color: #666;
    }

    .login-link a {
        color: #667eea;
        text-decoration: none;
        font-weight: 600;
    }

    .login-link a:hover {
        text-decoration: underline;
    }

    @media (max-width: 480px) {
        .signup-container {
            padding: 20px 20px;
            margin: 15px;
            max-width: 100%;
        }

        .signup-title h2 {
            font-size: 20px;
        }

        .form-control {
            padding: 8px 10px 8px 38px;
            font-size: 12px;
        }
    }
</style>
<body>
    <div class="signup-container">
        <!-- Header with Back Button -->
        <div class="signup-header">
            <button class="back-btn" onclick="history.back()">←</button>
            <h1>Sign Up</h1>
        </div>

        <!-- Title Section -->
        <div class="signup-title">
            <h2>Create Account</h2>
            <p>Join us for amazing food delivery</p>
        </div>

        <!-- Display Messages -->
        <?php if (isset($err)) { ?>
            <div class="error-message"><?php echo $err; ?></div>
        <?php } ?>
        <?php if (isset($success)) { ?>
            <div class="success-message"><?php echo $success; ?></div>
        <?php } ?>

        <!-- Signup Form -->
        <form method="post" role="form">
            <!-- Full Name -->
            <div class="form-group">
                <div class="input-wrapper">
                    <i class="input-icon fas fa-user"></i>
                    <input class="form-control" required name="customer_name" placeholder="Full Name" type="text">
                    <input class="form-control" value="<?php echo $cus_id; ?>" required name="customer_id" type="hidden">
                </div>
            </div>

            <!-- Email Address -->
            <div class="form-group">
                <div class="input-wrapper">
                    <i class="input-icon fas fa-envelope"></i>
                    <input class="form-control" required name="customer_email" placeholder="Email Address" type="email">
                </div>
            </div>

            <!-- Phone Number -->
            <div class="form-group">
                <div class="input-wrapper">
                    <i class="input-icon fas fa-phone"></i>
                    <input class="form-control" required name="customer_phoneno" placeholder="Phone Number" type="text">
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

            <!-- Confirm Password -->
            <div class="form-group">
                <div class="input-wrapper">
                    <i class="input-icon fas fa-lock"></i>
                    <input class="form-control" required name="customer_password_confirm" id="confirm-password" placeholder="Confirm Password" type="password">
                    <button type="button" class="toggle-password" onclick="togglePassword('confirm-password')">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>

            <!-- Terms & Conditions -->
            <div class="terms-group">
                <label>
                    <input type="checkbox" name="terms" required>
                    <span>I agree to Terms & Conditions</span>
                </label>
            </div>

            <!-- Sign Up Button -->
            <button type="submit" name="addCustomer" class="btn btn-signup">Sign Up</button>

            <!-- Login Link -->
            <div class="login-link">
                Already have an account? <a href="index.php">Login</a>
            </div>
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

        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm-password').value;
            const terms = document.querySelector('input[name="terms"]').checked;

            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match!');
                return false;
            }

            if (!terms) {
                e.preventDefault();
                alert('Please agree to Terms & Conditions');
                return false;
            }
        });
    </script>
</body>

</html>