<?php
// settings.php
session_start();
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: index.php");
    exit();
}

include 'db.php';

// Handle settings updates
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_profile'])) {
        $username = $_POST['username'];
        $current_password = $_POST['current_password_profile'];
        
        // Verify current password first
        $check_sql = "SELECT password FROM admin WHERE id = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("i", $_SESSION['user_id']);
        $check_stmt->execute();
        $result = $check_stmt->get_result()->fetch_assoc();
        
        if (password_verify($current_password, $result['password'])) {
            $sql = "UPDATE admin SET username = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $username, $_SESSION['user_id']);
            
            if ($stmt->execute()) {
                $_SESSION['username'] = $username;
                $message = "Profile updated successfully!";
                $message_type = "success";
            } else {
                $message = "Error updating profile: " . $conn->error;
                $message_type = "error";
            }
        } else {
            $message = "Current password is incorrect!";
            $message_type = "error";
        }
    }
    
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if ($new_password !== $confirm_password) {
            $message = "New passwords do not match!";
            $message_type = "error";
        } else {
            // Verify current password
            $sql = "SELECT password FROM admin WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $_SESSION['user_id']);
            $stmt->execute();
            $result = $stmt->get_result()->fetch_assoc();
            
            if (password_verify($current_password, $result['password'])) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $sql = "UPDATE admin SET password = ? WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("si", $hashed_password, $_SESSION['user_id']);
                
                if ($stmt->execute()) {
                    $message = "Password changed successfully!";
                    $message_type = "success";
                } else {
                    $message = "Error updating password: " . $conn->error;
                    $message_type = "error";
                }
            } else {
                $message = "Current password is incorrect!";
                $message_type = "error";
            }
        }
    }
    
    if (isset($_POST['update_settings'])) {
        $hotel_name = $_POST['hotel_name'];
        $check_in_time = $_POST['check_in_time'];
        $check_out_time = $_POST['check_out_time'];
        $max_guests = $_POST['max_guests'];
        $cancellation_policy = $_POST['cancellation_policy'];
        
        // Since we don't have a settings table, we'll store in a simple file or session
        $settings = [
            'hotel_name' => $hotel_name,
            'check_in_time' => $check_in_time,
            'check_out_time' => $check_out_time,
            'max_guests' => $max_guests,
            'cancellation_policy' => $cancellation_policy,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        file_put_contents('hotel_settings.json', json_encode($settings));
        $message = "Settings updated successfully!";
        $message_type = "success";
    }
}

// Get admin profile - FIXED: based on your admin table structure
$sql = "SELECT username FROM admin WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$admin = $result->fetch_assoc();

// Load hotel settings if exists
$settings = [];
if (file_exists('hotel_settings.json')) {
    $settings = json_decode(file_get_contents('hotel_settings.json'), true);
}

// Get database statistics
$total_rooms = $conn->query("SELECT COUNT(*) as count FROM rooms")->fetch_assoc()['count'];
$total_guests = $conn->query("SELECT COUNT(*) as count FROM guests")->fetch_assoc()['count'];
$total_reservations = $conn->query("SELECT COUNT(*) as count FROM reservations")->fetch_assoc()['count'];
$active_reservations = $conn->query("SELECT COUNT(*) as count FROM reservations WHERE status = 'checked_in'")->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - NAROCAFRA HOTEL</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #0c2461;
            --secondary: #1e3799;
            --accent: #f6b93b;
            --light: #f8f9fa;
            --dark: #2c3e50;
            --gray: #7f8c8d;
            --success: #27ae60;
            --danger: #e74c3c;
            --shadow: 0 5px 15px rgba(0,0,0,0.1);
            --radius: 10px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #f5f7fa;
            color: var(--dark);
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 250px;
            background: var(--primary);
            color: white;
            padding: 20px 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }

        .logo {
            padding: 0 20px 30px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 20px;
        }

        .logo h2 {
            color: var(--accent);
            font-size: 24px;
        }

        .logo p {
            font-size: 12px;
            opacity: 0.8;
            margin-top: 5px;
        }

        .nav-menu {
            list-style: none;
        }

        .nav-menu li {
            margin-bottom: 5px;
        }

        .nav-menu a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 15px 20px;
            color: white;
            text-decoration: none;
            transition: all 0.3s;
        }

        .nav-menu a:hover, .nav-menu a.active {
            background: rgba(255,255,255,0.1);
            border-left: 4px solid var(--accent);
        }

        .nav-menu i {
            width: 20px;
            text-align: center;
        }

        .user-info {
            padding: 20px;
            border-top: 1px solid rgba(255,255,255,0.1);
            margin-top: 20px;
        }

        .user-info p {
            margin-bottom: 5px;
            font-size: 14px;
        }

        .logout-btn {
            display: inline-block;
            background: var(--accent);
            color: var(--primary);
            padding: 8px 15px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            margin-top: 10px;
            transition: all 0.3s;
        }

        .logout-btn:hover {
            background: #e5a82b;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 20px;
        }

        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 2px solid #eee;
        }

        .top-bar h1 {
            color: var(--primary);
        }

        /* Alerts */
        .alert {
            padding: 15px 20px;
            border-radius: var(--radius);
            margin-bottom: 20px;
            font-weight: 500;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* Tabs */
        .settings-tabs {
            display: flex;
            border-bottom: 1px solid #ddd;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .tab {
            padding: 15px 30px;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
            font-weight: 500;
            color: var(--gray);
        }
        
        .tab:hover {
            color: var(--primary);
        }
        
        .tab.active {
            border-bottom-color: var(--primary);
            color: var(--primary);
            font-weight: 600;
        }
        
        .tab-content {
            display: none;
            animation: fadeIn 0.3s ease-in;
        }
        
        .tab-content.active {
            display: block;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        /* Settings Section */
        .settings-section {
            background: white;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 30px;
            margin-bottom: 20px;
        }
        
        .settings-section h3 {
            color: var(--primary);
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .settings-section h3 i {
            color: var(--accent);
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark);
            font-size: 14px;
        }

        .form-group label.required:after {
            content: " *";
            color: var(--danger);
        }

        .form-control {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: var(--radius);
            font-size: 14px;
            transition: all 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(246, 185, 59, 0.1);
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 15px;
        }
        
        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }
        
        .password-requirements {
            font-size: 12px;
            color: var(--gray);
            margin-top: 5px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .password-strength {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            margin-right: 5px;
        }
        
        /* Buttons */
        .btn {
            background: var(--accent);
            color: var(--primary);
            border: none;
            padding: 12px 24px;
            border-radius: var(--radius);
            cursor: pointer;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            transition: all 0.3s;
            font-size: 14px;
        }

        .btn:hover {
            background: #e5a82b;
            transform: translateY(-2px);
        }

        .btn-primary {
            background: var(--secondary);
            color: white;
        }

        .btn-primary:hover {
            background: #1a2980;
        }

        .btn-success {
            background: var(--success);
            color: white;
        }

        .btn-success:hover {
            background: #219653;
        }

        .btn-danger {
            background: var(--danger);
            color: white;
        }

        .btn-danger:hover {
            background: #c0392b;
        }

        /* System Info */
        .system-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        
        .info-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: var(--radius);
            border-left: 4px solid var(--primary);
        }
        
        .info-label {
            font-size: 12px;
            color: var(--gray);
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .info-value {
            font-weight: 600;
            color: var(--dark);
            font-size: 16px;
        }

        /* Statistics Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            text-align: center;
            border-top: 4px solid var(--primary);
        }

        .stat-card .value {
            font-size: 28px;
            font-weight: 700;
            color: var(--primary);
            margin: 10px 0;
        }

        .stat-card .label {
            color: var(--gray);
            font-size: 14px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                position: relative;
                height: auto;
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .dashboard-container {
                flex-direction: column;
            }
            
            .settings-tabs {
                flex-direction: column;
            }
            
            .tab {
                text-align: center;
                border-bottom: 1px solid #eee;
            }
            
            .tab.active {
                border-bottom: 3px solid var(--primary);
            }
            
            .top-bar {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="logo">
                <h2><i class="fas fa-hotel"></i> NAROCAFRA</h2>
                <p>Hotel Management System</p>
            </div>
            
            <ul class="nav-menu">
                <li><a href="admin_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="rooms_management.php"><i class="fas fa-bed"></i> Rooms Management</a></li>
                <li><a href="reservations.php"><i class="fas fa-calendar-check"></i> Reservations</a></li>
                <li><a href="guests.php"><i class="fas fa-users"></i> Guests</a></li>
                <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
                <li><a href="settings.php" class="active"><i class="fas fa-cog"></i> Settings</a></li>
            </ul>
            
            <div class="user-info">
                <p><strong>Logged in as:</strong></p>
                <p><?php echo htmlspecialchars($_SESSION['username']); ?> (Admin)</p>
                <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <div class="top-bar">
                <h1><i class="fas fa-cog"></i> System Settings</h1>
                <div style="color: var(--gray); font-size: 14px;">
                    <i class="fas fa-calendar-alt"></i> <?php echo date('F j, Y'); ?>
                </div>
            </div>
            
            <?php if ($message): ?>
                <div class="alert <?php echo $message_type == 'success' ? 'alert-success' : 'alert-error'; ?>">
                    <i class="fas <?php echo $message_type == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="label">Total Rooms</div>
                    <div class="value"><?php echo $total_rooms; ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="label">Total Guests</div>
                    <div class="value"><?php echo $total_guests; ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="label">Total Reservations</div>
                    <div class="value"><?php echo $total_reservations; ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="label">Active Stays</div>
                    <div class="value"><?php echo $active_reservations; ?></div>
                </div>
            </div>
            
            <!-- Tabs -->
            <div class="settings-tabs">
                <div class="tab active" onclick="openTab('profile')">
                    <i class="fas fa-user"></i> Profile
                </div>
                <div class="tab" onclick="openTab('password')">
                    <i class="fas fa-lock"></i> Password
                </div>
                <div class="tab" onclick="openTab('hotel')">
                    <i class="fas fa-hotel"></i> Hotel Settings
                </div>
                <div class="tab" onclick="openTab('system')">
                    <i class="fas fa-server"></i> System Info
                </div>
            </div>
            
            <!-- Profile Tab -->
            <div id="profile" class="tab-content active">
                <div class="settings-section">
                    <h3><i class="fas fa-user-cog"></i> Admin Profile Settings</h3>
                    <form method="POST">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="username" class="required">Username</label>
                                <input type="text" class="form-control" id="username" name="username" 
                                       value="<?php echo htmlspecialchars($admin['username']); ?>" required
                                       placeholder="Enter your username">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="current_password_profile" class="required">Current Password</label>
                                <input type="password" class="form-control" id="current_password_profile" 
                                       name="current_password_profile" required
                                       placeholder="Enter current password to confirm changes">
                                <small style="color: var(--gray); font-size: 12px;">
                                    Required to update profile information
                                </small>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-success" name="update_profile">
                                <i class="fas fa-save"></i> Update Profile
                            </button>
                            <button type="button" class="btn" onclick="resetProfileForm()" style="background: #f8f9fa; color: var(--dark);">
                                <i class="fas fa-redo"></i> Reset
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Password Tab -->
            <div id="password" class="tab-content">
                <div class="settings-section">
                    <h3><i class="fas fa-key"></i> Change Password</h3>
                    <form method="POST" id="passwordForm">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="current_password" class="required">Current Password</label>
                                <input type="password" class="form-control" id="current_password" name="current_password" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="new_password" class="required">New Password</label>
                                <input type="password" class="form-control" id="new_password" name="new_password" required>
                                <div class="password-requirements">
                                    <span class="password-strength" id="strengthIndicator"></span>
                                    <span id="passwordFeedback">Enter a new password</span>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="confirm_password" class="required">Confirm New Password</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                <div id="passwordMatch" style="font-size: 12px; margin-top: 5px;"></div>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-success" name="change_password">
                                <i class="fas fa-key"></i> Change Password
                            </button>
                            <button type="button" class="btn" onclick="resetPasswordForm()" style="background: #f8f9fa; color: var(--dark);">
                                <i class="fas fa-times"></i> Clear
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Hotel Settings Tab -->
            <div id="hotel" class="tab-content">
                <div class="settings-section">
                    <h3><i class="fas fa-sliders-h"></i> Hotel Configuration</h3>
                    <form method="POST">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="hotel_name" class="required">Hotel Name</label>
                                <input type="text" class="form-control" id="hotel_name" name="hotel_name" 
                                       value="<?php echo htmlspecialchars($settings['hotel_name'] ?? 'NAROCAFRA HOTEL'); ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="check_in_time" class="required">Check-in Time</label>
                                <input type="time" class="form-control" id="check_in_time" name="check_in_time" 
                                       value="<?php echo htmlspecialchars($settings['check_in_time'] ?? '14:00'); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="check_out_time" class="required">Check-out Time</label>
                                <input type="time" class="form-control" id="check_out_time" name="check_out_time" 
                                       value="<?php echo htmlspecialchars($settings['check_out_time'] ?? '12:00'); ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="max_guests" class="required">Maximum Guests per Room</label>
                                <input type="number" class="form-control" id="max_guests" name="max_guests" min="1" max="10"
                                       value="<?php echo htmlspecialchars($settings['max_guests'] ?? 4); ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="cancellation_policy">Cancellation Policy</label>
                                <textarea class="form-control" id="cancellation_policy" name="cancellation_policy" 
                                          rows="4" placeholder="Enter cancellation policy details..."><?php echo htmlspecialchars($settings['cancellation_policy'] ?? 'Free cancellation up to 24 hours before check-in. No refund for same-day cancellations.'); ?></textarea>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-success" name="update_settings">
                                <i class="fas fa-save"></i> Save Settings
                            </button>
                            <button type="button" class="btn" onclick="loadDefaultSettings()" style="background: #f8f9fa; color: var(--dark);">
                                <i class="fas fa-undo"></i> Load Defaults
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- System Info Tab -->
            <div id="system" class="tab-content">
                <div class="settings-section">
                    <h3><i class="fas fa-info-circle"></i> System Information</h3>
                    
                    <div class="system-info">
                        <div class="info-item">
                            <div class="info-label">PHP Version</div>
                            <div class="info-value"><?php echo phpversion(); ?></div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">Database System</div>
                            <div class="info-value">MySQL</div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">Server Software</div>
                            <div class="info-value"><?php echo $_SERVER['SERVER_SOFTWARE']; ?></div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">Server Time</div>
                            <div class="info-value"><?php echo date('Y-m-d H:i:s'); ?></div>
                        </div>
                    </div>
                    
                    <h3 style="margin-top: 30px;"><i class="fas fa-database"></i> Database Statistics</h3>
                    <div class="system-info">
                        <div class="info-item">
                            <div class="info-label">Rooms Table</div>
                            <div class="info-value"><?php echo $total_rooms; ?> records</div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">Guests Table</div>
                            <div class="info-value"><?php echo $total_guests; ?> records</div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">Reservations Table</div>
                            <div class="info-value"><?php echo $total_reservations; ?> records</div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-label">Settings File</div>
                            <div class="info-value"><?php echo file_exists('hotel_settings.json') ? 'Exists' : 'Not found'; ?></div>
                        </div>
                    </div>
                    
                    <h3 style="margin-top: 30px;"><i class="fas fa-tools"></i> System Maintenance</h3>
                    <div class="form-actions">
                        <button type="button" class="btn btn-primary" onclick="backupDatabase()">
                            <i class="fas fa-database"></i> Backup Database
                        </button>
                        <button type="button" class="btn" onclick="optimizeDatabase()">
                            <i class="fas fa-wrench"></i> Optimize Tables
                        </button>
                        <button type="button" class="btn btn-danger" onclick="systemDiagnostics()">
                            <i class="fas fa-heartbeat"></i> Run Diagnostics
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    // Tab functionality
    function openTab(tabName) {
        // Hide all tab contents
        document.querySelectorAll('.tab-content').forEach(tab => {
            tab.classList.remove('active');
        });
        
        // Remove active class from all tabs
        document.querySelectorAll('.tab').forEach(tab => {
            tab.classList.remove('active');
        });
        
        // Show selected tab content and mark tab as active
        document.getElementById(tabName).classList.add('active');
        event.currentTarget.classList.add('active');
        
        // Store active tab in localStorage
        localStorage.setItem('activeTab', tabName);
    }
    
    // Restore active tab on page load
    window.onload = function() {
        const activeTab = localStorage.getItem('activeTab') || 'profile';
        document.querySelectorAll('.tab').forEach(tab => {
            if (tab.textContent.includes(activeTab.charAt(0).toUpperCase() + activeTab.slice(1))) {
                tab.click();
            }
        });
        
        // Initialize password strength checker
        initPasswordStrength();
    };
    
    function resetProfileForm() {
        if (confirm('Reset all profile changes?')) {
            document.querySelector('#profile form').reset();
            document.getElementById('username').value = '<?php echo htmlspecialchars($admin['username']); ?>';
        }
    }
    
    function resetPasswordForm() {
        if (confirm('Clear password fields?')) {
            document.getElementById('passwordForm').reset();
            document.getElementById('passwordFeedback').textContent = 'Enter a new password';
            document.getElementById('strengthIndicator').style.backgroundColor = '#ddd';
            document.getElementById('passwordMatch').textContent = '';
        }
    }
    
    function loadDefaultSettings() {
        if (confirm('Load default settings? This will reset all custom values.')) {
            document.getElementById('hotel_name').value = 'NAROCAFRA HOTEL';
            document.getElementById('check_in_time').value = '14:00';
            document.getElementById('check_out_time').value = '12:00';
            document.getElementById('max_guests').value = '4';
            document.getElementById('cancellation_policy').value = 'Free cancellation up to 24 hours before check-in. No refund for same-day cancellations.';
        }
    }
    
    function backupDatabase() {
        if (confirm('Create a backup of the database? This may take a moment.')) {
            alert('Backup process started. Please wait...');
            // In real app: window.location.href = 'backup_database.php';
        }
    }
    
    function optimizeDatabase() {
        if (confirm('Optimize database tables for better performance?')) {
            alert('Optimization process started...');
            // In real app: window.location.href = 'optimize_database.php';
        }
    }
    
    function systemDiagnostics() {
        alert('Running system diagnostics...');
        // In real app: window.location.href = 'system_diagnostics.php';
    }
    
    // Password strength checker
    function initPasswordStrength() {
        const newPassword = document.getElementById('new_password');
        const confirmPassword = document.getElementById('confirm_password');
        const strengthIndicator = document.getElementById('strengthIndicator');
        const passwordFeedback = document.getElementById('passwordFeedback');
        const passwordMatch = document.getElementById('passwordMatch');
        
        newPassword.addEventListener('input', function() {
            const password = this.value;
            const strength = checkPasswordStrength(password);
            updateStrengthUI(strength, password);
        });
        
        confirmPassword.addEventListener('input', function() {
            const newPass = newPassword.value;
            const confirmPass = this.value;
            
            if (confirmPass.length === 0) {
                passwordMatch.textContent = '';
                passwordMatch.style.color = '';
            } else if (newPass === confirmPass) {
                passwordMatch.textContent = '✓ Passwords match';
                passwordMatch.style.color = 'green';
            } else {
                passwordMatch.textContent = '✗ Passwords do not match';
                passwordMatch.style.color = 'red';
            }
        });
    }
    
    function checkPasswordStrength(password) {
        let strength = 0;
        
        // Length check
        if (password.length >= 8) strength++;
        if (password.length >= 12) strength++;
        
        // Complexity checks
        if (/[A-Z]/.test(password)) strength++;
        if (/[0-9]/.test(password)) strength++;
        if (/[^A-Za-z0-9]/.test(password)) strength++;
        
        return Math.min(strength, 5); // Max 5
    }
    
    function updateStrengthUI(strength, password) {
        const strengthIndicator = document.getElementById('strengthIndicator');
        const passwordFeedback = document.getElementById('passwordFeedback');
        
        if (password.length === 0) {
            strengthIndicator.style.backgroundColor = '#ddd';
            passwordFeedback.textContent = 'Enter a new password';
            passwordFeedback.style.color = 'var(--gray)';
            return;
        }
        
        const colors = ['#e74c3c', '#e67e22', '#f1c40f', '#2ecc71', '#27ae60'];
        const messages = ['Very Weak', 'Weak', 'Fair', 'Good', 'Strong'];
        
        strengthIndicator.style.backgroundColor = colors[strength - 1] || '#ddd';
        passwordFeedback.textContent = messages[strength - 1] || 'Enter password';
        passwordFeedback.style.color = colors[strength - 1] || 'var(--gray)';
    }
    
    // Form validation
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function(e) {
            const requiredFields = this.querySelectorAll('[required]');
            let isValid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.style.borderColor = 'var(--danger)';
                } else {
                    field.style.borderColor = '';
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                alert('Please fill in all required fields.');
            }
        });
    });
    </script>
</body>
</html>
<?php 
$stmt->close();
$conn->close(); 
?>