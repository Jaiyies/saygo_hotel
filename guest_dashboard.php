<?php
// guest_dashboard.php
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

// Get available rooms for booking
$available_rooms_sql = "SELECT * FROM rooms ORDER BY price ASC";
$available_rooms_result = $conn->query($available_rooms_sql);

// Handle booking form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_room'])) {
    $room_id = $_POST['room_id'];
    $check_in = $_POST['check_in'];
    $check_out = $_POST['check_out'];
    $guests = $_POST['guests'] ?? 1;
    $special_requests = $_POST['special_requests'] ?? '';
    
    // Calculate total price
    $room_price_sql = "SELECT price FROM rooms WHERE id = ?";
    $stmt3 = $conn->prepare($room_price_sql);
    $stmt3->bind_param("i", $room_id);
    $stmt3->execute();
    $price_result = $stmt3->get_result();
    $room_price = $price_result->fetch_assoc()['price'];
    
    $nights = ceil((strtotime($check_out) - strtotime($check_in)) / (60 * 60 * 24));
    $total_price = $room_price * $nights;
    
    // Insert booking
    $insert_sql = "INSERT INTO reservations (guest_id, room_id, guest_count, check_in, check_out, total_price, special_requests, status) 
                   VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')";
    $stmt4 = $conn->prepare($insert_sql);
    $stmt4->bind_param("iiissds", $guest_id, $room_id, $guests, $check_in, $check_out, $total_price, $special_requests);
    
    if ($stmt4->execute()) {
        $booking_success = true;
        $booking_message = "Room booked successfully! Your booking is pending confirmation.";
    } else {
        $booking_error = "Failed to book room. Please try again.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Account - NAROCAFRA HOTEL</title>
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

        .guest-container {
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

        /* Profile Information */
        .profile-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
        }

        .info-item {
            padding: 20px;
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-radius: 10px;
            border-left: 4px solid var(--accent);
            transition: all 0.3s;
        }

        .info-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .info-item label {
            display: block;
            color: var(--gray);
            font-size: 14px;
            margin-bottom: 8px;
            font-weight: 500;
        }

        .info-item span {
            font-weight: 600;
            color: var(--dark);
            font-size: 16px;
        }

        /* BOOKING FORM STYLES */
        .booking-form {
            margin-top: 25px;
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

        /* REALISTIC ROOM CARDS WITH DIFFERENT FEATURES */
        .rooms-selection {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 30px;
            margin-top: 20px;
        }

        .room-option {
            border: 2px solid #e8e8e8;
            border-radius: 15px;
            overflow: hidden;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            background: white;
            position: relative;
        }

        .room-option:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
            border-color: var(--accent);
        }

        .room-option.selected {
            border-color: var(--primary);
            box-shadow: 0 15px 35px rgba(12, 36, 97, 0.2);
            transform: translateY(-5px);
        }

        .room-image-container {
            position: relative;
            height: 220px;
            overflow: hidden;
        }

        .room-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s;
        }

        .room-option:hover .room-image {
            transform: scale(1.1);
        }

        .room-type-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            background: var(--accent);
            color: var(--primary);
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }

        .room-details {
            padding: 25px;
        }

        .room-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }

        .room-header h4 {
            color: var(--primary);
            font-size: 20px;
            margin: 0;
            font-weight: 700;
        }

        .room-price-tag {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 18px;
            font-weight: 700;
            box-shadow: 0 4px 10px rgba(12, 36, 97, 0.2);
        }

        .room-features-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin: 20px 0;
        }

        .feature-item {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
            color: var(--gray);
        }

        .feature-item i {
            color: var(--accent);
            font-size: 16px;
            width: 20px;
        }

        .room-capacity-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #e8f4ff;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 14px;
            color: var(--primary);
            font-weight: 600;
        }

        /* Premium Badges for Executive Suite */
        .premium-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: linear-gradient(135deg, #ffd700, #ffed4e);
            color: #856404;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            margin-left: 8px;
            border: 1px solid #ffd700;
        }

        .room-selection-indicator {
            position: absolute;
            top: 15px;
            right: 15px;
            width: 28px;
            height: 28px;
            border: 3px solid #ddd;
            border-radius: 50%;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
        }

        .room-option.selected .room-selection-indicator {
            background: var(--primary);
            border-color: var(--primary);
            box-shadow: 0 4px 10px rgba(12, 36, 97, 0.3);
        }

        .room-option.selected .room-selection-indicator::after {
            content: '✓';
            color: white;
            font-size: 16px;
            font-weight: bold;
        }

        /* Highlight premium features */
        .premium-feature {
            color: #d35400;
            font-weight: 600;
        }

        .premium-feature i {
            color: #d35400;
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
            
            .rooms-selection {
                grid-template-columns: 1fr;
            }
            
            .room-features-grid {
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
    <div class="guest-container">
        <!-- Header -->
        <div class="guest-header">
            <div class="welcome-message">
                <h1>Hi!, <?php echo htmlspecialchars($guest['name']); ?>! 👋</h1>
                <p>Manage your bookings, view reservations, and book new rooms all in one place</p>
            </div>
            <div class="profile-info-box">
                <div class="profile-icon">
                    <i class="fas fa-user"></i>
                </div>
                <div class="profile-details">
                    <h3><?php echo htmlspecialchars($guest['name']); ?></h3>
                    <p><?php echo htmlspecialchars($guest['email']); ?></p>
                </div>
            </div>
        </div>
        
        <!-- Dashboard -->
        <div class="dashboard-sections">
            <!-- Sidebar -->
            <div class="sidebar">
                <h3><i class="fas fa-user-circle"></i> My Account</h3>
                <ul class="sidebar-menu">
                    <li><a href="#" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="guest_mybookings.php"><i class="fas fa-calendar-check"></i> My Bookings</a></li>
                    <li><a href="guest_customersupport.php"><i class="fas fa-headset"></i> Customer Support</a></li>
                    <li><a href="guest_editprofile.php"><i class="fas fa-user-edit"></i> Edit Profile</a></li>
                </ul>
                <a href="logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Logout Account
                </a>
            </div>
            
            <!-- Main Content -->
            <div class="main-content">
                <!-- Profile Information -->
                <div class="content-card">
                    <h2><i class="fas fa-user-tie"></i> Profile Information</h2>
                    <div class="profile-info">
                        <div class="info-item">
                            <label><i class="fas fa-user"></i> Full Name</label>
                            <span><?php echo htmlspecialchars($guest['name']); ?></span>
                        </div>
                        <div class="info-item">
                            <label><i class="fas fa-envelope"></i> Email Address</label>
                            <span><?php echo htmlspecialchars($guest['email']); ?></span>
                        </div>
                        <div class="info-item">
                            <label><i class="fas fa-phone"></i> Phone Number</label>
                            <span><?php echo htmlspecialchars($guest['phone'] ?? 'Not provided'); ?></span>
                        </div>
                        <div class="info-item">
                            <label><i class="fas fa-calendar-star"></i> Member Since</label>
                            <span><?php echo date('F j, Y', strtotime($guest['created_at'])); ?></span>
                        </div>
                    </div>
                </div>
                
                <!-- BOOK A ROOM FORM -->
                <div class="content-card">
                    <h2><i class="fas fa-calendar-plus"></i> Book a New Room</h2>
                    
                    <?php if(isset($booking_success) && $booking_success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle fa-2x"></i>
                        <div>
                            <h4 style="margin: 0 0 5px 0;"><?php echo $booking_message; ?></h4>
                            <p style="margin: 0; font-size: 14px;">View your booking in <a href="guest_mybookings.php" style="color: #155724; font-weight: 600;">My Bookings</a>.</p>
                        </div>
                    </div>
                    <?php elseif(isset($booking_error)): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle fa-2x"></i>
                        <div>
                            <h4 style="margin: 0 0 5px 0;">Booking Failed</h4>
                            <p style="margin: 0; font-size: 14px;"><?php echo $booking_error; ?></p>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" class="booking-form">
                        <input type="hidden" name="book_room" value="1">
                        
                        <!-- Step 1: Select Room -->
                        <div class="form-group">
                            <label><i class="fas fa-bed"></i> Select Your Room *</label>
                            <?php if ($available_rooms_result->num_rows > 0): ?>
                            <div class="rooms-selection">
                                <?php while($room = $available_rooms_result->fetch_assoc()): 
                                    // Get room image
                                    $room_image = !empty($room['image']) ? 
                                        htmlspecialchars($room['image']) : 
                                        'https://images.unsplash.com/photo-1611892440504-42a792e24d32?w=800&h=600&fit=crop';
                                    
                                    // Use actual database values
                                    $room_id = $room['id'];
                                    $room_name = $room['room_name'];
                                    $room_type = $room['room_type'];
                                    $room_price = $room['price'];
                                    $room_capacity = $room['capacity'];
                                    
                                    // Parse amenities
                                    $amenities = explode(',', $room['amenities']);
                                    $premium_amenities = ['Jacuzzi', 'Butler Service', 'Free Breakfast & Dinner', 'Private Balcony', 'Kitchenette', '4K Smart TV'];
                                    
                                    // Determine if room is premium
                                    $is_premium = $room_price > 10000;
                                    $is_executive = strpos($room_name, 'Executive') !== false || strpos($room_name, 'Penthouse') !== false;
                                    $is_deluxe = strpos($room_name, 'Deluxe') !== false || strpos($room_type, 'Deluxe') !== false;
                                    
                                    // Fallback image
                                    $fallback_image = 'https://images.unsplash.com/photo-1611892440504-42a792e24d32?auto=format&fit=crop&w=400&q=80';
                                ?>
                                <div class="room-option" onclick="selectRoom(<?php echo $room_id; ?>, this)">
                                    <div class="room-selection-indicator"></div>
                                    <div class="room-image-container">
                                        <img src="<?php echo $room_image; ?>" 
                                             alt="<?php echo htmlspecialchars($room_name); ?>" 
                                             class="room-image" 
                                             onerror="this.src='<?php echo $fallback_image; ?>'">
                                        <div class="room-type-badge"><?php echo htmlspecialchars($room_type); ?></div>
                                        <?php if($is_executive): ?>
                                        <div style="position: absolute; top: 15px; right: 15px;">
                                            <span class="premium-badge"><i class="fas fa-crown"></i> Premium</span>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="room-details">
                                        <div class="room-header">
                                            <h4><?php echo htmlspecialchars($room_name); ?></h4>
                                            <div class="room-price-tag">₱<?php echo number_format($room_price, 2); ?>/night</div>
                                        </div>
                                        
                                        <div class="room-features-grid">
                                            <!-- Custom features based on room type -->
                                            <?php if($is_executive): ?>
                                            <!-- Executive Suite Features -->
                                            <div class="feature-item premium-feature">
                                                <i class="fas fa-tv"></i>
                                                <span>85" 4K Smart TV</span>
                                            </div>
                                            <div class="feature-item premium-feature">
                                                <i class="fas fa-hot-tub"></i>
                                                <span>Private Jacuzzi</span>
                                            </div>
                                            <div class="feature-item premium-feature">
                                                <i class="fas fa-concierge-bell"></i>
                                                <span>Butler Service</span>
                                            </div>
                                            <div class="feature-item premium-feature">
                                                <i class="fas fa-utensils"></i>
                                                <span>Free Breakfast & Dinner</span>
                                            </div>
                                            <?php elseif($is_deluxe): ?>
                                            <!-- Deluxe Room Features -->
                                            <div class="feature-item">
                                                <i class="fas fa-tv"></i>
                                                <span>65" Smart TV</span>
                                            </div>
                                            <div class="feature-item">
                                                <i class="fas fa-umbrella-beach"></i>
                                                <span>Ocean View</span>
                                            </div>
                                            <div class="feature-item">
                                                <i class="fas fa-coffee"></i>
                                                <span>Free Breakfast</span>
                                            </div>
                                            <div class="feature-item">
                                                <i class="fas fa-bed"></i>
                                                <span>King Size Bed</span>
                                            </div>
                                            <?php elseif(strpos($room_name, 'Family') !== false): ?>
                                            <!-- Family Room Features -->
                                            <div class="feature-item">
                                                <i class="fas fa-tv"></i>
                                                <span>2x 55" Smart TVs</span>
                                            </div>
                                            <div class="feature-item">
                                                <i class="fas fa-bed"></i>
                                                <span>2 Queen Beds + Sofa Bed</span>
                                            </div>
                                            <div class="feature-item">
                                                <i class="fas fa-utensils"></i>
                                                <span>Kitchenette</span>
                                            </div>
                                            <div class="feature-item">
                                                <i class="fas fa-child"></i>
                                                <span>Kids Play Area</span>
                                            </div>
                                            <?php else: ?>
                                            <!-- Standard Room Features -->
                                            <div class="feature-item">
                                                <i class="fas fa-tv"></i>
                                                <span>43" Smart TV</span>
                                            </div>
                                            <div class="feature-item">
                                                <i class="fas fa-wifi"></i>
                                                <span>Free Wi-Fi</span>
                                            </div>
                                            <div class="feature-item">
                                                <i class="fas fa-snowflake"></i>
                                                <span>Air Conditioning</span>
                                            </div>
                                            <div class="feature-item">
                                                <i class="fas fa-bed"></i>
                                                <span>Queen Size Bed</span>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="room-capacity-badge">
                                            <i class="fas fa-user-friends"></i>
                                            <span>Max <?php echo $room_capacity; ?> guests</span>
                                            <?php if($is_executive): ?>
                                            <span class="premium-badge"><i class="fas fa-star"></i> All Inclusive</span>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <input type="radio" name="room_id" value="<?php echo $room_id; ?>" 
                                               style="display: none;" required>
                                    </div>
                                </div>
                                <?php endwhile; ?>
                            </div>
                            <?php else: ?>
                            <div style="text-align: center; padding: 40px; background: #f8f9fa; border-radius: 10px;">
                                <i class="fas fa-bed fa-3x" style="color: #ddd; margin-bottom: 20px;"></i>
                                <h3 style="color: var(--gray); margin-bottom: 10px;">No Rooms Available</h3>
                                <p style="color: var(--gray);">Please check back later for available rooms.</p>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Step 2: Dates & Guests -->
                        <div class="form-row">
                            <div class="form-group">
                                <label><i class="fas fa-calendar-day"></i> Check-in Date *</label>
                                <input type="date" name="check_in" class="form-control" required 
                                       min="<?php echo date('Y-m-d'); ?>" 
                                       value="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label><i class="fas fa-calendar-day"></i> Check-out Date *</label>
                                <input type="date" name="check_out" class="form-control" required 
                                       min="<?php echo date('Y-m-d', strtotime('+2 days')); ?>"
                                       value="<?php echo date('Y-m-d', strtotime('+3 days')); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label><i class="fas fa-user-friends"></i> Number of Guests *</label>
                                <select name="guests" class="form-control" required>
                                    <option value="1">1 Person</option>
                                    <option value="2" selected>2 Persons</option>
                                    <option value="3">3 Persons</option>
                                    <option value="4">4 Persons</option>
                                    <option value="5">5 Persons</option>
                                    <option value="6">6 Persons</option>
                                </select>
                            </div>
                        </div>
                        
                        <!-- Step 3: Special Requests -->
                        <div class="form-group">
                            <label><i class="fas fa-comment-dots"></i> Special Requests (Optional)</label>
                            <textarea name="special_requests" class="form-control" 
                                      rows="4" placeholder="Any special requirements, preferences, or additional notes..."></textarea>
                        </div>
                        
                        <!-- Submit Button -->
                        <button type="submit" class="submit-btn" id="submitBtn">
                            <i class="fas fa-paper-plane"></i> Submit Booking Request
                        </button>
                    </form>
                </div>
                
                <!-- Quick Links -->
                <div class="content-card">
                    <h2><i class="fas fa-external-link-alt"></i> Quick Actions</h2>
                    <div class="profile-info">
                        <div class="info-item" style="cursor: pointer;" onclick="window.location.href='guest_mybookings.php'">
                            <label><i class="fas fa-calendar-check"></i> View All Bookings</label>
                            <span>Manage your reservations →</span>
                        </div>
                        <div class="info-item" style="cursor: pointer;" onclick="window.location.href='index.php'">
                            <label><i class="fas fa-search"></i> Explore More Rooms</label>
                            <span>Browse all available rooms →</span>
                        </div>
                        <div class="info-item" style="cursor: pointer;" onclick="window.location.href='guest_customersupport.php'">
                            <label><i class="fas fa-headset"></i> Need Help?</label>
                            <span>Contact customer support →</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    // Room Selection
    function selectRoom(roomId, element) {
        // Remove selected class from all rooms
        document.querySelectorAll('.room-option').forEach(room => {
            room.classList.remove('selected');
        });
        
        // Add selected class to clicked room
        element.classList.add('selected');
        
        // Check the radio button
        const radioBtn = element.querySelector('input[type="radio"]');
        radioBtn.checked = true;
    }
    
    // Date validation
    const checkInInput = document.querySelector('input[name="check_in"]');
    const checkOutInput = document.querySelector('input[name="check_out"]');
    
    // Set initial dates
    const today = new Date();
    const tomorrow = new Date(today);
    tomorrow.setDate(today.getDate() + 1);
    const threeDaysLater = new Date(today);
    threeDaysLater.setDate(today.getDate() + 3);
    
    // Format dates to YYYY-MM-DD
    function formatDate(date) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    }
    
    // Set initial values
    checkInInput.min = formatDate(tomorrow);
    checkOutInput.min = formatDate(threeDaysLater);
    
    checkInInput.addEventListener('change', function() {
        if (this.value) {
            const checkInDate = new Date(this.value);
            const nextDay = new Date(checkInDate);
            nextDay.setDate(checkInDate.getDate() + 1);
            
            // Set min date for check-out
            checkOutInput.min = formatDate(nextDay);
            
            // If check-out is before new min date, set to min date
            if (checkOutInput.value && new Date(checkOutInput.value) < nextDay) {
                checkOutInput.value = formatDate(nextDay);
            }
        }
    });
    
    // Auto-select first room on page load
    document.addEventListener('DOMContentLoaded', function() {
        // Set proper dates
        checkInInput.value = formatDate(tomorrow);
        checkOutInput.value = formatDate(threeDaysLater);
        
        // Auto-select first room
        const firstRoom = document.querySelector('.room-option');
        if (firstRoom) {
            selectRoom(
                firstRoom.querySelector('input[type="radio"]').value,
                firstRoom
            );
        }
        
        // Add room hover effects
        document.querySelectorAll('.room-option').forEach(room => {
            room.addEventListener('mouseenter', function() {
                this.style.zIndex = '10';
            });
            
            room.addEventListener('mouseleave', function() {
                this.style.zIndex = '1';
            });
        });
    });
    
    // Form submission
    document.querySelector('form').addEventListener('submit', function(e) {
        // Validate room selection
        const selectedRoom = document.querySelector('input[name="room_id"]:checked');
        if (!selectedRoom) {
            e.preventDefault();
            alert('Please select a room to book.');
            return;
        }
        
        // Validate dates
        if (checkInInput.value >= checkOutInput.value) {
            e.preventDefault();
            alert('Check-out date must be after check-in date.');
            return;
        }
        
        // Show loading state
        const submitBtn = document.getElementById('submitBtn');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
        submitBtn.disabled = true;
        
        // Re-enable after 5 seconds if form doesn't submit
        setTimeout(() => {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }, 5000);
    });
    </script>
</body>
</html>
<?php $conn->close(); ?>