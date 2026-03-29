<?php
$staff_id = $_SESSION['staff_id'];
//$login_id = $_SESSION['login_id'];
$ret = "SELECT * FROM  rpos_staff  WHERE staff_id = '$staff_id'";
$stmt = $mysqli->prepare($ret);
$stmt->execute();
$res = $stmt->get_result();
while ($staff = $res->fetch_object()) {
?>
    <style>
        .profile-dropdown {
            position: relative;
            display: inline-block;
        }
        
        .profile-menu {
            display: none;
            position: absolute;
            right: 0;
            top: 100%;
            background-color: white;
            min-width: 160px;
            box-shadow: 0 2px 10px rgba(0,0,0,.1);
            z-index: 9999;
            border-radius: 4px;
            margin-top: 0.5rem;
        }
        
        .profile-menu.show {
            display: block !important;
        }
        
        .profile-button {
            background: none;
            border: none;
            padding: 0;
            display: flex;
            align-items: center;
            cursor: pointer;
            color: white;
        }
        
        .profile-menu-item {
            display: block;
            width: 100%;
            padding: 0.5rem 1rem;
            clear: both;
            text-align: inherit;
            white-space: nowrap;
            background-color: transparent;
            border: 0;
            color: #333;
            text-decoration: none;
        }
        
        .profile-menu-item:hover {
            background-color: #f6f9fc;
            text-decoration: none;
            color: #333;
        }
        
        .profile-menu-header {
            padding: 0.5rem 1rem;
            margin-bottom: 0;
            font-size: 0.875rem;
            color: #8898aa;
            white-space: nowrap;
            background-color: transparent;
        }
        
        .profile-divider {
            height: 0;
            margin: 0.5rem 0;
            overflow: hidden;
            border-top: 1px solid #e9ecef;
        }

        .profile-menu-item i {
            margin-right: 0.5rem;
        }
    </style>

    <nav class="navbar navbar-top navbar-expand-md navbar-dark" id="navbar-main">
        <div class="container-fluid">
            <!-- Brand -->
            <a class="h4 mb-0 text-white text-uppercase d-none d-lg-inline-block" href="dashboard.php"><?php echo $staff->staff_name; ?> Dashboard</a>

            <!-- User -->
            <ul class="navbar-nav align-items-center">
                <li class="nav-item profile-dropdown">
                    <button class="nav-link pr-0 profile-button" onclick="toggleProfileMenu(event)">
                        <div class="media align-items-center">
                            <span class="avatar avatar-sm rounded-circle">
                                <?php
                                $check_column = $mysqli->query("SHOW COLUMNS FROM rpos_staff LIKE 'profile_img'");
                                if ($check_column->num_rows > 0 && isset($staff->profile_img) && !empty($staff->profile_img)) {
                                    echo '<img alt="Image placeholder" src="assets/img/profile/' . htmlspecialchars($staff->profile_img) . '">';
                                } else {
                                    echo '<img alt="Image placeholder" src="../admin/assets/img/theme/user-a-min.png">';
                                }
                                ?>
                            </span>
                            <div class="media-body ml-2 d-none d-lg-block">
                                <span class="mb-0 text-sm text-white font-weight-bold"><?php echo $staff->staff_name; ?></span>
                            </div>
                        </div>
                    </button>
                    <div class="profile-menu" id="profileMenu">
                        <div class="profile-menu-header">
                            <h6 class="text-overflow m-0">Welcome!</h6>
                        </div>
                        <a href="change_profile.php" class="profile-menu-item">
                            <i class="ni ni-single-02"></i>
                            <span>My profile</span>
                        </a>
                        <div class="profile-divider"></div>
                        <a href="logout.php" class="profile-menu-item">
                            <i class="ni ni-user-run"></i>
                            <span>Logout</span>
                        </a>
                    </div>
                </li>
            </ul>
        </div>
    </nav>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Close menu when clicking outside
            document.addEventListener('click', function(event) {
                var menu = document.getElementById('profileMenu');
                var button = event.target.closest('.profile-button');
                var menuClick = event.target.closest('.profile-menu');
                
                if (!button && !menuClick && menu.classList.contains('show')) {
                    menu.classList.remove('show');
                }
            });

            // Keep menu open when clicking inside it
            document.querySelector('.profile-menu').addEventListener('click', function(event) {
                event.stopPropagation();
            });
        });

        function toggleProfileMenu(event) {
            event.preventDefault();
            event.stopPropagation();
            var menu = document.getElementById('profileMenu');
            menu.classList.toggle('show');
        }
    </script>
<?php } ?>