<?php
// guest_customersupport.php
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

// Handle support ticket submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_ticket'])) {
    $subject = $_POST['subject'];
    $category = $_POST['category'];
    $message = $_POST['message'];
    $priority = $_POST['priority'];
    
    // Create support_tickets table if not exists
    $create_table_sql = "CREATE TABLE IF NOT EXISTS support_tickets (
        id INT AUTO_INCREMENT PRIMARY KEY,
        guest_id INT,
        subject VARCHAR(255),
        category VARCHAR(100),
        message TEXT,
        priority VARCHAR(50),
        status VARCHAR(50) DEFAULT 'open',
        response TEXT,
        responded_at DATETIME,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (guest_id) REFERENCES guests(id) ON DELETE CASCADE
    )";
    $conn->query($create_table_sql);
    
    // Insert support ticket
    $insert_sql = "INSERT INTO support_tickets (guest_id, subject, category, message, priority, status, created_at) 
                   VALUES (?, ?, ?, ?, ?, 'open', NOW())";
    $stmt2 = $conn->prepare($insert_sql);
    $stmt2->bind_param("issss", $guest_id, $subject, $category, $message, $priority);
    
    if ($stmt2->execute()) {
        $ticket_success = true;
        $ticket_message = "Support ticket submitted successfully! We'll get back to you within 24 hours.";
        
        // Send email notification (optional)
        $to = $guest['email'];
        $email_subject = "Support Ticket Created: " . $subject;
        $email_message = "Dear " . $guest['name'] . ",\n\n";
        $email_message .= "Thank you for contacting NAROCAFRA HOTEL Support.\n";
        $email_message .= "We have received your support ticket with the following details:\n\n";
        $email_message .= "Subject: " . $subject . "\n";
        $email_message .= "Category: " . $category . "\n";
        $email_message .= "Priority: " . $priority . "\n";
        $email_message .= "Message: " . $message . "\n\n";
        $email_message .= "Our team will review your request and respond within 24 hours.\n\n";
        $email_message .= "Best regards,\nNAROCAFRA HOTEL Support Team";
        
        $headers = "From: support@narocafrahotel.com\r\n";
        $headers .= "Reply-To: support@narocafrahotel.com\r\n";
        
        // Uncomment to send actual email
        // mail($to, $email_subject, $email_message, $headers);
    } else {
        $ticket_error = "Failed to submit support ticket. Please try again.";
    }
}

// Check if support_tickets table exists, if not create it
$check_table_sql = "SHOW TABLES LIKE 'support_tickets'";
$table_exists = $conn->query($check_table_sql)->num_rows > 0;

if ($table_exists) {
    // Get existing support tickets for this guest
    $tickets_sql = "SELECT * FROM support_tickets WHERE guest_id = ? ORDER BY created_at DESC";
    $stmt3 = $conn->prepare($tickets_sql);
    $stmt3->bind_param("i", $guest_id);
    $stmt3->execute();
    $tickets_result = $stmt3->get_result();
} else {
    $tickets_result = null;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Support - NAROCAFRA HOTEL</title>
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

        .support-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        /* Header */
        .support-header {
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

        .support-header::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(246, 185, 59, 0.1) 0%, transparent 70%);
        }

        .header-content h1 {
            font-size: 36px;
            margin-bottom: 10px;
            font-weight: 700;
        }

        .header-content p {
            font-size: 16px;
            opacity: 0.9;
        }

        .back-link {
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(255, 255, 255, 0.1);
            color: white;
            padding: 12px 25px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            backdrop-filter: blur(10px);
            transition: all 0.3s;
        }

        .back-link:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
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

        /* Contact Methods */
        .contact-methods {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .contact-card {
            padding: 25px;
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-radius: 10px;
            border-left: 4px solid var(--accent);
            transition: all 0.3s;
            text-align: center;
        }

        .contact-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }

        .contact-icon {
            width: 60px;
            height: 60px;
            background: var(--primary);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin: 0 auto 20px;
        }

        .contact-card h4 {
            color: var(--primary);
            margin-bottom: 10px;
            font-size: 18px;
        }

        .contact-card p {
            color: var(--gray);
            margin-bottom: 15px;
            font-size: 14px;
        }

        .contact-link {
            display: inline-block;
            background: var(--accent);
            color: var(--primary);
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s;
        }

        .contact-link:hover {
            background: #e5a82b;
            transform: translateY(-2px);
        }

        /* Support Form */
        .support-form {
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

        textarea.form-control {
            min-height: 150px;
            resize: vertical;
        }

        .priority-select {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .priority-option {
            flex: 1;
            min-width: 120px;
        }

        .priority-option input[type="radio"] {
            display: none;
        }

        .priority-label {
            display: block;
            padding: 15px;
            background: #f8f9fa;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 600;
        }

        .priority-option input[type="radio"]:checked + .priority-label {
            border-color: var(--primary);
            background: var(--primary);
            color: white;
            box-shadow: 0 5px 15px rgba(12, 36, 97, 0.2);
        }

        .priority-low {
            border-left-color: var(--success) !important;
        }

        .priority-medium {
            border-left-color: var(--warning) !important;
        }

        .priority-high {
            border-left-color: var(--danger) !important;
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

        /* Tickets Table */
        .table-container {
            overflow-x: auto;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            margin-top: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 800px;
        }

        thead {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
        }

        th {
            padding: 20px;
            text-align: left;
            font-weight: 600;
            font-size: 15px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        tbody tr {
            border-bottom: 1px solid #f0f0f0;
            transition: all 0.3s;
        }

        tbody tr:hover {
            background: #f8fafc;
            transform: scale(1.01);
        }

        td {
            padding: 20px;
            vertical-align: middle;
        }

        .status {
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            display: inline-block;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .open { 
            background: linear-gradient(135deg, #fff3cd, #ffeaa7); 
            color: #856404; 
            border: 1px solid #ffeaa7;
        }
        .in-progress { 
            background: linear-gradient(135deg, #cce5ff, #b8daff); 
            color: #004085; 
            border: 1px solid #b8daff;
        }
        .resolved { 
            background: linear-gradient(135deg, #d4edda, #c3e6cb); 
            color: #155724; 
            border: 1px solid #c3e6cb;
        }
        .closed { 
            background: linear-gradient(135deg, #f8d7da, #f5c6cb); 
            color: #721c24; 
            border: 1px solid #f5c6cb;
        }

        .priority-tag {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            display: inline-block;
        }

        .low { background: #d4edda; color: #155724; }
        .medium { background: #fff3cd; color: #856404; }
        .high { background: #f8d7da; color: #721c24; }

        .view-btn {
            padding: 8px 16px;
            background: var(--info);
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }

        .view-btn:hover {
            background: #2980b9;
            transform: translateY(-2px);
        }

        /* FAQ Section */
        .faq-section {
            margin-top: 30px;
        }

        .faq-item {
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            margin-bottom: 15px;
            overflow: hidden;
        }

        .faq-question {
            padding: 20px;
            background: #f8f9fa;
            font-weight: 600;
            color: var(--primary);
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s;
        }

        .faq-question:hover {
            background: #e9ecef;
        }

        .faq-answer {
            padding: 0 20px;
            max-height: 0;
            overflow: hidden;
            transition: all 0.3s;
        }

        .faq-item.active .faq-answer {
            padding: 20px;
            max-height: 500px;
        }

        .faq-item.active .faq-question {
            background: var(--primary);
            color: white;
        }

        /* No Tickets */
        .no-tickets {
            text-align: center;
            padding: 40px;
            color: var(--gray);
        }

        .no-tickets i {
            font-size: 48px;
            margin-bottom: 20px;
            color: #ddd;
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
            .support-header {
                flex-direction: column;
                text-align: center;
                gap: 25px;
                padding: 30px 20px;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .priority-select {
                flex-direction: column;
            }
            
            .priority-option {
                width: 100%;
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
    <div class="support-container">
        <!-- Header -->
        <div class="support-header">
            <div class="header-content">
                <h1>Customer Support <i class="fas fa-headset"></i></h1>
                <p>We're here to help! Contact us for any questions or concerns.</p>
            </div>
            <a href="guest_dashboard.php" class="back-link">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
        
        <!-- Dashboard -->
        <div class="dashboard-sections">
            <!-- Sidebar -->
            <div class="sidebar">
                <h3><i class="fas fa-user-circle"></i> My Account</h3>
                <ul class="sidebar-menu">
                    <li><a href="guest_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="guest_mybookings.php"><i class="fas fa-calendar-check"></i> My Bookings</a></li>
                    <li><a href="#" class="active"><i class="fas fa-headset"></i> Customer Support</a></li>
                    <li><a href="guest_editprofile.php"><i class="fas fa-user-edit"></i> Edit Profile</a></li>
                </ul>
                <a href="logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Logout Account
                </a>
            </div>
            
            <!-- Main Content -->
            <div class="main-content">
                <!-- Contact Methods -->
                <div class="content-card">
                    <h2><i class="fas fa-phone-alt"></i> Contact Us</h2>
                    <div class="contact-methods">
                        <div class="contact-card">
                            <div class="contact-icon">
                                <i class="fas fa-phone"></i>
                            </div>
                            <h4>Phone Support</h4>
                            <p>Available 24/7 for urgent matters</p>
                            <a href="tel:+63212345678" class="contact-link">
                                <i class="fas fa-phone"></i> +63 2 1234 5678
                            </a>
                        </div>
                        
                        <div class="contact-card">
                            <div class="contact-icon">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <h4>Email Support</h4>
                            <p>Response within 24 hours</p>
                            <a href="mailto:support@narocafrahotel.com" class="contact-link">
                                <i class="fas fa-envelope"></i> support@narocafrahotel.com
                            </a>
                        </div>
                        
                        <div class="contact-card">
                            <div class="contact-icon">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                            <h4>Visit Us</h4>
                            <p>Hotel Front Desk</p>
                            <p style="font-size: 12px; margin-top: 5px;">123 Hotel Street, Manila, Philippines</p>
                        </div>
                    </div>
                </div>
                
                <!-- Submit Support Ticket -->
                <div class="content-card">
                    <h2><i class="fas fa-ticket-alt"></i> Submit Support Ticket</h2>
                    
                    <?php if(isset($ticket_success) && $ticket_success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle fa-2x"></i>
                        <div>
                            <h4 style="margin: 0 0 5px 0;"><?php echo $ticket_message; ?></h4>
                            <p style="margin: 0; font-size: 14px;">You will receive a confirmation email shortly.</p>
                        </div>
                    </div>
                    <?php elseif(isset($ticket_error)): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle fa-2x"></i>
                        <div>
                            <h4 style="margin: 0 0 5px 0;">Submission Failed</h4>
                            <p style="margin: 0; font-size: 14px;"><?php echo $ticket_error; ?></p>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" class="support-form">
                        <input type="hidden" name="submit_ticket" value="1">
                        
                        <div class="form-group">
                            <label><i class="fas fa-user"></i> Your Information</label>
                            <div class="form-row">
                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($guest['name']); ?>" readonly>
                                <input type="email" class="form-control" value="<?php echo htmlspecialchars($guest['email']); ?>" readonly>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-tag"></i> Subject</label>
                            <input type="text" name="subject" class="form-control" 
                                   placeholder="Brief description of your issue" required>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label><i class="fas fa-folder"></i> Category</label>
                                <select name="category" class="form-control" required>
                                    <option value="">Select Category</option>
                                    <option value="Booking Issues">Booking Issues</option>
                                    <option value="Room Service">Room Service</option>
                                    <option value="Billing & Payment">Billing & Payment</option>
                                    <option value="Facilities">Hotel Facilities</option>
                                    <option value="Cancellation">Cancellation Request</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label><i class="fas fa-exclamation-triangle"></i> Priority</label>
                                <div class="priority-select">
                                    <div class="priority-option">
                                        <input type="radio" id="low" name="priority" value="low">
                                        <label for="low" class="priority-label priority-low">Low</label>
                                    </div>
                                    <div class="priority-option">
                                        <input type="radio" id="medium" name="priority" value="medium" checked>
                                        <label for="medium" class="priority-label priority-medium">Medium</label>
                                    </div>
                                    <div class="priority-option">
                                        <input type="radio" id="high" name="priority" value="high">
                                        <label for="high" class="priority-label priority-high">High</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-comment-dots"></i> Detailed Message</label>
                            <textarea name="message" class="form-control" 
                                      placeholder="Please describe your issue in detail..." required></textarea>
                        </div>
                        
                        <button type="submit" class="submit-btn">
                            <i class="fas fa-paper-plane"></i> Submit Support Ticket
                        </button>
                    </form>
                </div>
                
                <!-- My Support Tickets -->
                <div class="content-card">
                    <h2><i class="fas fa-history"></i> My Support Tickets</h2>
                    
                    <?php if ($tickets_result && $tickets_result->num_rows > 0): ?>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Ticket ID</th>
                                    <th>Subject</th>
                                    <th>Category</th>
                                    <th>Priority</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($ticket = $tickets_result->fetch_assoc()): 
                                    $status_class = strtolower($ticket['status']);
                                    $priority_class = strtolower($ticket['priority']);
                                ?>
                                <tr>
                                    <td><strong>#<?php echo str_pad($ticket['id'], 5, '0', STR_PAD_LEFT); ?></strong></td>
                                    <td><?php echo htmlspecialchars($ticket['subject']); ?></td>
                                    <td><?php echo htmlspecialchars($ticket['category']); ?></td>
                                    <td>
                                        <span class="priority-tag <?php echo $priority_class; ?>">
                                            <?php echo ucfirst($ticket['priority']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="status <?php echo $status_class; ?>">
                                            <?php echo ucfirst($ticket['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($ticket['created_at'])); ?></td>
                                    <td>
                                        <button class="view-btn" onclick="viewTicket(<?php echo $ticket['id']; ?>)">
                                            <i class="fas fa-eye"></i> View
                                        </button>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="no-tickets">
                        <i class="fas fa-inbox"></i>
                        <h3>No Support Tickets</h3>
                        <p>You haven't submitted any support tickets yet.</p>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- FAQ Section -->
                <div class="content-card">
                    <h2><i class="fas fa-question-circle"></i> Frequently Asked Questions</h2>
                    
                    <div class="faq-section">
                        <div class="faq-item">
                            <div class="faq-question">
                                How do I modify my booking?
                                <i class="fas fa-chevron-down"></i>
                            </div>
                            <div class="faq-answer">
                                <p>You can modify your booking by logging into your account, going to "My Bookings", and selecting the booking you wish to modify. Changes may be subject to availability and hotel policies.</p>
                            </div>
                        </div>
                        
                        <div class="faq-item">
                            <div class="faq-question">
                                What is your cancellation policy?
                                <i class="fas fa-chevron-down"></i>
                            </div>
                            <div class="faq-answer">
                                <p>Cancellations made 48 hours before check-in receive a full refund. Cancellations made within 48 hours may incur a fee. Please refer to your booking confirmation for specific details.</p>
                            </div>
                        </div>
                        
                        <div class="faq-item">
                            <div class="faq-question">
                                Can I request early check-in or late check-out?
                                <i class="fas fa-chevron-down"></i>
                            </div>
                            <div class="faq-answer">
                                <p>Early check-in and late check-out are subject to availability and may incur additional charges. Please contact our front desk at least 24 hours in advance to make arrangements.</p>
                            </div>
                        </div>
                        
                        <div class="faq-item">
                            <div class="faq-question">
                                Do you offer airport transfers?
                                <i class="fas fa-chevron-down"></i>
                            </div>
                            <div class="faq-answer">
                                <p>Yes, we offer airport transfer services. Please contact our concierge at least 48 hours before your arrival to arrange transportation.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    // FAQ Toggle
    document.querySelectorAll('.faq-question').forEach(question => {
        question.addEventListener('click', () => {
            const item = question.parentElement;
            item.classList.toggle('active');
            
            // Close other items
            document.querySelectorAll('.faq-item').forEach(otherItem => {
                if (otherItem !== item) {
                    otherItem.classList.remove('active');
                }
            });
        });
    });
    
    // View Ticket Details
    function viewTicket(ticketId) {
        alert('Ticket details view feature coming soon! Ticket ID: ' + ticketId);
        // window.location.href = 'view_ticket.php?id=' + ticketId;
    }
    
    // Form submission
    document.querySelector('form').addEventListener('submit', function(e) {
        const submitBtn = this.querySelector('.submit-btn');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
        submitBtn.disabled = true;
        
        setTimeout(() => {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }, 5000);
    });
    
    // Auto-open first FAQ
    document.addEventListener('DOMContentLoaded', function() {
        const firstFaq = document.querySelector('.faq-item');
        if (firstFaq) {
            firstFaq.classList.add('active');
        }
    });
    </script>
</body>
</html>
<?php 
// Close connections
if (isset($stmt)) $stmt->close();
if (isset($stmt2)) $stmt2->close();
if (isset($stmt3)) $stmt3->close();
if (isset($conn)) $conn->close();
?>