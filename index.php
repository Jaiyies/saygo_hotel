<?php
session_start(); // Add this at the very top
include 'db.php';

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    // Redirect guest to guest_dashboard
    if ($_SESSION['user_type'] == 'guest') {
        header("Location: guest_dashboard.php");
        exit();
    }
    // Redirect admin to admin_dashboard
    elseif ($_SESSION['user_type'] == 'admin') {
        header("Location: admin_dashboard.php");
        exit();
    }
}

// Fetch rooms from database
$sql = "SELECT * FROM rooms";
$result = $conn->query($sql);

// Store rooms in array for use in the HTML
$rooms = [];
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $rooms[] = $row;
    }
}

// Check for registration success/error
$registration_message = '';
$registration_status = '';
if (isset($_GET['register'])) {
    if ($_GET['register'] === 'success') {
        $registration_message = 'Registration successful! You can now login.';
        $registration_status = 'success';
    } elseif ($_GET['register'] === 'error') {
        $registration_message = isset($_GET['message']) ? urldecode($_GET['message']) : 'Registration failed';
        $registration_status = 'error';
    }
}

// Check for login errors
$login_message = '';
$login_status = '';
if (isset($_GET['login'])) {
    if ($_GET['login'] === 'error') {
        $login_message = isset($_GET['message']) ? urldecode($_GET['message']) : 'Login failed';
        $login_status = 'error';
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NAROCAFRA HOTEL - Premium Accommodations</title>
    <meta name="description" content="Experience premium luxury at Narocafra Hotel with exquisite suites, spa facilities, and fine dining. Book your exceptional stay today.">
    <meta name="keywords" content="premium hotel, Narocafra, luxury suites, Manila hotel, fine dining, booking">
    <meta property="og:title" content="NAROCAFRA HOTEL - Premium Accommodations">
    <meta property="og:description" content="Enjoy exquisite suites, fine dining, and world-class amenities in the heart of Manila.">
    <meta property="og:image" content="https://images.unsplash.com/photo-1566073771259-6a8506099945?auto=format&fit=crop&w=1600&q=80">
    <meta property="og:url" content="https://narocafrahotel.com">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
    :root {
        --primary: #1a1a1a;
        --secondary: #2d2d2d;
        --accent: #c19a6b;
        --gold: #d4af37;
        --light: #f8f8f8;
        --dark: #121212;
        --gray: #666666;
        --light-gray: #e0e0e0;
        --success: #28a745;
        --danger: #dc3545;
        --shadow: 0 4px 20px rgba(0,0,0,0.08);
        --radius: 8px;
        --transition: all 0.3s ease;
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'Montserrat', sans-serif;
        background: var(--light);
        color: var(--dark);
        line-height: 1.6;
        overflow-x: hidden;
    }

    .container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 20px;
    }

    /* Header & Navigation */
    header {
        background: rgba(26, 26, 26, 0.95);
        padding: 20px 0;
        position: fixed;
        width: 100%;
        top: 0;
        z-index: 1000;
        backdrop-filter: blur(10px);
        border-bottom: 1px solid rgba(255,255,255,0.1);
    }

    .nav-container {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .logo {
        color: white;
        font-size: 28px;
        font-weight: 700;
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 12px;
        font-family: 'Playfair Display', serif;
        letter-spacing: 1px;
    }

    .logo i {
        color: var(--gold);
        font-size: 24px;
    }

    .nav-links {
        display: flex;
        gap: 30px;
        align-items: center;
    }

    .nav-links a {
        color: white;
        text-decoration: none;
        font-weight: 500;
        padding: 8px 0;
        position: relative;
        font-size: 14px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .nav-links a::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        width: 0;
        height: 2px;
        background: var(--gold);
        transition: var(--transition);
    }

    .nav-links a:hover::after,
    .nav-links a.active::after {
        width: 100%;
    }

    /* Dropdown Styles */
    .dropdown {
        position: relative;
        display: inline-block;
    }

    .btn-login {
        background: var(--gold);
        color: var(--primary);
        font-weight: 600;
        padding: 10px 25px;
        border: none;
        border-radius: var(--radius);
        cursor: pointer;
        font-size: 14px;
        display: flex;
        align-items: center;
        gap: 8px;
        transition: var(--transition);
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .btn-login:hover {
        background: #e0b340;
        transform: translateY(-2px);
    }

    .dropdown-content {
        display: none;
        position: absolute;
        background: white;
        min-width: 220px;
        box-shadow: var(--shadow);
        z-index: 1;
        border-radius: var(--radius);
        top: 100%;
        right: 0;
        margin-top: 10px;
        overflow: hidden;
        border: 1px solid var(--light-gray);
    }

    .dropdown-content a {
        color: var(--dark) !important;
        padding: 12px 20px;
        text-decoration: none;
        display: block;
        transition: var(--transition);
        font-size: 13px;
        border-bottom: 1px solid var(--light-gray);
    }

    .dropdown-content a:last-child {
        border-bottom: none;
    }

    .dropdown-content a:hover {
        background: var(--light);
        color: var(--gold) !important;
        padding-left: 25px;
    }

    .dropdown:hover .dropdown-content {
        display: block;
    }

    /* Hero Section */
    .hero {
        background: linear-gradient(rgba(26, 26, 26, 0.2), rgba(26, 26, 26, 0.1)),
                    url('https://images.unsplash.com/photo-1566073771259-6a8506099945?auto=format&fit=crop&w=1600&q=80');
        background-size: cover;
        background-position: center;
        height: 100vh;
        min-height: 700px;
        display: flex;
        align-items: center;
        color: white;
        margin-top: 80px;
        position: relative;
    }

    .hero-content {
        max-width: 800px;
        margin: 0 auto;
        padding: 20px;
        text-align: center;
    }

    .hero h1 {
        font-size: 48px;
        margin-bottom: 20px;
        font-weight: 700;
        line-height: 1.2;
        font-family: 'Playfair Display', serif;
        color: white;
    }

    .hero p {
        font-size: 18px;
        margin-bottom: 30px;
        opacity: 0.9;
        color: rgba(255,255,255,0.9);
        max-width: 600px;
        margin-left: auto;
        margin-right: auto;
    }

    .btn-primary {
        display: inline-block;
        background: var(--gold);
        color: var(--primary);
        padding: 15px 40px;
        border-radius: var(--radius);
        text-decoration: none;
        font-weight: 600;
        font-size: 14px;
        transition: var(--transition);
        border: none;
        cursor: pointer;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .btn-primary:hover {
        background: #e0b340;
        transform: translateY(-3px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.1);
    }

    .btn-secondary {
        display: inline-block;
        background: transparent;
        color: var(--gold);
        padding: 15px 40px;
        border-radius: var(--radius);
        text-decoration: none;
        font-weight: 600;
        font-size: 14px;
        transition: var(--transition);
        border: 2px solid var(--gold);
        cursor: pointer;
        margin-left: 15px;
    }

    .btn-secondary:hover {
        background: rgba(212, 175, 55, 0.1);
        transform: translateY(-3px);
    }

    /* Rooms Section */
    .rooms-section {
        padding: 100px 0;
        background: var(--light);
    }

    .section-title {
        text-align: center;
        margin-bottom: 60px;
    }

    .section-title h2 {
        font-size: 36px;
        color: var(--primary);
        margin-bottom: 15px;
        font-family: 'Playfair Display', serif;
        font-weight: 600;
    }

    .section-title p {
        color: var(--gray);
        max-width: 600px;
        margin: 0 auto;
        font-size: 16px;
    }

    .rooms-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
        gap: 30px;
    }

    .room-card {
        background: white;
        border-radius: var(--radius);
        overflow: hidden;
        box-shadow: var(--shadow);
        transition: var(--transition);
    }

    .room-card:hover {
        transform: translateY(-10px);
        box-shadow: 0 15px 30px rgba(0,0,0,0.15);
    }

    .room-image {
        height: 250px;
        overflow: hidden;
        position: relative;
    }

    .room-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: var(--transition);
    }

    .room-card:hover .room-image img {
        transform: scale(1.05);
    }

    .room-image .room-badge {
        position: absolute;
        top: 20px;
        right: 20px;
        background: var(--gold);
        color: var(--primary);
        padding: 5px 15px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .room-info {
        padding: 25px;
    }

    .room-info h3 {
        font-size: 22px;
        color: var(--primary);
        margin-bottom: 10px;
        font-family: 'Playfair Display', serif;
    }

    .room-type {
        color: var(--gold);
        font-weight: 600;
        margin-bottom: 15px;
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 14px;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .room-features {
        list-style: none;
        margin: 20px 0;
    }

    .room-features li {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 10px;
        color: var(--gray);
        font-size: 14px;
    }

    .room-features i {
        color: var(--gold);
        width: 20px;
        font-size: 14px;
    }

    .room-price {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 20px;
        padding-top: 20px;
        border-top: 1px solid var(--light-gray);
    }

    .price {
        font-size: 24px;
        font-weight: 700;
        color: var(--primary);
    }

    .price span {
        font-size: 14px;
        color: var(--gray);
        font-weight: normal;
    }

    .btn-book {
        background: var(--primary);
        color: white;
        border: none;
        padding: 12px 25px;
        border-radius: var(--radius);
        font-weight: 600;
        cursor: pointer;
        transition: var(--transition);
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 13px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .btn-book:hover {
        background: var(--secondary);
        transform: translateY(-2px);
    }

    /* Footer */
    footer {
        background: var(--primary);
        color: white;
        padding: 60px 0 30px;
    }

    .footer-content {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 40px;
        margin-bottom: 40px;
    }

    .footer-column h3 {
        font-size: 18px;
        margin-bottom: 20px;
        color: var(--gold);
        font-family: 'Playfair Display', serif;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .footer-column p {
        color: rgba(255,255,255,0.7);
        margin-bottom: 20px;
        font-size: 14px;
        line-height: 1.6;
    }

    .footer-links {
        list-style: none;
    }

    .footer-links li {
        margin-bottom: 10px;
    }

    .footer-links a {
        color: rgba(255,255,255,0.7);
        text-decoration: none;
        transition: var(--transition);
        font-size: 14px;
    }

    .footer-links a:hover {
        color: var(--gold);
        padding-left: 5px;
    }

    .social-links {
        display: flex;
        gap: 15px;
        margin-top: 20px;
    }

    .social-links a {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        background: rgba(255,255,255,0.1);
        border-radius: 50%;
        color: white;
        transition: var(--transition);
    }

    .social-links a:hover {
        background: var(--gold);
        color: var(--primary);
        transform: translateY(-3px);
    }

    .footer-bottom {
        text-align: center;
        padding-top: 30px;
        border-top: 1px solid rgba(255,255,255,0.1);
        color: rgba(255,255,255,0.5);
        font-size: 14px;
    }

    /* Modal Styles */
    .modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.9);
        z-index: 2000;
        align-items: center;
        justify-content: center;
        padding: 20px;
        backdrop-filter: blur(5px);
    }

    .modal-content {
        background: white;
        border-radius: var(--radius);
        max-width: 500px;
        width: 100%;
        max-height: 90vh;
        overflow-y: auto;
        position: relative;
        animation: modalSlideIn 0.4s ease;
        box-shadow: 0 20px 40px rgba(0,0,0,0.3);
    }

    @keyframes modalSlideIn {
        from {
            opacity: 0;
            transform: translateY(-50px) scale(0.95);
        }
        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }

    .modal-header {
        padding: 25px;
        border-bottom: 1px solid var(--light-gray);
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: var(--primary);
        color: white;
        border-radius: var(--radius) var(--radius) 0 0;
    }

    .modal-header h3 {
        color: white;
        font-family: 'Playfair Display', serif;
        font-size: 20px;
    }

    .close-modal {
        background: none;
        border: none;
        font-size: 24px;
        color: white;
        cursor: pointer;
        width: 30px;
        height: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: var(--transition);
        opacity: 0.7;
    }

    .close-modal:hover {
        opacity: 1;
        transform: rotate(90deg);
    }

    .modal-body {
        padding: 30px;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: var(--primary);
        font-size: 13px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .form-control {
        width: 100%;
        padding: 12px 15px;
        border: 1px solid var(--light-gray);
        border-radius: var(--radius);
        font-family: 'Montserrat', sans-serif;
        font-size: 14px;
        transition: var(--transition);
        background: white;
    }

    .form-control:focus {
        outline: none;
        border-color: var(--gold);
        box-shadow: 0 0 0 2px rgba(193, 154, 107, 0.1);
    }

    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 15px;
    }

    textarea.form-control {
        resize: vertical;
        min-height: 120px;
        line-height: 1.5;
    }

    .modal-footer {
        padding: 20px;
        border-top: 1px solid #eee;
        text-align: center;
    }

    /* Role Selection */
    .role-selection {
        display: flex;
        gap: 10px;
        margin-bottom: 25px;
        background: var(--light);
        padding: 5px;
        border-radius: var(--radius);
    }

    .role-btn {
        flex: 1;
        padding: 12px;
        border: none;
        background: transparent;
        border-radius: calc(var(--radius) - 2px);
        font-weight: 600;
        cursor: pointer;
        transition: var(--transition);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        color: var(--gray);
        font-size: 13px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .role-btn.active {
        background: white;
        color: var(--primary);
        box-shadow: var(--shadow);
    }

    /* Login Type Indicator */
    .login-type {
        text-align: center;
        margin-bottom: 25px;
        padding: 15px;
        background: var(--light);
        border-radius: var(--radius);
        font-weight: 600;
        color: var(--primary);
        font-size: 14px;
        border-left: 4px solid var(--gold);
    }

    .form-switch {
        text-align: center;
        margin-top: 25px;
        padding-top: 25px;
        border-top: 1px solid var(--light-gray);
        color: var(--gray);
        font-size: 14px;
    }

    .form-switch a {
        color: var(--gold);
        text-decoration: none;
        font-weight: 600;
        transition: var(--transition);
        margin-left: 5px;
    }

    .form-switch a:hover {
        text-decoration: underline;
    }

    /* Booking Summary */
    .booking-summary {
        background: var(--light);
        padding: 20px;
        border-radius: var(--radius);
        margin: 25px 0;
        border: 1px solid var(--light-gray);
    }

    .summary-item {
        display: flex;
        justify-content: space-between;
        margin-bottom: 12px;
        padding-bottom: 12px;
        border-bottom: 1px solid rgba(0,0,0,0.05);
        font-size: 14px;
    }

    .summary-item:last-child {
        border-bottom: none;
        margin-bottom: 0;
        padding-bottom: 0;
    }

    .summary-total {
        font-weight: 700;
        font-size: 18px;
        color: var(--primary);
        border-top: 2px solid var(--light-gray);
        padding-top: 15px;
        margin-top: 15px;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .nav-links {
            display: none;
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: var(--primary);
            flex-direction: column;
            padding: 20px;
            gap: 15px;
            box-shadow: var(--shadow);
        }
        
        .nav-links.active {
            display: flex;
        }
        
        .hero {
            margin-top: 70px;
            min-height: 600px;
        }
        
        .hero h1 {
            font-size: 32px;
        }
        
        .rooms-grid {
            grid-template-columns: 1fr;
        }
        
        .form-row {
            grid-template-columns: 1fr;
        }
        
        .mobile-menu-btn {
            display: block;
            background: none;
            border: none;
            color: white;
            font-size: 24px;
            cursor: pointer;
            padding: 5px;
        }
        
        .dropdown-content {
            position: static;
            width: 100%;
            margin-top: 10px;
        }
        
        .role-selection {
            flex-direction: column;
        }
        
        .btn-secondary {
            margin-left: 0;
            margin-top: 15px;
            width: 100%;
        }
    }

    @media (min-width: 769px) {
        .mobile-menu-btn {
            display: none;
        }
    }

    /* Notifications */
    .notification {
        position: fixed;
        top: 100px;
        right: 20px;
        padding: 15px 25px;
        border-radius: var(--radius);
        color: white;
        font-weight: 500;
        z-index: 3000;
        animation: slideInRight 0.3s ease;
        max-width: 350px;
        box-shadow: var(--shadow);
        font-size: 14px;
    }

    @keyframes slideInRight {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }

    .notification.success {
        background: var(--success);
        border-left: 4px solid #1e7e34;
    }

    .notification.error {
        background: var(--danger);
        border-left: 4px solid #bd2130;
    }

    /* Loading */
    .loading {
        display: inline-block;
        width: 20px;
        height: 20px;
        border: 3px solid rgba(0,0,0,0.1);
        border-top: 3px solid var(--gold);
        border-radius: 50%;
        animation: spin 1s linear infinite;
    }

    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }

    /* Password strength */
    .password-strength {
        margin-top: 5px;
        font-size: 12px;
        font-weight: 500;
    }

    .strength-weak { color: var(--danger); }
    .strength-medium { color: #ffc107; }
    .strength-strong { color: var(--success); }

    .password-input-container {
        position: relative;
    }

    .toggle-password {
        position: absolute;
        right: 15px;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        color: var(--gray);
        cursor: pointer;
        padding: 5px;
    }
    
    /* Error messages */
    .error-message {
        color: var(--danger);
        font-size: 12px;
        margin-top: 5px;
        display: none;
        font-weight: 500;
    }
    
    .error-message.show {
        display: block;
    }
    
    .form-control.error {
        border-color: var(--danger);
        background: rgba(220, 53, 69, 0.02);
    }
    
    /* Room Badges */
    .room-badge.popular {
        background: var(--success);
        color: white;
    }
    
    .room-badge.luxury {
        background: var(--gold);
        color: var(--primary);
    }
    
    .room-badge.suite {
        background: var(--primary);
        color: white;
    }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="container nav-container">
            <a href="#" class="logo">
                <i class="fas fa-hotel"></i>
                NAROCAFRA HOTEL
            </a>
            
            <button class="mobile-menu-btn">
                <i class="fas fa-bars"></i>
            </button>
            
            <div class="nav-links">
                <a href="#home">Home</a>
                <a href="#rooms">Rooms</a>
                <a href="about.php">About</a>
                <a href="#contact">Contact</a>
                
                <?php if (isset($_SESSION['user_type'])): ?>
                    <!-- If logged in, show profile dropdown -->
                    <div class="dropdown">
                        <button class="btn-login">
                            <i class="fas fa-user-circle"></i> 
                            <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?>
                        </button>
                        <div class="dropdown-content">
                            <?php if ($_SESSION['user_type'] == 'guest'): ?>
                                <a href="guest_dashboard.php">My Dashboard</a>
                                <a href="my_bookings.php">My Bookings</a>
                                <a href="profile.php">My Profile</a>
                            <?php else: ?>
                                <a href="admin_dashboard.php">Admin Dashboard</a>
                                <a href="manage_rooms.php">Manage Rooms</a>
                                <a href="manage_reservations.php">Reservations</a>
                            <?php endif; ?>
                            <a href="logout.php">Logout</a>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- If not logged in, show login button -->
                    <button class="btn-login" onclick="openModal('loginModal')">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <?php if ($registration_message): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            showNotification('<?php echo $registration_message; ?>', '<?php echo $registration_status; ?>');
        });
    </script>
    <?php endif; ?>

    <?php if ($login_message): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            showNotification('<?php echo $login_message; ?>', '<?php echo $login_status; ?>');
        });
    </script>
    <?php endif; ?>

    <!-- Hero Section -->
    <section class="hero" id="home">
        <div class="container hero-content">
            <h1>Experience Narocafra Hotel.</h1>
            <p>Enjoy exceptional service and a stay crafted just for you. Your perfect stay awaits.</p>
            <a href="#rooms" class="btn-primary">Explore Rooms</a>
        </div>
    </section>

    <!-- Rooms Section -->
    <section class="rooms-section" id="rooms">
        <div class="container">
            <div class="section-title">
                <h2>Our Exclusive Rooms</h2>
                <p>Choose from our carefully curated selection of luxurious accommodations</p>
            </div>
            
            <div class="rooms-grid">
                <?php if (count($rooms) > 0): ?>
                    <?php foreach ($rooms as $room): ?>
                        <div class="room-card">
                            <div class="room-image">
                                <?php
                                // Check if image exists in images folder
                                $image_path = 'images/' . $room['image'];
                                $image_url = '';
    
                                if (!empty($room['image']) && file_exists($image_path)) {
                                    $image_url = $image_path;
                                } else {
                                    // Fallback to default image
                                       $image_url = 'https://images.unsplash.com/photo-1611892440504-42a792e24d32?auto=format&fit=crop&w=400&q=80';
                                    }
                                    ?>
                                    <img src="<?php echo htmlspecialchars($image_url); ?>" 
                                        alt="<?php echo htmlspecialchars($room['room_name']); ?>" 
                                     loading="lazy"
                                     onerror="this.src='https://images.unsplash.com/photo-1611892440504-42a792e24d32?auto=format&fit=crop&w=400&q=80'">
                                <span class="room-badge <?php echo strtolower($room['room_type']); ?>">
                                <?php echo htmlspecialchars($room['room_type']); ?>
                                </span>
                            </div>
                            <div class="room-info">
                                <h3><?php echo htmlspecialchars($room['room_name']); ?></h3>
                                <div class="room-type">
                                    <i class="fas fa-star"></i>
                                    <?php echo htmlspecialchars($room['room_type']); ?>
                                </div>
                                
                                <ul class="room-features">
                                    <li><i class="fas fa-users"></i> Capacity: <?php echo htmlspecialchars($room['capacity']); ?> persons</li>
                                    <li><i class="fas fa-wifi"></i> Free Wi-Fi</li>
                                    <li><i class="fas fa-tv"></i> Smart TV</li>
                                    <li><i class="fas fa-snowflake"></i> Air Conditioning</li>
                                </ul>
                                
                                <?php if (!empty($room['amenities'])): ?>
                                    <p style="color: var(--gray); font-size: 14px; margin: 10px 0;">
                                        <i class="fas fa-check-circle" style="color: var(--gold);"></i>
                                        <?php echo htmlspecialchars($room['amenities']); ?>
                                    </p>
                                <?php endif; ?>
                                
                                <div class="room-price">
                                    <div class="price">
                                        ₱<?php echo number_format($room['price'], 2); ?>
                                        <span>/ night</span>
                                    </div>
                                    <!-- MODIFIED: Changed onclick to use new function -->
                                    <button class="btn-primary book-now-btn" 
                                            data-room-id="<?php echo $room['id']; ?>"
                                            data-room-name="<?php echo htmlspecialchars($room['room_name']); ?>"
                                            data-room-price="<?php echo $room['price']; ?>">
                                        Book Now
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="grid-column: 1/-1; text-align: center; padding: 40px;">
                        <h3 style="color: var(--primary); margin-bottom: 15px; font-family: 'Playfair Display', serif;">No Rooms Available</h3>
                        <p style="color: var(--gray);">Please check back later for room availability.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section id="contact" style="background: white; padding: 80px 0;">
        <div class="container">
            <div class="section-title">
                <h2>Contact Us</h2>
                <p>Get in touch with us for any inquiries or special requests</p>
            </div>
            
            <div style="max-width: 600px; margin: 0 auto;">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 30px; margin-bottom: 40px;">
                    <div style="text-align: center;">
                        <div style="background: var(--gold); width: 60px; height: 60px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                            <i class="fas fa-phone-alt" style="color: white; font-size: 20px;"></i>
                        </div>
                        <h3 style="color: var(--primary); margin-bottom: 10px;">Phone</h3>
                        <p>+63 123 456 7890</p>
                    </div>
                    
                    <div style="text-align: center;">
                        <div style="background: var(--gold); width: 60px; height: 60px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                            <i class="fas fa-envelope" style="color: white; font-size: 20px;"></i>
                        </div>
                        <h3 style="color: var(--primary); margin-bottom: 10px;">Email</h3>
                        <p>info@narocafrahotel.com</p>
                    </div>
                </div>
                
                <button class="btn-primary" style="width: 100%;" onclick="openModal('contactModal')">
                    <i class="fas fa-paper-plane"></i> Send Message
                </button>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-column">
                    <h3>NAROCAFRA HOTEL</h3>
                    <p>Experience luxury redefined. Book your stay with us for an unforgettable experience.</p>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
                
                <div class="footer-column">
                    <h3>Quick Links</h3>
                    <ul class="footer-links">
                        <li><a href="#home">Home</a></li>
                        <li><a href="#rooms">Rooms</a></li>
                        <li><a href="#about">About Us</a></li>
                        <li><a href="#contact">Contact</a></li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h3>Contact Info</h3>
                    <ul class="footer-links">
                        <li><i class="fas fa-map-marker-alt"></i> Col E, De Leon Parañque City, Metro Manila</li>
                        <li><i class="fas fa-phone"></i> +63 123 456 7890</li>
                        <li><i class="fas fa-envelope"></i> info@narocafrahotel.com</li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> NAROCAFRA HOTEL. All rights reserved.<?php echo count($rooms); ?></p>
            </div>
        </div>
    </footer>

    <!-- Main Login Modal -->
    <div id="loginModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Login to Your Account</h3>
                <button class="close-modal" onclick="closeModal('loginModal')">&times;</button>
            </div>
            
            <div class="modal-body">
                <!-- Role Selection -->
                <div class="role-selection">
                    <button type="button" class="role-btn active" onclick="selectRole('guest')">
                        <i class="fas fa-user"></i> Guest Login
                    </button>
                    <button type="button" class="role-btn" onclick="selectRole('admin')">
                        <i class="fas fa-user-shield"></i> Admin Login
                    </button>
                </div>
                
                <!-- Guest Login Form -->
                <form id="guestLoginForm" class="login-form" style="display: block;">
                    <input type="hidden" name="login_type" value="guest">
                    
                    <div class="login-type">
                        <i class="fas fa-user"></i> Guest Portal
                    </div>
                    
                    <div class="form-group">
                        <label>Email Address <span style="color: var(--danger)">*</span></label>
                        <input type="email" name="email" class="form-control" required placeholder="Enter your email">
                        <div class="error-message" id="guestEmailError"></div>
                    </div>
                    
                    <div class="form-group">
                        <label>Password <span style="color: var(--danger)">*</span></label>
                        <div class="password-input-container">
                            <input type="password" name="password" id="guestPassword" class="form-control" required placeholder="Enter your password">
                            <button type="button" class="toggle-password" onclick="togglePasswordVisibility('guestPassword', this)">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="error-message" id="guestPasswordError"></div>
                    </div>
                    
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <label style="display: flex; align-items: center; gap: 5px;">
                            <input type="checkbox" name="remember">
                            Remember me
                        </label>
                        <a href="#" style="color: var(--gold); text-decoration: none;">Forgot Password?</a>
                    </div>
                    
                    <button type="submit" class="btn-primary" style="width: 100%;">
                        <i class="fas fa-sign-in-alt"></i> Login as Guest
                    </button>
                    
                    <div class="form-switch">
                        <p>Don't have an account? <a href="#" onclick="closeModal('loginModal'); openModal('guestRegisterModal');">Create one here</a></p>
                    </div>
                </form>
                
                <!-- Admin Login Form -->
                <form id="adminLoginForm" class="login-form" style="display: none;">
                    <input type="hidden" name="login_type" value="admin">
                    
                    <div class="login-type">
                        <i class="fas fa-user-shield"></i> Admin Portal
                    </div>
                    
                    <div class="form-group">
                        <label>Username <span style="color: var(--danger)">*</span></label>
                        <input type="text" name="username" class="form-control" required placeholder="Enter admin username">
                        <div class="error-message" id="adminUsernameError"></div>
                    </div>
                    
                    <div class="form-group">
                        <label>Password <span style="color: var(--danger)">*</span></label>
                        <div class="password-input-container">
                            <input type="password" name="password" id="adminLoginPassword" class="form-control" required placeholder="Enter admin password">
                            <button type="button" class="toggle-password" onclick="togglePasswordVisibility('adminLoginPassword', this)">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="error-message" id="adminLoginPasswordError"></div>
                    </div>
                    
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <label style="display: flex; align-items: center; gap: 5px;">
                            <input type="checkbox" name="remember">
                            Remember me
                        </label>
                        <a href="#" style="color: var(--gold); text-decoration: none;">Forgot Password?</a>
                    </div>
                    
                    <button type="submit" class="btn-primary" style="width: 100%;">
                        <i class="fas fa-user-shield"></i> Login as Admin
                    </button>
                    
                    <!-- ADDED: Admin registration link -->
                    <div class="form-switch">
                        <p>Need admin access? <a href="#" onclick="closeModal('loginModal'); openModal('adminRegisterModal');">Create admin account</a></p>
                    </div>
                    
                    <div style="background: #f8f9fa; padding: 15px; border-radius: var(--radius); margin-top: 20px;">
                        <p style="font-size: 12px; color: var(--gray); text-align: center; margin: 0;">
                            <i class="fas fa-info-circle"></i> Admin access is restricted to authorized personnel only.
                        </p>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Guest Registration Modal -->
    <div id="guestRegisterModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Create Guest Account</h3>
                <button class="close-modal" onclick="closeModal('guestRegisterModal')">&times;</button>
            </div>
            
            <div class="login-type">
                <i class="fas fa-user-plus"></i> Guest Registration
            </div>
            
            <form id="guestRegisterForm" class="modal-body">
                <input type="hidden" name="register_type" value="guest">
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Full Name <span style="color: var(--danger)">*</span></label>
                        <input type="text" name="name" class="form-control" required placeholder="Enter your full name">
                        <div class="error-message" id="nameError"></div>
                    </div>
                    
                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="tel" name="phone" class="form-control" placeholder="Enter your phone number">
                        <div class="error-message" id="phoneError"></div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Email Address <span style="color: var(--danger)">*</span></label>
                    <input type="email" name="email" class="form-control" required placeholder="Enter your email">
                    <div class="error-message" id="emailError"></div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Password <span style="color: var(--danger)">*</span></label>
                        <div class="password-input-container">
                            <input type="password" name="password" id="registerPassword" class="form-control" required 
                                   placeholder="Create password" minlength="6">
                            <button type="button" class="toggle-password" onclick="togglePasswordVisibility('registerPassword', this)">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="error-message" id="passwordError"></div>
                        <div id="passwordStrength" class="password-strength"></div>
                    </div>
                    
                    <div class="form-group">
                        <label>Confirm Password <span style="color: var(--danger)">*</span></label>
                        <div class="password-input-container">
                            <input type="password" name="confirm_password" id="confirmPassword" class="form-control" required 
                                   placeholder="Confirm password">
                            <button type="button" class="toggle-password" onclick="togglePasswordVisibility('confirmPassword', this)">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="error-message" id="confirmPasswordError"></div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label style="display: flex; align-items: center; gap: 10px;">
                        <input type="checkbox" name="terms" required>
                        <span>I agree to the <a href="#" style="color: var(--gold);">Terms & Conditions</a> and <a href="#" style="color: var(--gold);">Privacy Policy</a></span>
                    </label>
                    <div class="error-message" id="termsError"></div>
                </div>
                
                <button type="submit" class="btn-primary" style="width: 100%;">
                    <i class="fas fa-user-plus"></i> Create Account
                </button>
                
                <div class="form-switch">
                    <p>Already have an account? <a href="#" onclick="closeModal('guestRegisterModal'); openModal('loginModal');">Login here</a></p>
                </div>
            </form>
        </div>
    </div>

    <!-- ADDED: Admin Registration Modal -->
    <div id="adminRegisterModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Create Admin Account</h3>
                <button class="close-modal" onclick="closeModal('adminRegisterModal')">&times;</button>
            </div>
            
            <div class="login-type">
                <i class="fas fa-user-shield"></i> Admin Registration
            </div>
            
            <form id="adminRegisterForm" class="modal-body">
                <input type="hidden" name="register_type" value="admin">
                
                <div class="form-group">
                    <label>Admin Username <span style="color: var(--danger)">*</span></label>
                    <input type="text" name="username" class="form-control" required placeholder="Enter admin username" minlength="3">
                    <div class="error-message" id="adminRegUsernameError"></div>
                    <p style="font-size: 12px; color: var(--gray); margin-top: 5px;">
                        <i class="fas fa-info-circle"></i> Username must be at least 3 characters
                    </p>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Password <span style="color: var(--danger)">*</span></label>
                        <div class="password-input-container">
                            <input type="password" name="password" id="adminRegisterPassword" class="form-control" required 
                                   placeholder="Create password" minlength="8">
                            <button type="button" class="toggle-password" onclick="togglePasswordVisibility('adminRegisterPassword', this)">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="error-message" id="adminRegPasswordError"></div>
                        <div id="adminPasswordStrength" class="password-strength"></div>
                    </div>
                    
                    <div class="form-group">
                        <label>Confirm Password <span style="color: var(--danger)">*</span></label>
                        <div class="password-input-container">
                            <input type="password" name="confirm_password" id="adminConfirmPassword" class="form-control" required 
                                   placeholder="Confirm password">
                            <button type="button" class="toggle-password" onclick="togglePasswordVisibility('adminConfirmPassword', this)">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="error-message" id="adminRegConfirmPasswordError"></div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Security Key <span style="color: var(--danger)">*</span></label>
                    <input type="password" name="security_key" class="form-control" required placeholder="Enter security key">
                    <div class="error-message" id="securityKeyError"></div>
                    <p style="font-size: 12px; color: var(--gray); margin-top: 5px;">
                        <i class="fas fa-info-circle"></i> Contact system administrator for security key
                    </p>
                </div>
                
                <div class="form-group">
                    <label style="display: flex; align-items: center; gap: 10px;">
                        <input type="checkbox" name="admin_terms" required>
                        <span>I understand that admin access grants full system control and I accept responsibility</span>
                    </label>
                    <div class="error-message" id="adminTermsError"></div>
                </div>
                
                <button type="submit" class="btn-primary" style="width: 100%;">
                    <i class="fas fa-user-shield"></i> Create Admin Account
                </button>
                
                <div class="form-switch">
                    <p>Already have an account? <a href="#" onclick="closeModal('adminRegisterModal'); openModal('loginModal'); selectRole('admin');">Login here</a></p>
                </div>
                
                <div style="background: #f8f9fa; padding: 15px; border-radius: var(--radius); margin-top: 20px;">
                    <p style="font-size: 12px; color: var(--danger); text-align: center; margin: 0;">
                        <i class="fas fa-exclamation-triangle"></i> WARNING: Admin accounts have full access to the system. Create only authorized accounts.
                    </p>
                </div>
            </form>
        </div>
    </div>

    <!-- Booking Modal -->
    <div id="bookingModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Book Your Stay</h3>
                <button class="close-modal" onclick="closeModal('bookingModal')">&times;</button>
            </div>
            
            <form id="bookingForm" class="modal-body" method="POST" action="process_booking.php">
                <input type="hidden" id="bookingRoomId" name="room_id">
                <input type="hidden" id="bookingRoomName" name="room_name">
                <input type="hidden" id="bookingRoomPrice" name="room_price">
                
                <div class="form-group">
                    <label>Room Selected</label>
                    <input type="text" id="displayRoomName" class="form-control" readonly>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Check-in Date <span style="color: var(--danger)">*</span></label>
                        <input type="date" id="checkinDate" name="checkin" class="form-control" required min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>Check-out Date <span style="color: var(--danger)">*</span></label>
                        <input type="date" id="checkoutDate" name="checkout" class="form-control" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Number of Guests <span style="color: var(--danger)">*</span></label>
                        <select id="guestsCount" name="guests" class="form-control" required>
                            <option value="1">1 Guest</option>
                            <option value="2" selected>2 Guests</option>
                            <option value="3">3 Guests</option>
                            <option value="4">4 Guests</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Payment Method <span style="color: var(--danger)">*</span></label>
                        <select name="payment_method" class="form-control" required>
                            <option value="credit_card">Credit Card</option>
                            <option value="debit_card">Debit Card</option>
                            <option value="paypal">PayPal</option>
                            <option value="gcash">GCash</option>
                            <option value="cash">Cash on Arrival</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Full Name <span style="color: var(--danger)">*</span></label>
                        <input type="text" name="fullname" class="form-control" required placeholder="Enter your full name">
                    </div>
                    
                    <div class="form-group">
                        <label>Email <span style="color: var(--danger)">*</span></label>
                        <input type="email" name="email" class="form-control" required placeholder="Enter your email">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Phone Number <span style="color: var(--danger)">*</span></label>
                        <input type="tel" name="phone" class="form-control" required placeholder="Enter your phone number">
                    </div>
                    
                    <div class="form-group">
                        <label>Number of Nights</label>
                        <input type="number" id="nightsCount" name="nights" class="form-control" value="1" min="1" readonly>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Special Requests</label>
                    <textarea name="special_requests" class="form-control" placeholder="Any special requirements..."></textarea>
                </div>
                
                <div class="booking-summary">
                    <h4 style="color: var(--primary); margin-bottom: 15px;">Booking Summary</h4>
                    <div class="summary-item">
                        <span>Room Price per night:</span>
                        <span id="summaryPrice">₱0.00</span>
                    </div>
                    <div class="summary-item">
                        <span>Number of Nights:</span>
                        <span id="summaryNights">0</span>
                    </div>
                    <div class="summary-item summary-total">
                        <span>Total Amount:</span>
                        <span id="summaryTotal">₱0.00</span>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-check"></i> Confirm Booking
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Contact Modal -->
    <div id="contactModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Send Us a Message</h3>
                <button class="close-modal" onclick="closeModal('contactModal')">&times;</button>
            </div>
            
            <form id="contactForm" class="modal-body" method="POST" action="process_contact.php">
                <div class="form-row">
                    <div class="form-group">
                        <label>Your Name <span style="color: var(--danger)">*</span></label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Your Email <span style="color: var(--danger)">*</span></label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Subject</label>
                    <input type="text" name="subject" class="form-control">
                </div>
                
                <div class="form-group">
                    <label>Message <span style="color: var(--danger)">*</span></label>
                    <textarea name="message" class="form-control" rows="5" required></textarea>
                </div>
                
                <div class="modal-footer">
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-paper-plane"></i> Send Message
                    </button>
                </div>
            </form>
        </div>
    </div>

<script>
// Global variable to track form submissions
let isSubmitting = false;
let currentRole = 'guest';

// Debug function
function showDebug(message) {
    const debugEl = document.getElementById('debugInfo');
    if (debugEl) {
        debugEl.innerHTML = message;
        debugEl.style.display = 'block';
        setTimeout(() => {
            debugEl.style.display = 'none';
        }, 5000);
    }
    console.log('DEBUG:', message);
}

// Modal Functions
function openModal(modalId) {
    document.getElementById(modalId).style.display = 'flex';
    document.body.style.overflow = 'hidden';
    
    if (modalId === 'bookingModal') {
        updateBookingSummary();
    }
    
    // Reset any form errors
    document.querySelectorAll('.error-message').forEach(el => {
        el.textContent = '';
        el.classList.remove('show');
    });
    document.querySelectorAll('.form-control').forEach(el => {
        el.classList.remove('error');
    });
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
    document.body.style.overflow = 'auto';
    isSubmitting = false; // Reset submission state
}

// Select role in login modal
function selectRole(role) {
    currentRole = role;
    
    // Update role buttons
    document.querySelectorAll('.role-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    event.target.classList.add('active');
    
    // Show/hide forms
    document.querySelectorAll('.login-form').forEach(form => {
        form.style.display = 'none';
    });
    
    if (role === 'guest') {
        document.getElementById('guestLoginForm').style.display = 'block';
    } else {
        document.getElementById('adminLoginForm').style.display = 'block';
    }
}

// Add this function to check login status before booking
function checkLoginBeforeBooking(roomId, roomName, roomPrice) {
    <?php if (isset($_SESSION['user_id']) && $_SESSION['user_type'] == 'guest'): ?>
        // User is logged in as guest, proceed with booking
        openBookingModal(roomId, roomName, roomPrice);
    <?php else: ?>
        // User is not logged in, show login modal
        showNotification('Please login first to book this room', 'error');
        openModal('loginModal');
        
        // Store booking details for after login
        sessionStorage.setItem('pendingRoomId', roomId);
        sessionStorage.setItem('pendingRoomName', roomName);
        sessionStorage.setItem('pendingRoomPrice', roomPrice);
    <?php endif; ?>
}

// Open booking modal with room data - MODIFIED VERSION
function openBookingModal(roomId, roomName, roomPrice) {
    <?php if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'guest'): ?>
        showNotification('Please login as a guest to book rooms', 'error');
        openModal('loginModal');
        
        // Store booking details for after login
        sessionStorage.setItem('pendingRoomId', roomId);
        sessionStorage.setItem('pendingRoomName', roomName);
        sessionStorage.setItem('pendingRoomPrice', roomPrice);
        return;
    <?php endif; ?>
    
    document.getElementById('bookingRoomId').value = roomId;
    document.getElementById('bookingRoomName').value = roomName;
    document.getElementById('bookingRoomPrice').value = roomPrice;
    document.getElementById('displayRoomName').value = roomName;
    
    // Set default dates
    const tomorrow = new Date();
    tomorrow.setDate(tomorrow.getDate() + 1);
    document.getElementById('checkinDate').valueAsDate = tomorrow;
    
    const dayAfterTomorrow = new Date();
    dayAfterTomorrow.setDate(dayAfterTomorrow.getDate() + 2);
    document.getElementById('checkoutDate').valueAsDate = dayAfterTomorrow;
    
    // Update summary
    document.getElementById('summaryPrice').textContent = '₱' + roomPrice.toFixed(2);
    
    openModal('bookingModal');
}

// Calculate booking summary
function updateBookingSummary() {
    const checkin = new Date(document.getElementById('checkinDate').value);
    const checkout = new Date(document.getElementById('checkoutDate').value);
    const price = parseFloat(document.getElementById('bookingRoomPrice').value) || 0;
    
    if (checkin && checkout && checkout > checkin) {
        const nights = Math.ceil((checkout - checkin) / (1000 * 60 * 60 * 24));
        document.getElementById('nightsCount').value = nights;
        document.getElementById('summaryNights').textContent = nights;
        document.getElementById('summaryTotal').textContent = '₱' + (price * nights).toFixed(2);
    }
}

// Check password strength
function checkPasswordStrength(password) {
    const strengthText = document.getElementById('passwordStrength');
    if (!password) {
        strengthText.textContent = '';
        return;
    }
    
    let strength = 0;
    if (password.length >= 6) strength++;
    if (password.length >= 8) strength++;
    if (/[A-Z]/.test(password)) strength++;
    if (/[0-9]/.test(password)) strength++;
    if (/[^A-Za-z0-9]/.test(password)) strength++;
    
    if (strength <= 2) {
        strengthText.textContent = 'Weak';
        strengthText.className = 'password-strength strength-weak';
    } else if (strength <= 4) {
        strengthText.textContent = 'Medium';
        strengthText.className = 'password-strength strength-medium';
    } else {
        strengthText.textContent = 'Strong';
        strengthText.className = 'password-strength strength-strong';
    }
}

// Check admin password strength
function checkAdminPasswordStrength(password) {
    const strengthText = document.getElementById('adminPasswordStrength');
    if (!password) {
        strengthText.textContent = '';
        return;
    }
    
    let strength = 0;
    if (password.length >= 8) strength++;
    if (password.length >= 10) strength++;
    if (/[A-Z]/.test(password)) strength++;
    if (/[0-9]/.test(password)) strength++;
    if (/[^A-Za-z0-9]/.test(password)) strength++;
    
    if (strength <= 2) {
        strengthText.textContent = 'Weak';
        strengthText.className = 'password-strength strength-weak';
    } else if (strength <= 4) {
        strengthText.textContent = 'Medium';
        strengthText.className = 'password-strength strength-medium';
    } else {
        strengthText.textContent = 'Strong';
        strengthText.className = 'password-strength strength-strong';
    }
}

// Toggle password visibility
function togglePasswordVisibility(passwordId, button) {
    const passwordInput = document.getElementById(passwordId);
    const icon = button.querySelector('i');
    
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        passwordInput.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

// Show error on form field
function showError(fieldId, message) {
    const errorEl = document.getElementById(fieldId);
    if (errorEl) {
        errorEl.textContent = message;
        errorEl.classList.add('show');
    }
    const inputEl = document.querySelector(`[name="${fieldId.replace('Error', '')}"]`);
    if (inputEl) {
        inputEl.classList.add('error');
    }
}

// Clear all errors
function clearErrors() {
    document.querySelectorAll('.error-message').forEach(el => {
        el.textContent = '';
        el.classList.remove('show');
    });
    document.querySelectorAll('.form-control').forEach(el => {
        el.classList.remove('error');
    });
}

// Validate registration form
function validateRegistration(formData) {
    clearErrors();
    let isValid = true;
    
    // Name validation
    if (!formData.get('name') || formData.get('name').trim().length < 2) {
        showError('nameError', 'Name must be at least 2 characters');
        isValid = false;
    }
    
    // Email validation
    const email = formData.get('email');
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!email || !emailRegex.test(email)) {
        showError('emailError', 'Please enter a valid email');
        isValid = false;
    }
    
    // Password validation
    const password = formData.get('password');
    if (!password || password.length < 6) {
        showError('passwordError', 'Password must be at least 6 characters');
        isValid = false;
    }
    
    // Confirm password validation
    const confirmPassword = formData.get('confirm_password');
    if (!confirmPassword) {
        showError('confirmPasswordError', 'Please confirm your password');
        isValid = false;
    } else if (password !== confirmPassword) {
        showError('confirmPasswordError', 'Passwords do not match');
        isValid = false;
    }
    
    // Terms validation
    if (!formData.get('terms')) {
        showError('termsError', 'You must agree to the terms and conditions');
        isValid = false;
    }
    
    return isValid;
}

// Validate admin registration form
function validateAdminRegistration(formData) {
    clearErrors();
    let isValid = true;
    
    // Username validation
    const username = formData.get('username');
    if (!username || username.trim().length < 3) {
        showError('adminRegUsernameError', 'Username must be at least 3 characters');
        isValid = false;
    }
    
    // Password validation
    const password = formData.get('password');
    if (!password || password.length < 8) {
        showError('adminRegPasswordError', 'Admin password must be at least 8 characters');
        isValid = false;
    }
    
    // Confirm password validation
    const confirmPassword = formData.get('confirm_password');
    if (!confirmPassword) {
        showError('adminRegConfirmPasswordError', 'Please confirm your password');
        isValid = false;
    } else if (password !== confirmPassword) {
        showError('adminRegConfirmPasswordError', 'Passwords do not match');
        isValid = false;
    }
    
    // Security key validation
    const securityKey = formData.get('security_key');
    if (!securityKey) {
        showError('securityKeyError', 'Security key is required');
        isValid = false;
    } else if (securityKey !== 'NAROCAFRA_ADMIN_2024') { // Change this to your desired security key
        showError('securityKeyError', 'Invalid security key');
        isValid = false;
    }
    
    // Terms validation
    if (!formData.get('admin_terms')) {
        showError('adminTermsError', 'You must accept the admin responsibility');
        isValid = false;
    }
    
    return isValid;
}

// Validate login form
function validateLogin(formData, type) {
    clearErrors();
    let isValid = true;
    
    if (type === 'guest') {
        const email = formData.get('email');
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!email || !emailRegex.test(email)) {
            showError('guestEmailError', 'Please enter a valid email');
            isValid = false;
        }
        
        if (!formData.get('password')) {
            showError('guestPasswordError', 'Password is required');
            isValid = false;
        }
    } else if (type === 'admin') {
        if (!formData.get('username')) {
            showError('adminUsernameError', 'Username is required');
            isValid = false;
        }
        
        if (!formData.get('password')) {
            showError('adminLoginPasswordError', 'Password is required');
            isValid = false;
        }
    }
    
    return isValid;
}

// Event Listeners
document.addEventListener('DOMContentLoaded', function() {
    // Set min date for checkout based on checkin
    document.getElementById('checkinDate').addEventListener('change', function() {
        const checkin = new Date(this.value);
        const nextDay = new Date(checkin);
        nextDay.setDate(checkin.getDate() + 1);
        document.getElementById('checkoutDate').min = nextDay.toISOString().split('T')[0];
        
        // If current checkout is before new min, reset it
        const currentCheckout = new Date(document.getElementById('checkoutDate').value);
        if (currentCheckout < nextDay) {
            document.getElementById('checkoutDate').valueAsDate = nextDay;
        }
        
        updateBookingSummary();
    });
    
    document.getElementById('checkoutDate').addEventListener('change', updateBookingSummary);
    
    // Add click handlers to all book now buttons - ADDED THIS
    document.querySelectorAll('.book-now-btn').forEach(button => {
        button.addEventListener('click', function() {
            const roomId = this.getAttribute('data-room-id');
            const roomName = this.getAttribute('data-room-name');
            const roomPrice = parseFloat(this.getAttribute('data-room-price'));
            
            checkLoginBeforeBooking(roomId, roomName, roomPrice);
        });
    });
    
    // Check for pending booking after page load - ADDED THIS
    const pendingRoomId = sessionStorage.getItem('pendingRoomId');
    if (pendingRoomId && <?php echo isset($_SESSION['user_id']) && $_SESSION['user_type'] == 'guest' ? 'true' : 'false'; ?>) {
        const roomId = pendingRoomId;
        const roomName = sessionStorage.getItem('pendingRoomName');
        const roomPrice = parseFloat(sessionStorage.getItem('pendingRoomPrice'));
        
        // Clear the stored data first
        sessionStorage.removeItem('pendingRoomId');
        sessionStorage.removeItem('pendingRoomName');
        sessionStorage.removeItem('pendingRoomPrice');
        
        // Open booking modal
        openBookingModal(roomId, roomName, roomPrice);
    }
    
    // Event delegation for form submissions
    document.addEventListener('submit', function(e) {
        if (e.target.id === 'guestRegisterForm') {
            e.preventDefault();
            
            if (isSubmitting) return;
            isSubmitting = true;
            
            const form = e.target;
            const formData = new FormData(form);
            
            // Validate form
            if (!validateRegistration(formData)) {
                isSubmitting = false;
                return;
            }
            
            // Show loading
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<div class="loading"></div> Creating Account...';
            submitBtn.disabled = true;
            
            // Submit form via AJAX
            fetch('process_register.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                showDebug('Register response: ' + JSON.stringify(data));
                
                if (data.success) {
                    showNotification(data.message, 'success');
                    setTimeout(() => {
                        closeModal('guestRegisterModal');
                        openModal('loginModal');
                        form.reset();
                        clearErrors();
                    }, 2000);
                } else {
                    showNotification(data.message, 'error');
                    if (data.errors) {
                        // Display field-specific errors
                        for (const [field, message] of Object.entries(data.errors)) {
                            showError(field + 'Error', message);
                        }
                    }
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error creating account. Please try again.', 'error');
            })
            .finally(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
                isSubmitting = false;
            });
        }
        
        else if (e.target.id === 'adminRegisterForm') {
            e.preventDefault();
            
            if (isSubmitting) return;
            isSubmitting = true;
            
            const form = e.target;
            const formData = new FormData(form);
            
            // Validate form
            if (!validateAdminRegistration(formData)) {
                isSubmitting = false;
                return;
            }
            
            // Show loading
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<div class="loading"></div> Creating Admin Account...';
            submitBtn.disabled = true;
            
            // Submit form via AJAX
            fetch('process_admin_register.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                showDebug('Admin register response: ' + JSON.stringify(data));
                
                if (data.success) {
                    showNotification(data.message, 'success');
                    setTimeout(() => {
                        closeModal('adminRegisterModal');
                        openModal('loginModal');
                        selectRole('admin');
                        form.reset();
                        clearErrors();
                    }, 2000);
                } else {
                    showNotification(data.message, 'error');
                    if (data.errors) {
                        // Display field-specific errors
                        for (const [field, message] of Object.entries(data.errors)) {
                            showError('adminReg' + field.charAt(0).toUpperCase() + field.slice(1) + 'Error', message);
                        }
                    }
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error creating admin account. Please try again.', 'error');
            })
            .finally(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
                isSubmitting = false;
            });
        }
        
        else if (e.target.id === 'guestLoginForm') {
            e.preventDefault();
            
            if (isSubmitting) return;
            isSubmitting = true;
            
            const form = e.target;
            const formData = new FormData(form);
            
            // Validate form
            if (!validateLogin(formData, 'guest')) {
                isSubmitting = false;
                return;
            }
            
            // Show loading
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<div class="loading"></div> Logging in...';
            submitBtn.disabled = true;
            
            // Submit form via AJAX
            fetch('process_login.php', {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                showDebug('Login response: ' + JSON.stringify(data));
                
                if (data.success) {
                    showNotification(data.message, 'success');
                    
                    // Check if there's a pending booking
                    const pendingRoomId = sessionStorage.getItem('pendingRoomId');
                    
                    setTimeout(() => {
                        closeModal('loginModal');
                        form.reset();
                        clearErrors();
                        
                        // If there's a pending booking and user is guest, open booking modal
                        if (pendingRoomId && data.user_type === 'guest') {
                            const roomId = pendingRoomId;
                            const roomName = sessionStorage.getItem('pendingRoomName');
                            const roomPrice = parseFloat(sessionStorage.getItem('pendingRoomPrice'));
                            
                            // Clear the stored data
                            sessionStorage.removeItem('pendingRoomId');
                            sessionStorage.removeItem('pendingRoomName');
                            sessionStorage.removeItem('pendingRoomPrice');
                            
                            // Open booking modal instead of redirecting
                            openBookingModal(roomId, roomName, roomPrice);
                        } else {
                            // Force redirect
                            if (data.redirect) {
                                window.location.href = data.redirect;
                            } else if (data.user_type === 'guest') {
                                window.location.href = 'guest_dashboard.php';
                            } else if (data.user_type === 'admin') {
                                window.location.href = 'admin_dashboard.php';
                            } else {
                                window.location.reload();
                            }
                        }
                    }, 500); // Shorter delay
                } else {
                    showNotification(data.message || 'Login failed', 'error');
                    if (data.errors) {
                        for (const [field, message] of Object.entries(data.errors)) {
                            if (field === 'email') {
                                showError('guestEmailError', message);
                            } else if (field === 'password') {
                                showError('guestPasswordError', message);
                            }
                        }
                    }
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error logging in. Please try again.', 'error');
            })
            .finally(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
                isSubmitting = false;
            });
        }
        
        else if (e.target.id === 'adminLoginForm') {
            e.preventDefault();
            
            if (isSubmitting) return;
            isSubmitting = true;
            
            const form = e.target;
            const formData = new FormData(form);
            
            // Validate form
            if (!validateLogin(formData, 'admin')) {
                isSubmitting = false;
                return;
            }
            
            // Show loading
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<div class="loading"></div> Logging in...';
            submitBtn.disabled = true;
            
            // Submit form via AJAX
            fetch('process_login.php', {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                showDebug('Admin login response: ' + JSON.stringify(data));
                
                if (data.success) {
                    showNotification(data.message, 'success');
                    
                    // Check if there's a pending booking
                    const pendingRoomId = sessionStorage.getItem('pendingRoomId');
                    
                    setTimeout(() => {
                        closeModal('loginModal');
                        form.reset();
                        clearErrors();
                        
                        // If there's a pending booking and user is guest, open booking modal
                        if (pendingRoomId && data.user_type === 'guest') {
                            const roomId = pendingRoomId;
                            const roomName = sessionStorage.getItem('pendingRoomName');
                            const roomPrice = parseFloat(sessionStorage.getItem('pendingRoomPrice'));
                            
                            // Clear the stored data
                            sessionStorage.removeItem('pendingRoomId');
                            sessionStorage.removeItem('pendingRoomName');
                            sessionStorage.removeItem('pendingRoomPrice');
                            
                            // Open booking modal instead of redirecting
                            openBookingModal(roomId, roomName, roomPrice);
                        } else {
                            // Force redirect
                            if (data.redirect) {
                                window.location.href = data.redirect;
                            } else if (data.user_type === 'guest') {
                                window.location.href = 'guest_dashboard.php';
                            } else if (data.user_type === 'admin') {
                                window.location.href = 'admin_dashboard.php';
                            } else {
                                window.location.reload();
                            }
                        }
                    }, 500); // Shorter delay
                } else {
                    showNotification(data.message || 'Login failed', 'error');
                    if (data.errors) {
                        for (const [field, message] of Object.entries(data.errors)) {
                            if (field === 'username') {
                                showError('adminUsernameError', message);
                            } else if (field === 'password') {
                                showError('adminLoginPasswordError', message);
                            }
                        }
                    }
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error logging in. Please try again.', 'error');
            })
            .finally(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
                isSubmitting = false;
            });
        }
        
        else if (e.target.id === 'bookingForm') {
            e.preventDefault();
            
            if (isSubmitting) return;
            isSubmitting = true;
            
            const form = e.target;
            
            // Show loading
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<div class="loading"></div> Processing...';
            submitBtn.disabled = true;
            
            // Submit form via AJAX
            const formData = new FormData(form);
            
            fetch('process_booking.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(data => {
                showNotification('Booking request submitted successfully! We will contact you shortly.', 'success');
                closeModal('bookingModal');
                form.reset();
            })
            .catch(error => {
                showNotification('Error submitting booking. Please try again.', 'error');
            })
            .finally(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
                isSubmitting = false;
            });
        }
    });
    
    // Check password match on confirm password change
    document.getElementById('confirmPassword')?.addEventListener('input', function() {
        const password = document.getElementById('registerPassword').value;
        const confirmPassword = this.value;
        
        if (confirmPassword && password !== confirmPassword) {
            showError('confirmPasswordError', 'Passwords do not match');
        } else {
            const errorEl = document.getElementById('confirmPasswordError');
            if (errorEl) {
                errorEl.textContent = '';
                errorEl.classList.remove('show');
            }
        }
    });
    
    // Check admin password match on confirm password change
    document.getElementById('adminConfirmPassword')?.addEventListener('input', function() {
        const password = document.getElementById('adminRegisterPassword').value;
        const confirmPassword = this.value;
        
        if (confirmPassword && password !== confirmPassword) {
            showError('adminRegConfirmPasswordError', 'Passwords do not match');
        } else {
            const errorEl = document.getElementById('adminRegConfirmPasswordError');
            if (errorEl) {
                errorEl.textContent = '';
                errorEl.classList.remove('show');
            }
        }
    });
    
    // Check password strength on password change
    document.getElementById('registerPassword')?.addEventListener('input', function() {
        checkPasswordStrength(this.value);
    });
    
    // Check admin password strength on password change
    document.getElementById('adminRegisterPassword')?.addEventListener('input', function() {
        checkAdminPasswordStrength(this.value);
    });
    
    // Mobile menu toggle
    document.querySelector('.mobile-menu-btn').addEventListener('click', function() {
        const navLinks = document.querySelector('.nav-links');
        navLinks.classList.toggle('active');
    });
    
    // Smooth scrolling for anchor links ONLY if they exist on current page
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            const href = this.getAttribute('href');
            if (href !== '#') {
                const target = document.querySelector(href);
                // Only prevent default if target exists on this page
                if (target && document.body.contains(target)) {
                    e.preventDefault();
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                    
                    // Close mobile menu if open
                    if (window.innerWidth <= 768) {
                        document.querySelector('.nav-links').classList.remove('active');
                    }
                }
                // If target doesn't exist (like #about on index.php), let it work normally
            }
        });
    });
    
    // Close modal when clicking outside
    window.addEventListener('click', function(e) {
        if (e.target.classList.contains('modal')) {
            closeModal(e.target.id);
        }
    });
    
    // Set min date for checkin to today
    const today = new Date().toISOString().split('T')[0];
    if (document.getElementById('checkinDate')) {
        document.getElementById('checkinDate').min = today;
    }
    
    // Initialize summary
    updateBookingSummary();
});

// Notification function
function showNotification(message, type = 'success') {
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.textContent = message;
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, 3000);
}
</script>
</body>
</html>