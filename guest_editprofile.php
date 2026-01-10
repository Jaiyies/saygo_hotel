<?php
// guest_editprofile.php
session_start();
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'guest') {
    header("Location: index.php");
    exit();
}

include 'db.php';

$guest_id = $_SESSION['user_id'];

// Get guest details
$guest_sql = "SELECT * FROM guests WHERE id = ?";
$stmt = $conn->prepare($guest_sql);
$stmt->bind_param("i", $guest_id);
$stmt->execute();
$guest_result = $stmt->get_result();
$guest = $guest_result->fetch_assoc();

$message = '';
$message_type = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    
    // Check if email exists for other users
    $check_email_sql = "SELECT id FROM guests WHERE email = ? AND id != ?";
    $check_email_stmt = $conn->prepare($check_email_sql);
    $check_email_stmt->bind_param("si", $email, $guest_id);
    $check_email_stmt->execute();
    $check_email_result = $check_email_stmt->get_result();
    
    if ($check_email_result->num_rows > 0) {
        $message = "Email already exists! Please use a different email.";
        $message_type = 'error';
    } else {
        // Update profile
        $update_sql = "UPDATE guests SET name = ?, email = ?, phone = ? WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("sssi", $name, $email, $phone, $guest_id);
        
        if ($update_stmt->execute()) {
            $message = "Profile updated successfully!";
            $message_type = 'success';
            
            // Update session
            $_SESSION['guest_name'] = $name;
            
            // Refresh guest data
            $guest = ['name' => $name, 'email' => $email, 'phone' => $phone];
        } else {
            $message = "Failed to update profile. Please try again.";
            $message_type = 'error';
        }
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Verify current password
    $check_password_sql = "SELECT password FROM guests WHERE id = ?";
    $check_password_stmt = $conn->prepare($check_password_sql);
    $check_password_stmt->bind_param("i", $guest_id);
    $check_password_stmt->execute();
    $password_result = $check_password_stmt->get_result();
    $password_data = $password_result->fetch_assoc();
    
    // For demo, check plain text password
    // In real app, use: password_verify($current_password, $password_data['password'])
    $password_matches = ($current_password === $password_data['password']) || 
                       password_verify($current_password, $password_data['password']);
    
    if (!$password_matches) {
        $message = "Current password is incorrect!";
        $message_type = 'error';
    } elseif ($new_password !== $confirm_password) {
        $message = "New passwords do not match!";
        $message_type = 'error';
    } elseif (strlen($new_password) < 6) {
        $message = "New password must be at least 6 characters!";
        $message_type = 'error';
    } else {
        // Hash new password
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        
        // Update password
        $update_password_sql = "UPDATE guests SET password = ? WHERE id = ?";
        $update_password_stmt = $conn->prepare($update_password_sql);
        $update_password_stmt->bind_param("si", $hashed_password, $guest_id);
        
        if ($update_password_stmt->execute()) {
            $message = "Password changed successfully!";
            $message_type = 'success';
        } else {
            $message = "Failed to change password. Please try again.";
            $message_type = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile - NAROCAFRA HOTEL</title>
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
            --info: #3498db;
            --warning: #f39c12;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e8f0 100%);
            min-height: 100vh;
        }
        
        .profile-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px 20px;
        }
        
        /* Header */
        .guest-header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 15px;
            padding: 40px;
            margin-bottom: 40px;
            box-shadow: 0 10px 30px rgba(12, 36, 97, 0.2);
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: white;
            position: relative;
            overflow: hidden;
        }
        
        .guest-header::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(246, 185, 59, 0.1) 0%, transparent 70%);
        }
        
        .welcome-message h1 {
            font-size: 36px;
            margin-bottom: 10px;
            font-weight: 700;
        }
        
        .welcome-message p {
            font-size: 16px;
            opacity: 0.9;
        }
        
        .profile-info-box {
            display: flex;
            align-items: center;
            gap: 20px;
            background: rgba(255, 255, 255, 0.1);
            padding: 15px 25px;
            border-radius: 10px;
            backdrop-filter: blur(10px);
        }
        
        .profile-icon {
            width: 70px;
            height: 70px;
            background: var(--accent);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            color: var(--primary);
            border: 3px solid white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .profile-details h3 {
            font-size: 18px;
            margin-bottom: 5px;
        }
        
        .profile-details p {
            font-size: 14px;
            opacity: 0.9;
        }
        
        /* Dashboard Sections */
        .dashboard-sections {
            display: grid;
            grid-template-columns: 320px 1fr;
            gap: 40px;
        }
        
        /* Sidebar */
        .sidebar {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            position: sticky;
            top: 30px;
            height: fit-content;
        }
        
        .sidebar h3 {
            color: var(--primary);
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #eee;
            font-size: 22px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .sidebar-menu {
            list-style: none;
        }
        
        .sidebar-menu li {
            margin-bottom: 8px;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px 20px;
            color: var(--dark);
            text-decoration: none;
            border-radius: 10px;
            transition: all 0.3s;
            font-weight: 500;
        }
        
        .sidebar-menu a:hover {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            transform: translateX(5px);
            box-shadow: 0 5px 15px rgba(12, 36, 97, 0.2);
        }
        
        .sidebar-menu a.active {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            box-shadow: 0 5px 15px rgba(12, 36, 97, 0.2);
        }
        
        .sidebar-menu i {
            width: 20px;
            font-size: 18px;
        }
        
        .logout-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            background: var(--danger);
            color: white;
            padding: 15px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            margin-top: 25px;
            transition: all 0.3s;
            border: none;
            width: 100%;
            cursor: pointer;
        }
        
        .logout-btn:hover {
            background: #c0392b;
            transform: translateY(-2px);
        }
        
        /* Main Content */
        .main-content {
            display: flex;
            flex-direction: column;
            gap: 40px;
        }
        
        .content-card {
            background: white;
            border-radius: 15px;
            padding: 35px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            border: 1px solid #f0f0f0;
            transition: transform 0.3s;
        }
        
        .content-card:hover {
            transform: translateY(-5px);
        }
        
        .content-card h2 {
            color: var(--primary);
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
            font-size: 26px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        /* Messages */
        .alert {
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 15px;
            animation: slideIn 0.5s ease;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .alert-success {
            background: linear-gradient(135deg, #d4edda, #c3e6cb);
            color: #155724;
            border-left: 4px solid var(--success);
        }
        
        .alert-error {
            background: linear-gradient(135deg, #f8d7da, #f5c6cb);
            color: #721c24;
            border-left: 4px solid var(--danger);
        }
        
        /* Form Styles */
        .profile-form {
            margin-top: 20px;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 10px;
            color: var(--dark);
            font-weight: 600;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-control {
            width: 100%;
            padding: 15px 20px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s;
            background: #fafafa;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--accent);
            background: white;
            box-shadow: 0 5px 15px rgba(246, 185, 59, 0.2);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 25px;
        }
        
        .submit-btn {
            background: linear-gradient(135deg, var(--accent), #e5a82b);
            color: var(--primary);
            border: none;
            padding: 18px 40px;
            border-radius: 10px;
            font-size: 18px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            transition: all 0.3s;
            width: 100%;
            margin-top: 30px;
            text-transform: uppercase;
            letter-spacing: 1px;
            box-shadow: 0 8px 20px rgba(246, 185, 59, 0.3);
        }
        
        .submit-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 25px rgba(246, 185, 59, 0.4);
        }
        
        .danger-btn {
            background: linear-gradient(135deg, var(--danger), #c0392b);
            color: white;
        }
        
        /* Password Strength */
        .password-strength {
            height: 5px;
            background: #eee;
            border-radius: 3px;
            margin-top: 10px;
            overflow: hidden;
        }
        
        .strength-bar {
            height: 100%;
            width: 0;
            transition: width 0.3s;
        }
        
        .weak { background: #e74c3c; }
        .medium { background: #f39c12; }
        .strong { background: #27ae60; }
        
        .password-hint {
            font-size: 12px;
            color: var(--gray);
            margin-top: 5px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        /* Responsive */
        @media (max-width: 1024px) {
            .dashboard-sections {
                grid-template-columns: 1fr;
            }
            
            .sidebar {
                position: static;
            }
        }
        
        @media (max-width: 768px) {
            .guest-header {
                flex-direction: column;
                text-align: center;
                gap: 25px;
                padding: 30px 20px;
            }
            
            .profile-info-box {
                width: 100%;
                justify-content: center;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
        }
        
        /* Animation */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .content-card {
            animation: fadeIn 0.6s ease-out;
        }
    </style>
</head>
<body>
    <div class="profile-container">
        <!-- Header -->
        <div class="guest-header">
            <div class="welcome-message">
                <h1>Edit Profile, <?php echo htmlspecialchars($guest['name']); ?>! 👤</h1>
                <p>Update your personal information and password</p>
            </div>
            <div class="profile-info-box">
                <div class="profile-icon">
                    <i class="fas fa-user-edit"></i>
                </div>
                <div class="profile-details">
                    <h3><?php echo htmlspecialchars($guest['name']); ?></h3>
                    <p>Last updated: <?php echo date('F j, Y', strtotime($guest['created_at'])); ?></p>
                </div>
            </div>
        </div>
        
        <!-- Dashboard Sections -->
        <div class="dashboard-sections">
            <!-- Sidebar -->
            <div class="sidebar">
                <h3><i class="fas fa-user-circle"></i> My Account</h3>
                <ul class="sidebar-menu">
                    <li><a href="guest_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="guest_mybookings.php"><i class="fas fa-calendar-check"></i> My Bookings</a></li>
                    <li><a href="guest_customersupport.php"><i class="fas fa-headset"></i> Customer Support</a></li>
                    <li><a href="#" class="active"><i class="fas fa-user-edit"></i> Edit Profile</a></li>
                </ul>
                <a href="logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Logout Account
                </a>
            </div>
            
            <!-- Main Content -->
            <div class="main-content">
                <!-- Edit Profile Form -->
                <div class="content-card">
                    <h2><i class="fas fa-user-edit"></i> Edit Profile Information</h2>
                    
                    <?php if($message): ?>
                    <div class="alert <?php echo $message_type === 'success' ? 'alert-success' : 'alert-error'; ?>">
                        <i class="fas <?php echo $message_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?> fa-2x"></i>
                        <div>
                            <h4 style="margin: 0 0 5px 0;"><?php echo $message; ?></h4>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" class="profile-form">
                        <input type="hidden" name="update_profile" value="1">
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label><i class="fas fa-user"></i> Full Name *</label>
                                <input type="text" name="name" class="form-control" 
                                       value="<?php echo htmlspecialchars($guest['name']); ?>" 
                                       placeholder="Enter your full name" required>
                            </div>
                            
                            <div class="form-group">
                                <label><i class="fas fa-envelope"></i> Email Address *</label>
                                <input type="email" name="email" class="form-control" 
                                       value="<?php echo htmlspecialchars($guest['email']); ?>" 
                                       placeholder="your@email.com" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label><i class="fas fa-phone"></i> Phone Number</label>
                                <input type="tel" name="phone" class="form-control" 
                                       value="<?php echo htmlspecialchars($guest['phone'] ?? ''); ?>" 
                                       placeholder="09123456789">
                            </div>
                            
                            <div class="form-group">
                                <label><i class="fas fa-calendar"></i> Member Since</label>
                                <input type="text" class="form-control" 
                                       value="<?php echo date('F j, Y', strtotime($guest['created_at'])); ?>" 
                                       readonly style="background: #f5f5f5;">
                            </div>
                        </div>
                        
                        <button type="submit" class="submit-btn">
                            <i class="fas fa-save"></i> Update Profile
                        </button>
                    </form>
                </div>
                
                <!-- Change Password Form -->
                <div class="content-card" id="change-password">
                    <h2><i class="fas fa-lock"></i> Change Password</h2>
                    
                    <form method="POST" action="" class="profile-form">
                        <input type="hidden" name="change_password" value="1">
                        
                        <div class="form-group">
                            <label><i class="fas fa-key"></i> Current Password *</label>
                            <input type="password" name="current_password" class="form-control" 
                                   placeholder="Enter current password" required id="currentPassword">
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label><i class="fas fa-lock"></i> New Password *</label>
                                <input type="password" name="new_password" class="form-control" 
                                       placeholder="Enter new password" required id="newPassword"
                                       minlength="6">
                                <div class="password-strength">
                                    <div class="strength-bar" id="passwordStrength"></div>
                                </div>
                                <div class="password-hint">
                                    <i class="fas fa-info-circle"></i>
                                    Must be at least 6 characters
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label><i class="fas fa-lock"></i> Confirm New Password *</label>
                                <input type="password" name="confirm_password" class="form-control" 
                                       placeholder="Confirm new password" required id="confirmPassword">
                                <div class="password-hint" id="passwordMatch">
                                    <i class="fas fa-times-circle"></i>
                                    Passwords must match
                                </div>
                            </div>
                        </div>
                        
                        <button type="submit" class="submit-btn danger-btn" id="changePasswordBtn">
                            <i class="fas fa-key"></i> Change Password
                        </button>
                    </form>
                </div>
                
                <!-- Danger Zone -->
                <div class="content-card" style="border-left: 4px solid var(--danger);">
                    <h2><i class="fas fa-exclamation-triangle"></i> Danger Zone</h2>
                    <div style="padding: 20px; background: #fff5f5; border-radius: 10px;">
                        <h3 style="color: var(--danger); margin-bottom: 15px;">Delete Account</h3>
                        <p style="color: var(--gray); margin-bottom: 20px;">
                            Once you delete your account, there is no going back. All your bookings and data will be permanently removed.
                        </p>
                        <button class="submit-btn danger-btn" onclick="confirmDelete()" style="width: auto;">
                            <i class="fas fa-trash-alt"></i> Delete My Account
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    // Password strength checker
    const newPasswordInput = document.getElementById('newPassword');
    const confirmPasswordInput = document.getElementById('confirmPassword');
    const passwordStrength = document.getElementById('passwordStrength');
    const passwordMatch = document.getElementById('passwordMatch');
    const changePasswordBtn = document.getElementById('changePasswordBtn');
    
    newPasswordInput.addEventListener('input', function() {
        const password = this.value;
        let strength = 0;
        
        // Length check
        if (password.length >= 6) strength += 25;
        if (password.length >= 8) strength += 25;
        
        // Complexity checks
        if (/[A-Z]/.test(password)) strength += 25;
        if (/[0-9]/.test(password)) strength += 25;
        if (/[^A-Za-z0-9]/.test(password)) strength += 25;
        
        // Cap at 100
        strength = Math.min(strength, 100);
        
        // Update strength bar
        passwordStrength.style.width = strength + '%';
        
        // Set color based on strength
        if (strength < 40) {
            passwordStrength.className = 'strength-bar weak';
        } else if (strength < 70) {
            passwordStrength.className = 'strength-bar medium';
        } else {
            passwordStrength.className = 'strength-bar strong';
        }
    });
    
    // Password match checker
    function checkPasswordMatch() {
        const newPass = newPasswordInput.value;
        const confirmPass = confirmPasswordInput.value;
        
        if (!newPass || !confirmPass) {
            passwordMatch.innerHTML = '<i class="fas fa-times-circle"></i> Passwords must match';
            passwordMatch.style.color = '#e74c3c';
            return false;
        }
        
        if (newPass === confirmPass) {
            passwordMatch.innerHTML = '<i class="fas fa-check-circle"></i> Passwords match';
            passwordMatch.style.color = '#27ae60';
            return true;
        } else {
            passwordMatch.innerHTML = '<i class="fas fa-times-circle"></i> Passwords do not match';
            passwordMatch.style.color = '#e74c3c';
            return false;
        }
    }
    
    newPasswordInput.addEventListener('input', checkPasswordMatch);
    confirmPasswordInput.addEventListener('input', checkPasswordMatch);
    
    // Form validation
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function(e) {
            // For password change form
            if (this.querySelector('input[name="change_password"]')) {
                if (!checkPasswordMatch()) {
                    e.preventDefault();
                    alert('Please make sure passwords match!');
                    return;
                }
                
                // Show loading state
                const submitBtn = this.querySelector('.submit-btn');
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                submitBtn.disabled = true;
                
                setTimeout(() => {
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }, 3000);
            } else {
                // For profile update form
                const submitBtn = this.querySelector('.submit-btn');
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
                submitBtn.disabled = true;
                
                setTimeout(() => {
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }, 2000);
            }
        });
    });
    
    // Delete account confirmation
    function confirmDelete() {
        if (confirm('⚠️ WARNING: This will permanently delete your account and all your data!\n\nAre you absolutely sure?')) {
            if (confirm('This is your final warning. All your bookings and information will be gone forever!\n\nType DELETE to confirm:')) {
                const response = prompt('Please type "DELETE" to confirm account deletion:');
                if (response === 'DELETE') {
                    alert('Account deletion requested. Please contact support for final confirmation.');
                    // In real app, redirect to delete account page
                    // window.location.href = 'delete_account.php';
                } else {
                    alert('Account deletion cancelled.');
                }
            }
        }
    }
    
    // Smooth scroll for sidebar links
    document.querySelectorAll('.sidebar-menu a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            if (this.getAttribute('href') !== '#') {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            }
        });
    });
    
    // Auto-focus on current password field when clicking Change Password in sidebar
    document.addEventListener('DOMContentLoaded', function() {
        const hash = window.location.hash;
        if (hash === '#change-password') {
            document.getElementById('currentPassword').focus();
        }
    });
    </script>
</body>
</html>
<?php 
$stmt->close();
if (isset($check_email_stmt)) $check_email_stmt->close();
if (isset($update_stmt)) $update_stmt->close();
if (isset($check_password_stmt)) $check_password_stmt->close();
if (isset($update_password_stmt)) $update_password_stmt->close();
$conn->close();
?>