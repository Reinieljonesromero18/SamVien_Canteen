<?php
session_start();
include('config/config.php');
include('config/checklogin.php');
include('config/paypal-config.php');

check_login();
require_once('partials/_head.php');
?>

<body>
    <?php require_once('partials/_sidebar.php'); ?>
    <div class="main-content">
        <?php require_once('partials/_topnav.php'); ?>
        
        <div class="header pb-8 pt-5 pt-md-8">
            <span class="mask bg-gradient-dark opacity-8"></span>
            <div class="container-fluid">
                <div class="header-body"></div>
            </div>
        </div>

        <div class="container-fluid mt--8">
            <div class="row">
                <div class="col">
                    <div class="card shadow">
                        <div class="card-header border-0">
                            <h3>PayPal Configuration Test</h3>
                        </div>
                        <div class="card-body">
                            <table class="table">
                                <tr>
                                    <td><strong>Mode:</strong></td>
                                    <td><?php echo PAYPAL_MODE; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>API URL:</strong></td>
                                    <td><?php echo PAYPAL_API_URL; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Client ID:</strong></td>
                                    <td>
                                        <?php 
                                        if (PAYPAL_CLIENT_ID === 'YOUR_SANDBOX_CLIENT_ID') {
                                            echo '<span class="badge badge-danger">NOT CONFIGURED</span>';
                                        } else {
                                            echo '<span class="badge badge-success">CONFIGURED</span> - ' . substr(PAYPAL_CLIENT_ID, 0, 10) . '...';
                                        }
                                        ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Client Secret:</strong></td>
                                    <td>
                                        <?php 
                                        if (PAYPAL_CLIENT_SECRET === 'YOUR_SANDBOX_CLIENT_SECRET') {
                                            echo '<span class="badge badge-danger">NOT CONFIGURED</span>';
                                        } else {
                                            echo '<span class="badge badge-success">CONFIGURED</span>';
                                        }
                                        ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Return URL:</strong></td>
                                    <td><?php echo PAYPAL_RETURN_URL; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Cancel URL:</strong></td>
                                    <td><?php echo PAYPAL_CANCEL_URL; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>cURL Support:</strong></td>
                                    <td>
                                        <?php 
                                        if (function_exists('curl_init')) {
                                            echo '<span class="badge badge-success">AVAILABLE</span>';
                                        } else {
                                            echo '<span class="badge badge-danger">NOT AVAILABLE</span>';
                                        }
                                        ?>
                                    </td>
                                </tr>
                            </table>

                            <hr>
                            
                            <div class="alert alert-warning">
                                <h5>⚠️ Setup Required</h5>
                                <p>To enable PayPal payments, follow these steps:</p>
                                <ol>
                                    <li>Go to <a href="https://developer.paypal.com/" target="_blank">PayPal Developer</a></li>
                                    <li>Create an account and sign in</li>
                                    <li>Go to <strong>Apps & Credentials</strong></li>
                                    <li>Copy your <strong>Sandbox Client ID</strong> and <strong>Secret</strong></li>
                                    <li>Edit the file: <code>config/paypal-config.php</code></li>
                                    <li>Replace the placeholder values with your actual credentials</li>
                                    <li>Save and refresh this page</li>
                                </ol>
                            </div>

                            <?php if (PAYPAL_CLIENT_ID !== 'YOUR_SANDBOX_CLIENT_ID'): ?>
                                <div class="alert alert-success">
                                    ✅ PayPal is configured! You can now accept payments.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php require_once('partials/_footer.php'); ?>
    </div>

    <?php require_once('partials/_scripts.php'); ?>
</body>
</html>
