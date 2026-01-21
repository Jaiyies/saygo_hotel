<?php
// guest_mybookings.php - FIXED VERSION WITH ERROR CHECKING
session_start();
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'guest') {
    header("Location: index.php");
    exit();
}

include 'db.php';

$guest_id = $_SESSION['user_id'];

// Get guest details - WITH ERROR CHECKING
$guest_sql = "SELECT * FROM guests WHERE id = ?";
$stmt = $conn->prepare($guest_sql);
if (!$stmt) {
    die("SQL Error in guest query: " . $conn->error);
}
$stmt->bind_param("i", $guest_id);
$stmt->execute();
$guest_result = $stmt->get_result();
$guest = $guest_result->fetch_assoc();

// Get all guest reservations - SIMPLE QUERY WITHOUT MISSING COLUMNS
$reservations_sql = "SELECT r.*, rm.room_name, rm.room_type, rm.price 
                     FROM reservations r 
                     JOIN rooms rm ON r.room_id = rm.id 
                     WHERE r.guest_id = ? 
                     ORDER BY r.check_in DESC";

$stmt2 = $conn->prepare($reservations_sql);
if (!$stmt2) {
    die("SQL Error in reservations query: " . $conn->error);
}
$stmt2->bind_param("i", $guest_id);
$stmt2->execute();
$reservations_result = $stmt2->get_result();

// Count reservations
$total_bookings = $reservations_result->num_rows;

// Count by status
$reservations_result->data_seek(0);
$pending_count = $confirmed_count = $cancelled_count = $checked_in_count = $checked_out_count = 0;
while($row = $reservations_result->fetch_assoc()) {
    $status = strtolower($row['status']);
    switch($status) {
        case 'pending': $pending_count++; break;
        case 'confirmed': $confirmed_count++; break;
        case 'cancelled': $cancelled_count++; break;
        case 'checked_in': $checked_in_count++; break;
        case 'checked_out': $checked_out_count++; break;
    }
}
$reservations_result->data_seek(0);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - SAYGO HOTEL</title>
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
        .checked_in { 
            background: linear-gradient(135deg, #cce5ff, #b3d7ff); 
            color: #004085; 
            border: 1px solid #b3d7ff;
        }
        .checked_out { 
            background: linear-gradient(135deg, #d1ecf1, #bee5eb); 
            color: #0c5460; 
            border: 1px solid #bee5eb;
        }

        /* Action Buttons */
        .action-btns {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .action-btn {
            padding: 8px 15px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            transition: all 0.3s;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }

        .btn-view {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
        }

        .btn-view:hover {
            background: linear-gradient(135deg, var(--secondary), var(--primary));
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(12, 36, 97, 0.3);
        }

        .btn-cancel {
            background: linear-gradient(135deg, var(--danger), #c0392b);
            color: white;
        }

        .btn-cancel:hover {
            background: linear-gradient(135deg, #c0392b, var(--danger));
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(231, 76, 60, 0.3);
        }

        .btn-pay {
            background: linear-gradient(135deg, var(--success), #219653);
            color: white;
        }

        .btn-pay:hover {
            background: linear-gradient(135deg, #219653, var(--success));
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(39, 174, 96, 0.3);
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
                <a href="guest_dashboard.php" class="btn btn-outline">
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
                <button class="filter-btn" onclick="filterBookings('checked_in')">
                    <i class="fas fa-sign-in-alt"></i> Checked In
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
                            // Calculate nights and total
                            $check_in = new DateTime($booking['check_in']);
                            $check_out = new DateTime($booking['check_out']);
                            $nights = $check_in->diff($check_out)->days;
                            $total = $nights * $booking['price'];
                            
                            $status_class = strtolower($booking['status']);
                            
                            // Determine which actions to show
                            $show_cancel = ($status_class === 'pending' || $status_class === 'confirmed');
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
                                    <i class="fas fa-money-bill-wave"></i> ₱<?php echo number_format($booking['price'], 2); ?>/night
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
                                <div class="action-btns">
                                    <a href="guest_viewbooking.php?id=<?php echo $booking['id']; ?>" class="action-btn btn-view">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                    <?php if ($show_cancel): ?>
                                    <button class="action-btn btn-cancel" onclick="cancelBooking(<?php echo $booking['id']; ?>, this)">
                                        <i class="fas fa-times"></i> Cancel
                                    </button>
                                    <?php endif; ?>
                                </div>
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
            <p>© <?php echo date('Y'); ?> SAYGO HOTEL. All rights reserved.</p>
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
    
    // Cancel Booking - SIMPLE VERSION
    function cancelBooking(bookingId, element) {
        if (confirm('Are you sure you want to cancel this booking?\n\nThis action cannot be undone.')) {
            // Show loading
            const btn = element;
            const originalHTML = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            btn.disabled = true;
            
            // Redirect to cancellation page
            window.location.href = 'guest_cancellooking.php?id=' + bookingId;
        }
    }
    
    // Auto-trigger filter on page load
    document.addEventListener('DOMContentLoaded', function() {
        const urlParams = new URLSearchParams(window.location.search);
        const filter = urlParams.get('filter');
        if (filter && ['pending', 'confirmed', 'cancelled', 'checked_in'].includes(filter)) {
            const filterBtn = document.querySelector(`.filter-btn[onclick*="${filter}"]`);
            if (filterBtn) {
                filterBtn.click();
            }
        }
    });
    </script>
</body>
</html>
<?php 
// Close database connections
$stmt->close();
$stmt2->close();
$conn->close();
?>