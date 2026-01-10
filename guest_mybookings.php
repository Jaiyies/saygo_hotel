<?php
// guest_mybookings.php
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

// Get all guest reservations with complete details
$reservations_sql = "SELECT r.*, rm.room_name, rm.room_type, rm.price, rm.capacity, rm.image,
                     DATEDIFF(r.check_out, r.check_in) as nights,
                     (rm.price * DATEDIFF(r.check_out, r.check_in)) as total_amount,
                     r.cancellation_fee
                     FROM reservations r 
                     JOIN rooms rm ON r.room_id = rm.id 
                     WHERE r.guest_id = ? 
                     ORDER BY r.check_in DESC";
$stmt2 = $conn->prepare($reservations_sql);
$stmt2->bind_param("i", $guest_id);
$stmt2->execute();
$reservations_result = $stmt2->get_result();

// Count reservations by status
$total_bookings = $reservations_result->num_rows;

// Reset pointer to count statuses
$reservations_result->data_seek(0);
$pending_count = $confirmed_count = $cancelled_count = $completed_count = 0;
while($row = $reservations_result->fetch_assoc()) {
    switch(strtolower($row['status'])) {
        case 'pending': $pending_count++; break;
        case 'confirmed': $confirmed_count++; break;
        case 'cancelled': $cancelled_count++; break;
        case 'completed': $completed_count++; break;
    }
}
$reservations_result->data_seek(0); // Reset again for display
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - NAROCAFRA HOTEL</title>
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
            --warning: #f39c12;
            --info: #3498db;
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

        .bookings-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        /* Header with gradient */
        .page-header {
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

        .page-header::before {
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

        .header-actions {
            display: flex;
            gap: 15px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 12px 25px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
            font-size: 15px;
        }

        .btn-primary {
            background: var(--accent);
            color: var(--primary);
        }

        .btn-primary:hover {
            background: #e5a82b;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(246, 185, 59, 0.3);
        }

        .btn-outline {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border: 2px solid rgba(255, 255, 255, 0.3);
            backdrop-filter: blur(10px);
        }

        .btn-outline:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
            border-color: white;
        }

        /* Stats Grid with colors */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            border: 1px solid #f0f0f0;
            transition: all 0.3s;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.15);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
        }

        .stat-card:nth-child(1)::before { background: linear-gradient(135deg, var(--primary), var(--secondary)); }
        .stat-card:nth-child(2)::before { background: linear-gradient(135deg, var(--warning), #e67e22); }
        .stat-card:nth-child(3)::before { background: linear-gradient(135deg, var(--success), #219653); }
        .stat-card:nth-child(4)::before { background: linear-gradient(135deg, var(--danger), #c0392b); }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin: 0 auto 20px;
            color: white;
        }

        .stat-card:nth-child(1) .stat-icon { background: linear-gradient(135deg, var(--primary), var(--secondary)); }
        .stat-card:nth-child(2) .stat-icon { background: linear-gradient(135deg, var(--warning), #e67e22); }
        .stat-card:nth-child(3) .stat-icon { background: linear-gradient(135deg, var(--success), #219653); }
        .stat-card:nth-child(4) .stat-icon { background: linear-gradient(135deg, var(--danger), #c0392b); }

        .stat-number {
            font-size: 36px;
            font-weight: 800;
            color: var(--dark);
            margin-bottom: 10px;
            line-height: 1;
        }

        .stat-label {
            color: var(--gray);
            font-size: 14px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* Main Content */
        .main-content {
            background: white;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            border: 1px solid #f0f0f0;
        }

        .main-content h2 {
            color: var(--primary);
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f0f0f0;
            font-size: 28px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        /* Table with colorful design */
        .table-container {
            overflow-x: auto;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            margin-top: 10px;
        }

        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            min-width: 1000px;
        }

        thead {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
        }

        thead th {
            padding: 20px;
            text-align: left;
            font-weight: 600;
            font-size: 15px;
            text-transform: uppercase;
            letter-spacing: 1px;
            border: none;
        }

        thead th:first-child {
            border-top-left-radius: 12px;
        }

        thead th:last-child {
            border-top-right-radius: 12px;
        }

        tbody tr {
            transition: all 0.3s;
            border-bottom: 1px solid #f0f0f0;
        }

        tbody tr:hover {
            background: #f8fafc;
            transform: scale(1.005);
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }

        tbody tr:nth-child(even) {
            background: #fafcfd;
        }

        tbody tr:nth-child(even):hover {
            background: #f5f9fc;
        }

        td {
            padding: 20px;
            vertical-align: middle;
            color: var(--dark);
        }

        .booking-id {
            font-weight: 700;
            color: var(--primary);
            font-size: 16px;
        }

        .booking-date {
            color: var(--gray);
            font-size: 12px;
            margin-top: 5px;
        }

        .room-name {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .room-type {
            color: var(--gray);
            font-size: 13px;
            background: #f8f9fa;
            padding: 4px 10px;
            border-radius: 20px;
            display: inline-block;
        }

        .date-cell {
            display: flex;
            flex-direction: column;
        }

        .date-main {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .date-sub {
            color: var(--gray);
            font-size: 13px;
        }

        .amount-cell {
            font-weight: 700;
            color: var(--primary);
            font-size: 16px;
        }

        .nights {
            color: var(--gray);
            font-size: 13px;
            font-weight: normal;
        }

        /* Colorful Status Badges */
        .status {
            padding: 10px 18px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 700;
            display: inline-block;
            text-transform: uppercase;
            letter-spacing: 1px;
            min-width: 100px;
            text-align: center;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }

        .pending { 
            background: linear-gradient(135deg, #fff3cd, #ffeaa7); 
            color: #856404; 
            border: 1px solid #ffeaa7;
        }
        .confirmed { 
            background: linear-gradient(135deg, #d4edda, #c3e6cb); 
            color: #155724; 
            border: 1px solid #c3e6cb;
        }
        .cancelled { 
            background: linear-gradient(135deg, #f8d7da, #f5c6cb); 
            color: #721c24; 
            border: 1px solid #f5c6cb;
        }
        .completed { 
            background: linear-gradient(135deg, #d1ecf1, #bee5eb); 
            color: #0c5460; 
            border: 1px solid #bee5eb;
        }

        /* Colorful Action Buttons */
        .action-btns {
            display: flex;
            gap: 10px;
        }

        /* Add cancellation fee styling */
        .cancellation-fee-badge {
            font-size: 11px;
            color: #e74c3c;
            background: #f8d7da;
            padding: 2px 8px;
            border-radius: 10px;
            margin-top: 5px;
            display: inline-block;
        }

        .action-btn {
            padding: 10px 18px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            transition: all 0.3s;
            min-width: 100px;
            justify-content: center;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }

        .btn-cancel {
            background: linear-gradient(135deg, var(--danger), #c0392b);
            color: white;
        }

        .btn-cancel:hover {
            background: linear-gradient(135deg, #c0392b, var(--danger));
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(231, 76, 60, 0.3);
        }

        /* No Bookings */
        .no-bookings {
            text-align: center;
            padding: 60px 40px;
            color: var(--gray);
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-radius: 15px;
            margin-top: 20px;
        }

        .no-bookings i {
            font-size: 72px;
            margin-bottom: 25px;
            color: var(--accent);
            background: linear-gradient(135deg, var(--accent), #e5a82b);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .no-bookings h3 {
            font-size: 28px;
            margin-bottom: 15px;
            color: var(--dark);
        }

        .no-bookings p {
            font-size: 18px;
            margin-bottom: 30px;
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
        }

        .book-now-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: linear-gradient(135deg, var(--accent), #e5a82b);
            color: var(--primary);
            padding: 15px 30px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 700;
            margin-top: 20px;
            transition: all 0.3s;
            box-shadow: 0 8px 20px rgba(246, 185, 59, 0.3);
        }

        .book-now-btn:hover {
            background: linear-gradient(135deg, #e5a82b, var(--accent));
            transform: translateY(-3px);
            box-shadow: 0 12px 25px rgba(246, 185, 59, 0.4);
        }

        /* Filter Buttons */
        .filter-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }

        .filter-btn {
            padding: 12px 24px;
            background: #f8f9fa;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            color: var(--dark);
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .filter-btn:hover {
            background: #e9ecef;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .filter-btn.active {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border-color: var(--primary);
            box-shadow: 0 5px 15px rgba(12, 36, 97, 0.2);
        }

        /* Footer */
        .footer-note {
            text-align: center;
            padding: 30px;
            margin-top: 40px;
            color: var(--gray);
            border-top: 2px solid #f0f0f0;
            font-size: 14px;
        }

        .footer-note a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
        }

        .footer-note a:hover {
            color: var(--secondary);
            text-decoration: underline;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .page-header {
                flex-direction: column;
                text-align: center;
                gap: 25px;
                padding: 30px 20px;
            }
            
            .header-actions {
                flex-direction: column;
                width: 100%;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .action-btns {
                flex-direction: column;
            }
            
            .action-btn {
                width: 100%;
            }
            
            .filter-buttons {
                flex-direction: column;
            }
            
            .filter-btn {
                width: 100%;
                justify-content: center;
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .main-content {
                padding: 25px 15px;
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

        .stat-card, .main-content {
            animation: fadeIn 0.6s ease-out;
        }
    </style>
</head>
<body>
    <div class="bookings-container">
        <!-- Page Header -->
        <div class="page-header">
            <div class="header-content">
                <h1>My Bookings <i class="fas fa-calendar-check"></i></h1>
                <p>Welcome, <?php echo htmlspecialchars($guest['name']); ?>! Manage all your reservations.</p>
            </div>
            <div class="header-actions">
                <a href="guest_dashboard.php" class="btn btn-primary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
                <a href="index.php" class="btn btn-outline">
                    <i class="fas fa-bed"></i> Book New Room
                </a>
            </div>
        </div>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-calendar-alt"></i>
                </div>
                <div class="stat-number"><?php echo $total_bookings; ?></div>
                <div class="stat-label">Total Bookings</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-number"><?php echo $pending_count; ?></div>
                <div class="stat-label">Pending</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-number"><?php echo $confirmed_count; ?></div>
                <div class="stat-label">Confirmed</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="stat-number"><?php echo $cancelled_count; ?></div>
                <div class="stat-label">Cancelled</div>
            </div>
        </div>

        <!-- Bookings Table -->
        <div class="main-content">
            <h2><i class="fas fa-list-alt"></i> All Reservations</h2>
            
            <!-- Filter Buttons -->
            <div class="filter-buttons">
                <button class="filter-btn active" onclick="filterBookings('all')">
                    <i class="fas fa-layer-group"></i> All Bookings
                </button>
                <button class="filter-btn" onclick="filterBookings('pending')">
                    <i class="fas fa-clock"></i> Pending
                </button>
                <button class="filter-btn" onclick="filterBookings('confirmed')">
                    <i class="fas fa-check-circle"></i> Confirmed
                </button>
                <button class="filter-btn" onclick="filterBookings('cancelled')">
                    <i class="fas fa-times-circle"></i> Cancelled
                </button>
                <button class="filter-btn" onclick="filterBookings('completed')">
                    <i class="fas fa-calendar-check"></i> Completed
                </button>
            </div>
            
            <?php if ($reservations_result->num_rows > 0): ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Booking ID</th>
                            <th>Room Details</th>
                            <th>Check-in</th>
                            <th>Check-out</th>
                            <th>Guests</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($booking = $reservations_result->fetch_assoc()): 
                            $nights = $booking['nights'] ?: 1;
                            $total = $booking['total_amount'] ?: $booking['price'] * $nights;
                            $status_class = strtolower($booking['status']);
                            $room_image = !empty($booking['image']) ? htmlspecialchars($booking['image']) : 
                                'https://images.unsplash.com/photo-1611892440504-42a792e24d32?w=400&h=300&fit=crop';
                        ?>
                        <tr class="booking-row" data-status="<?php echo $status_class; ?>">
                            <td>
                                <div class="booking-id">#<?php echo str_pad($booking['id'], 5, '0', STR_PAD_LEFT); ?></div>
                                <div class="booking-date"><?php echo date('M d, Y', strtotime($booking['created_at'])); ?></div>
                            </td>
                            <td>
                                <div class="room-name"><?php echo htmlspecialchars($booking['room_name']); ?></div>
                                <span class="room-type"><?php echo htmlspecialchars($booking['room_type']); ?></span>
                                <div style="font-size: 12px; color: var(--gray); margin-top: 5px;">
                                    <i class="fas fa-user-friends"></i> <?php echo $booking['guest_count']; ?> guest(s)
                                </div>
                            </td>
                            <td>
                                <div class="date-cell">
                                    <div class="date-main"><?php echo date('M j, Y', strtotime($booking['check_in'])); ?></div>
                                    <div class="date-sub"><?php echo date('D', strtotime($booking['check_in'])); ?></div>
                                </div>
                            </td>
                            <td>
                                <div class="date-cell">
                                    <div class="date-main"><?php echo date('M j, Y', strtotime($booking['check_out'])); ?></div>
                                    <div class="date-sub"><?php echo date('D', strtotime($booking['check_out'])); ?></div>
                                </div>
                            </td>
                            <td>
                                <div style="font-weight: 600; color: var(--primary);">
                                    <?php echo $booking['guest_count']; ?> person(s)
                                </div>
                                <div style="font-size: 12px; color: var(--gray);">
                                    Room capacity: <?php echo $booking['capacity']; ?>
                                </div>
                            </td>
                            <td>
                                <div class="amount-cell">₱<?php echo number_format($total, 2); ?></div>
                                <div class="nights"><?php echo $nights; ?> night<?php echo $nights > 1 ? 's' : ''; ?></div>
                            </td>
                            <td>
                                <span class="status <?php echo $status_class; ?>">
                                    <?php echo ucfirst($booking['status']); ?>
                                </span>
                            </td>
                            <td>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="no-bookings">
                <i class="fas fa-calendar-times"></i>
                <h3>No Reservations Yet</h3>
                <p>You haven't made any bookings yet. Start planning your perfect stay with us!</p>
                <a href="guest_dashboard.php" class="book-now-btn">
                    <i class="fas fa-bed"></i> Book Your First Stay
                </a>
            </div>
            <?php endif; ?>
        </div>

        <!-- Footer Note -->
        <div class="footer-note">
            <p>Need assistance? <a href="guest_customersupport.php">Contact our support team</a> • Available 24/7</p>
            <p>© <?php echo date('Y'); ?> NAROCAFRA HOTEL. All rights reserved.</p>
        </div>
    </div>

   <script>
    // Filter Bookings
    function filterBookings(status) {
        // Update active filter button
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.classList.remove('active');
        });
        event.target.classList.add('active');
        
        // Filter rows
        const rows = document.querySelectorAll('.booking-row');
        rows.forEach(row => {
            if (status === 'all') {
                row.style.display = '';
            } else {
                const rowStatus = row.getAttribute('data-status');
                row.style.display = rowStatus === status ? '' : 'none';
            }
        });
    }
    
    // Cancel Booking - FIXED VERSION
    function cancelBooking(bookingId, element) {
        // Get the button element
        const btn = element;
        
        if (confirm('⚠️ Are you sure you want to cancel this booking?\n\n• Cancellation fees may apply\n• Refunds may take 5-10 business days\n• This action cannot be undone')) {
            // Show loading
            const originalHTML = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            btn.disabled = true;
            
            // Create form data
            const formData = new FormData();
            formData.append('booking_id', bookingId);
            
            // Send AJAX request to cancel_booking.php
            fetch('cancel_booking.php', {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            })
            .then(response => {
                console.log('Response status:', response.status);
                return response.text().then(text => {
                    console.log('Response text:', text);
                    try {
                        return JSON.parse(text);
                    } catch (e) {
                        console.error('JSON parse error:', e);
                        throw new Error('Invalid JSON response: ' + text);
                    }
                });
            })
            .then(data => {
                console.log('Parsed data:', data);
                if (data.success) {
                    let message = '✅ Booking cancelled successfully!\n';
                    if (data.cancellation_fee > 0) {
                        message += `Cancellation fee: ₱${parseFloat(data.cancellation_fee).toFixed(2)}\n`;
                    }
                    if (data.refund_amount > 0) {
                        message += `Refund amount: ₱${parseFloat(data.refund_amount).toFixed(2)}\n`;
                    }
                    
                    alert(message);
                    
                    // Update the UI
                    updateBookingRow(bookingId, data, btn);
                    
                } else {
                    alert('❌ Error: ' + data.message);
                    btn.innerHTML = originalHTML;
                    btn.disabled = false;
                }
            })
            .catch(error => {
                console.error('Fetch error:', error);
                alert('❌ Error processing request. Please try again or contact support.');
                btn.innerHTML = originalHTML;
                btn.disabled = false;
            });
        }
    }
    
    // Function to update booking row
    function updateBookingRow(bookingId, data, button) {
        const row = button.closest('tr');
        
        if (row) {
            // Update status
            const statusCell = row.querySelector('.status');
            statusCell.textContent = 'Cancelled';
            statusCell.className = 'status cancelled';
            row.setAttribute('data-status', 'cancelled');
            
            // Update button
            button.innerHTML = '<i class="fas fa-ban"></i> Cancelled';
            button.disabled = true;
            button.style.opacity = '0.5';
            button.style.cursor = 'not-allowed';
            
            // Add cancellation fee display if applicable
            if (data.cancellation_fee > 0) {
                const amountCell = row.querySelector('td:nth-child(6)');
                const existingFee = amountCell.querySelector('.cancellation-fee');
                if (!existingFee) {
                    const feeDiv = document.createElement('div');
                    feeDiv.className = 'cancellation-fee';
                    feeDiv.style.cssText = 'font-size: 11px; color: #e74c3c; background: #f8d7da; padding: 2px 8px; border-radius: 10px; margin-top: 5px; display: inline-block;';
                    feeDiv.innerHTML = `<i class="fas fa-exclamation-circle"></i> Fee: ₱${parseFloat(data.cancellation_fee).toFixed(2)}`;
                    amountCell.appendChild(feeDiv);
                }
            }
            
            // Update stats
            updateStats();
        }
    }
    
    // Update statistics
    function updateStats() {
        const cancelledStat = document.querySelector('.stat-card:nth-child(4) .stat-number');
        const confirmedStat = document.querySelector('.stat-card:nth-child(3) .stat-number');
        
        if (cancelledStat) {
            let current = parseInt(cancelledStat.textContent) || 0;
            cancelledStat.textContent = current + 1;
        }
        
        if (confirmedStat) {
            let current = parseInt(confirmedStat.textContent) || 0;
            if (current > 0) {
                confirmedStat.textContent = current - 1;
            }
        }
    }
    
    // Auto-trigger filter on page load if URL has filter parameter
    document.addEventListener('DOMContentLoaded', function() {
        const urlParams = new URLSearchParams(window.location.search);
        const filter = urlParams.get('filter');
        if (filter && ['pending', 'confirmed', 'cancelled', 'completed'].includes(filter)) {
            // Trigger click on corresponding filter button
            const filterBtn = document.querySelector(`.filter-btn[onclick*="${filter}"]`);
            if (filterBtn) {
                filterBtn.click();
            }
        }
        
        // Debug: Check if cancel buttons are working
        console.log('Page loaded. Cancel buttons:', document.querySelectorAll('.btn-cancel').length);
    });
</script>
</body>
</html>
<?php 
// Close database connections
if (isset($stmt)) $stmt->close();
if (isset($stmt2)) $stmt2->close();
$conn->close();
?>