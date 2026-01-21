<?php
// reports.php - WITH GRAPHS FIXED AND EXCEL EXPORT
session_start();
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: index.php");
    exit();
}

include 'db.php';

// Check if Excel export is requested
if (isset($_GET['export_excel'])) {
    // Set Excel headers
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="SAYGO_Hotel_Report_' . date('Y-m-d') . '.csv"');
    
    // Create output stream
    $output = fopen('php://output', 'w');
    
    // Set BOM for UTF-8
    fwrite($output, "\xEF\xBB\xBF");
    
    // Get date range
    $date_from = isset($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-d', strtotime('-30 days'));
    $date_to = isset($_GET['date_to']) ? $_GET['date_to'] : date('Y-m-d');
    
    // Get summary data
    $total_revenue = $conn->query("
        SELECT SUM(total_price) as total 
        FROM reservations 
        WHERE status IN ('confirmed', 'checked_in', 'checked_out')
        AND created_at BETWEEN '$date_from' AND '$date_to 23:59:59'
    ")->fetch_assoc()['total'] ?? 0;
    
    $total_bookings = $conn->query("
        SELECT COUNT(*) as total 
        FROM reservations 
        WHERE created_at BETWEEN '$date_from' AND '$date_to 23:59:59'
        AND status IN ('confirmed', 'checked_in', 'checked_out')
    ")->fetch_assoc()['total'] ?? 0;
    
    $avg_booking_value = $total_bookings > 0 ? $total_revenue / $total_bookings : 0;
    
    // Write report header
    fputcsv($output, ['SAYGO HOTEL - ANALYTICS REPORT']);
    fputcsv($output, ['Generated:', date('F j, Y g:i A')]);
    fputcsv($output, ['Period:', date('F j, Y', strtotime($date_from)) . ' to ' . date('F j, Y', strtotime($date_to))]);
    fputcsv($output, []); // Empty row
    
    // Write summary
    fputcsv($output, ['SUMMARY']);
    fputcsv($output, ['Metric', 'Value']);
    fputcsv($output, ['Total Revenue', '₱' . number_format($total_revenue, 2)]);
    fputcsv($output, ['Total Bookings', $total_bookings]);
    fputcsv($output, ['Average Booking Value', '₱' . number_format($avg_booking_value, 2)]);
    fputcsv($output, []); // Empty row
    
    // Room Type Performance
    $room_occupancy_export = $conn->query("
        SELECT rm.room_type, 
               COUNT(r.id) as bookings,
               AVG(rm.price) as avg_price,
               SUM(r.total_price) as total_revenue
        FROM rooms rm
        LEFT JOIN reservations r ON rm.id = r.room_id 
            AND r.status IN ('confirmed', 'checked_in', 'checked_out')
            AND r.created_at BETWEEN '$date_from' AND '$date_to 23:59:59'
        GROUP BY rm.room_type
        ORDER BY bookings DESC
    ");
    
    fputcsv($output, ['ROOM TYPE PERFORMANCE']);
    fputcsv($output, ['Room Type', 'Bookings', 'Average Price', 'Total Revenue', 'Market Share %']);
    
    if ($room_occupancy_export->num_rows > 0) {
        $room_occupancy_export->data_seek(0);
        $total_revenue_by_type = 0;
        $rooms_data = [];
        while($room = $room_occupancy_export->fetch_assoc()) {
            $rooms_data[] = $room;
            $total_revenue_by_type += $room['total_revenue'];
        }
        
        foreach($rooms_data as $room) {
            $share = $total_revenue_by_type > 0 ? ($room['total_revenue'] / $total_revenue_by_type) * 100 : 0;
            fputcsv($output, [
                ucfirst($room['room_type']),
                $room['bookings'],
                '₱' . number_format($room['avg_price'], 2),
                '₱' . number_format($room['total_revenue'] ?? 0, 2),
                number_format($share, 1) . '%'
            ]);
        }
    }
    fputcsv($output, []); // Empty row
    
    // Booking Status Distribution
    $status_distribution_export = $conn->query("
        SELECT status, COUNT(*) as count
        FROM reservations 
        WHERE created_at BETWEEN '$date_from' AND '$date_to 23:59:59'
        GROUP BY status
    ");
    
    fputcsv($output, ['BOOKING STATUS DISTRIBUTION']);
    fputcsv($output, ['Status', 'Count']);
    
    if ($status_distribution_export->num_rows > 0) {
        $status_distribution_export->data_seek(0);
        while($row = $status_distribution_export->fetch_assoc()) {
            fputcsv($output, [
                ucfirst(str_replace('_', ' ', $row['status'])),
                $row['count']
            ]);
        }
    }
    fputcsv($output, []); // Empty row
    
    // Top Guests
    $top_guests_export = $conn->query("
        SELECT g.name, g.email, 
               COUNT(r.id) as booking_count,
               SUM(r.total_price) as total_spent
        FROM guests g
        LEFT JOIN reservations r ON g.id = r.guest_id
        WHERE r.created_at BETWEEN '$date_from' AND '$date_to 23:59:59'
        AND r.status IN ('confirmed', 'checked_in', 'checked_out')
        GROUP BY g.id
        HAVING total_spent > 0
        ORDER BY total_spent DESC
        LIMIT 10
    ");
    
    fputcsv($output, ['TOP GUESTS BY SPENDING']);
    fputcsv($output, ['Rank', 'Guest Name', 'Email', 'Bookings', 'Total Spent', 'Avg Per Booking', 'Customer Value']);
    
    if ($top_guests_export->num_rows > 0) {
        $counter = 1;
        $top_guests_export->data_seek(0);
        while($guest = $top_guests_export->fetch_assoc()) {
            $avg_per_booking = $guest['booking_count'] > 0 ? $guest['total_spent'] / $guest['booking_count'] : 0;
            
            // Determine customer value
            $customer_value = 'Standard';
            if ($guest['total_spent'] > 1000) {
                $customer_value = 'VIP';
            } elseif ($guest['total_spent'] > 500) {
                $customer_value = 'Regular';
            }
            
            fputcsv($output, [
                $counter,
                $guest['name'],
                $guest['email'],
                $guest['booking_count'],
                '₱' . number_format($guest['total_spent'], 2),
                '₱' . number_format($avg_per_booking, 2),
                $customer_value
            ]);
            $counter++;
        }
    }
    
    // Revenue Trend (last part)
    fputcsv($output, []); // Empty row
    fputcsv($output, ['REVENUE TREND']);
    fputcsv($output, ['Date', 'Revenue']);
    
    $revenue_export = $conn->query("
        SELECT DATE(r.created_at) as date, SUM(r.total_price) as revenue
        FROM reservations r 
        WHERE r.status IN ('confirmed', 'checked_in', 'checked_out') 
        AND r.created_at BETWEEN '$date_from' AND '$date_to 23:59:59'
        GROUP BY DATE(r.created_at)
        ORDER BY date
    ");
    
    if ($revenue_export->num_rows > 0) {
        $revenue_export->data_seek(0);
        while($row = $revenue_export->fetch_assoc()) {
            fputcsv($output, [
                date('M j, Y', strtotime($row['date'])),
                '₱' . number_format($row['revenue'], 2)
            ]);
        }
    }
    
    fclose($output);
    exit();
}

// Set default date range (last 30 days)
$date_from = date('Y-m-d', strtotime('-30 days'));
$date_to = date('Y-m-d');

if (isset($_GET['date_from']) && isset($_GET['date_to'])) {
    $date_from = $_GET['date_from'];
    $date_to = $_GET['date_to'];
}

// Get report data (SAME AS BEFORE)
$revenue_data = $conn->query("
    SELECT DATE(r.created_at) as date, SUM(r.total_price) as revenue
    FROM reservations r 
    WHERE r.status IN ('confirmed', 'checked_in', 'checked_out') 
    AND r.created_at BETWEEN '$date_from' AND '$date_to 23:59:59'
    GROUP BY DATE(r.created_at)
    ORDER BY date
");

$room_occupancy = $conn->query("
    SELECT rm.room_type, 
           COUNT(r.id) as bookings,
           AVG(rm.price) as avg_price,
           SUM(r.total_price) as total_revenue
    FROM rooms rm
    LEFT JOIN reservations r ON rm.id = r.room_id 
        AND r.status IN ('confirmed', 'checked_in', 'checked_out')
        AND r.created_at BETWEEN '$date_from' AND '$date_to 23:59:59'
    GROUP BY rm.room_type
    ORDER BY bookings DESC
");

$total_revenue = $conn->query("
    SELECT SUM(total_price) as total 
    FROM reservations 
    WHERE status IN ('confirmed', 'checked_in', 'checked_out')
    AND created_at BETWEEN '$date_from' AND '$date_to 23:59:59'
")->fetch_assoc()['total'] ?? 0;

$total_bookings = $conn->query("
    SELECT COUNT(*) as total 
    FROM reservations 
    WHERE created_at BETWEEN '$date_from' AND '$date_to 23:59:59'
    AND status IN ('confirmed', 'checked_in', 'checked_out')
")->fetch_assoc()['total'] ?? 0;

$avg_booking_value = $total_bookings > 0 ? $total_revenue / $total_bookings : 0;

// Get booking status distribution
$status_distribution = $conn->query("
    SELECT status, COUNT(*) as count
    FROM reservations 
    WHERE created_at BETWEEN '$date_from' AND '$date_to 23:59:59'
    GROUP BY status
");

// Get top guests by spending
$top_guests = $conn->query("
    SELECT g.name, g.email, 
           COUNT(r.id) as booking_count,
           SUM(r.total_price) as total_spent
    FROM guests g
    LEFT JOIN reservations r ON g.id = r.guest_id
    WHERE r.created_at BETWEEN '$date_from' AND '$date_to 23:59:59'
    AND r.status IN ('confirmed', 'checked_in', 'checked_out')
    GROUP BY g.id
    HAVING total_spent > 0
    ORDER BY total_spent DESC
    LIMIT 10
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics - SAYGO HOTEL</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

        /* Report Cards */
        .report-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .report-card {
            background: white;
            padding: 25px;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            text-align: center;
            transition: transform 0.3s;
        }

        .report-card:hover {
            transform: translateY(-5px);
        }
        
        .report-card .value {
            font-size: 32px;
            font-weight: 700;
            color: var(--primary);
            margin: 10px 0;
        }
        
        .report-card .label {
            color: var(--gray);
            font-size: 14px;
        }

        /* Charts - FIXED: Tinanggal ang position:absolute */
        .charts-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }

        .chart-container {
            background: white;
            padding: 25px;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            height: 400px;
            display: flex;
            flex-direction: column;
        }

        .chart-container h3 {
            margin-bottom: 20px;
            color: var(--primary);
            font-size: 18px;
        }

        /* ITO ANG FIX: Tinanggal ang position:absolute */
        .chart-wrapper {
            flex: 1;
            width: 100%;
            height: 300px; /* Fixed height para visible */
        }

        /* Content Section */
        .content-section {
            background: white;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 25px;
            margin-bottom: 30px;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .section-header h2, .section-header h3 {
            color: var(--primary);
            margin: 0;
        }

        /* Form Controls */
        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark);
            font-size: 14px;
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
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            align-items: end;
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

        /* Table */
        .table-container {
            overflow-x: auto;
            border-radius: var(--radius);
            border: 1px solid #eee;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #f8f9fa;
            padding: 18px;
            text-align: left;
            font-weight: 600;
            color: var(--primary);
            border-bottom: 2px solid #eee;
            font-size: 14px;
        }

        td {
            padding: 18px;
            border-bottom: 1px solid #eee;
            font-size: 14px;
        }

        tr:hover {
            background: #f9f9f9;
        }

        /* Status Badges */
        .status {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }

        .status-pending { background: #fff3cd; color: #856404; }
        .status-confirmed { background: #d4edda; color: #155724; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        .status-checked_in { background: #cce5ff; color: #004085; }
        .status-checked_out { background: #d1ecf1; color: #0c5460; }

        /* Progress Bars */
        .progress-bar {
            width: 100%;
            height: 10px;
            background: #f0f0f0;
            border-radius: 5px;
            overflow: hidden;
            margin: 5px 0;
        }

        .progress-fill {
            height: 100%;
            background: var(--primary);
            border-radius: 5px;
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
            
            .charts-grid {
                grid-template-columns: 1fr;
            }
            
            .top-bar {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
        }

        @media print {
            .sidebar, .top-bar button, .btn {
                display: none !important;
            }
            .main-content {
                margin-left: 0;
                padding: 0;
            }
            .chart-container {
                height: 300px !important;
                break-inside: avoid;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="logo">
                <h2><i class="fas fa-hotel"></i> SAYGO</h2>
                <p>Hotel Management System</p>
            </div>
            
            <ul class="nav-menu">
                <li><a href="admin_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="rooms_management.php"><i class="fas fa-bed"></i> Rooms Management</a></li>
                <li><a href="reservations.php"><i class="fas fa-calendar-check"></i> Reservations</a></li>
                <li><a href="guests.php"><i class="fas fa-users"></i> Guests</a></li>
                <li><a href="reports.php" class="active"><i class="fas fa-chart-bar"></i> Reports</a></li>
                <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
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
                <h1><i class="fas fa-chart-bar"></i> Reports & Analytics</h1>
                <div style="display: flex; gap: 10px;">
                    <!-- PALITAN ANG BUTTON - GAGAWIN NATING DIRECT LINK -->
                    <a href="?export_excel=1&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" 
                       class="btn btn-success">
                        <i class="fas fa-file-excel"></i> Export to Excel
                    </a>
                </div>
            </div>
            
            <!-- Date Range Filter -->
            <div class="content-section">
                <h3>Filter Reports</h3>
                <form method="GET" id="reportFilter">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="date_from">From Date</label>
                            <input type="date" class="form-control" id="date_from" name="date_from" value="<?php echo $date_from; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="date_to">To Date</label>
                            <input type="date" class="form-control" id="date_to" name="date_to" value="<?php echo $date_to; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary" style="width: 100%;">
                                <i class="fas fa-filter"></i> Generate Report
                            </button>
                        </div>
                        
                        <div class="form-group">
                            <button type="button" class="btn" onclick="resetFilters()" style="width: 100%; background: #f8f9fa; color: var(--dark);">
                                <i class="fas fa-redo"></i> Reset to Last 30 Days
                            </button>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Summary Cards -->
            <div class="report-cards">
                <div class="report-card">
                    <div class="label">Total Revenue</div>
                    <div class="value">₱<?php echo number_format($total_revenue, 2); ?></div>
                    <small style="color: var(--gray);">
                        <?php echo date('M j', strtotime($date_from)); ?> - <?php echo date('M j, Y', strtotime($date_to)); ?>
                    </small>
                </div>
                
                <div class="report-card">
                    <div class="label">Total Bookings</div>
                    <div class="value"><?php echo $total_bookings; ?></div>
                    <small style="color: var(--gray);">Confirmed & Completed</small>
                </div>
                
                <div class="report-card">
                    <div class="label">Avg Booking Value</div>
                    <div class="value">₱<?php echo number_format($avg_booking_value, 2); ?></div>
                    <small style="color: var(--gray);">Per booking</small>
                </div>
                
                <div class="report-card">
                    <div class="label">Current Occupancy</div>
                    <div class="value">
                        <?php 
                        $total_rooms = $conn->query("SELECT COUNT(*) as count FROM rooms")->fetch_assoc()['count'];
                        $occupied = $conn->query("
                            SELECT COUNT(DISTINCT r.room_id) as count 
                            FROM reservations r
                            WHERE r.status IN ('checked_in')
                            AND CURDATE() BETWEEN r.check_in AND r.check_out
                        ")->fetch_assoc()['count'] ?? 0;
                        $rate = $total_rooms > 0 ? ($occupied / $total_rooms) * 100 : 0;
                        echo number_format($rate, 1);
                        ?>%
                    </div>
                    <small style="color: var(--gray);"><?php echo $occupied; ?> of <?php echo $total_rooms; ?> rooms</small>
                </div>
            </div>
            
            <!-- Charts Grid - MAGLALABAS NA NGAYON -->
            <div class="charts-grid">
                <!-- Revenue Chart -->
                <div class="chart-container">
                    <h3>Revenue Trend</h3>
                    <div class="chart-wrapper">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>
                
                <!-- Booking Status Chart -->
                <div class="chart-container">
                    <h3>Booking Status Distribution</h3>
                    <div class="chart-wrapper">
                        <canvas id="statusChart"></canvas>
                    </div>
                </div>
            </div>
            
            <!-- Room Performance -->
            <div class="content-section">
                <div class="section-header">
                    <h3>Room Type Performance</h3>
                    <div>
                        <span style="color: var(--gray); font-size: 14px;">
                            <?php echo $room_occupancy->num_rows; ?> room types
                        </span>
                    </div>
                </div>
                
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Room Type</th>
                                <th>Bookings</th>
                                <th>Avg Price</th>
                                <th>Total Revenue</th>
                                <th>Market Share</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($room_occupancy->num_rows > 0): 
                                $room_occupancy->data_seek(0);
                                $total_revenue_by_type = 0;
                                $room_data = [];
                                while($room = $room_occupancy->fetch_assoc()) {
                                    $room_data[] = $room;
                                    $total_revenue_by_type += $room['total_revenue'];
                                }
                                
                                foreach($room_data as $room):
                                    $share = $total_revenue_by_type > 0 ? ($room['total_revenue'] / $total_revenue_by_type) * 100 : 0;
                            ?>
                            <tr>
                                <td style="font-weight: 600;"><?php echo ucfirst($room['room_type']); ?></td>
                                <td><?php echo $room['bookings']; ?></td>
                                <td>₱<?php echo number_format($room['avg_price'], 2); ?></td>
                                <td style="font-weight: 600; color: var(--success);">
                                    ₱<?php echo number_format($room['total_revenue'] ?? 0, 2); ?>
                                </td>
                                <td>
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: <?php echo $share; ?>%;"></div>
                                    </div>
                                    <?php echo number_format($share, 1); ?>%
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; padding: 20px;">No data available</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Top Guests -->
            <div class="content-section">
                <div class="section-header">
                    <h3>Top Guests by Spending</h3>
                    <div>
                        <span style="color: var(--gray); font-size: 14px;">
                            Top 10 customers
                        </span>
                    </div>
                </div>
                
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Guest Name</th>
                                <th>Bookings</th>
                                <th>Total Spent</th>
                                <th>Avg Per Booking</th>
                                <th>Customer Value</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($top_guests->num_rows > 0): 
                                $counter = 1;
                                while($guest = $top_guests->fetch_assoc()):
                                    $avg_per_booking = $guest['booking_count'] > 0 ? $guest['total_spent'] / $guest['booking_count'] : 0;
                            ?>
                            <tr>
                                <td><?php echo $counter; ?>.</td>
                                <td>
                                    <strong><?php echo htmlspecialchars($guest['name']); ?></strong><br>
                                    <small style="color: var(--gray);"><?php echo htmlspecialchars($guest['email']); ?></small>
                                </td>
                                <td><?php echo $guest['booking_count']; ?></td>
                                <td style="font-weight: 600; color: var(--success);">
                                    ₱<?php echo number_format($guest['total_spent'], 2); ?>
                                </td>
                                <td>₱<?php echo number_format($avg_per_booking, 2); ?></td>
                                <td>
                                    <?php if ($guest['total_spent'] > 1000): ?>
                                        <span class="status" style="background: var(--accent); color: var(--primary);">VIP</span>
                                    <?php elseif ($guest['total_spent'] > 500): ?>
                                        <span class="status status-confirmed">Regular</span>
                                    <?php else: ?>
                                        <span class="status" style="background: #6c757d; color: white;">Standard</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php 
                                $counter++;
                                endwhile; 
                            ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; padding: 20px;">No guest data available</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    // Revenue Chart Data - SAME AS BEFORE
    const revenueLabels = [
        <?php 
        $revenue_data->data_seek(0);
        $hasData = false;
        while($row = $revenue_data->fetch_assoc()) {
            echo '"' . date('M j', strtotime($row['date'])) . '",';
            $hasData = true;
        }
        if (!$hasData) {
            echo '"No Data"';
        }
        ?>
    ];
    
    const revenueValues = [
        <?php 
        $revenue_data->data_seek(0);
        $hasData = false;
        while($row = $revenue_data->fetch_assoc()) {
            echo $row['revenue'] . ',';
            $hasData = true;
        }
        if (!$hasData) {
            echo '0';
        }
        ?>
    ];
    
    // Status Chart Data - SAME AS BEFORE
    <?php
    $pending = $confirmed = $cancelled = $checked_in = $checked_out = 0;
    if ($status_distribution->num_rows > 0) {
        $status_distribution->data_seek(0);
        while($row = $status_distribution->fetch_assoc()) {
            switch($row['status']) {
                case 'pending': $pending = $row['count']; break;
                case 'confirmed': $confirmed = $row['count']; break;
                case 'cancelled': $cancelled = $row['count']; break;
                case 'checked_in': $checked_in = $row['count']; break;
                case 'checked_out': $checked_out = $row['count']; break;
            }
        }
    }
    ?>
    
    const statusData = {
        labels: ['Pending', 'Confirmed', 'Cancelled', 'Checked In', 'Checked Out'],
        datasets: [{
            data: [<?php echo "$pending, $confirmed, $cancelled, $checked_in, $checked_out"; ?>],
            backgroundColor: [
                'rgba(255, 193, 7, 0.8)',    // Pending - yellow
                'rgba(39, 174, 96, 0.8)',     // Confirmed - green
                'rgba(231, 76, 60, 0.8)',     // Cancelled - red
                'rgba(52, 152, 219, 0.8)',    // Checked In - blue
                'rgba(155, 89, 182, 0.8)'     // Checked Out - purple
            ],
            borderColor: [
                '#ffc107',
                '#27ae60',
                '#e74c3c',
                '#3498db',
                '#9b59b6'
            ],
            borderWidth: 1
        }]
    };
    
    // Initialize Charts - SAME AS BEFORE
    window.onload = function() {
        // Revenue Chart
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        const revenueChart = new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: revenueLabels,
                datasets: [{
                    label: 'Daily Revenue ($)',
                    data: revenueValues,
                    borderColor: 'rgb(12, 36, 97)',
                    backgroundColor: 'rgba(12, 36, 97, 0.1)',
                    fill: true,
                    tension: 0.4,
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return `$${context.parsed.y.toFixed(2)}`;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '$' + value;
                            }
                        },
                        grid: {
                            drawBorder: false
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
        
        // Status Chart
        const statusCtx = document.getElementById('statusChart').getContext('2d');
        const statusChart = new Chart(statusCtx, {
            type: 'doughnut',
            data: statusData,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right',
                        labels: {
                            padding: 20,
                            usePointStyle: true,
                            font: {
                                size: 12
                            }
                        }
                    }
                },
                cutout: '60%'
            }
        });
    };
    
    function resetFilters() {
        const today = new Date().toISOString().split('T')[0];
        const lastMonth = new Date();
        lastMonth.setDate(lastMonth.getDate() - 30);
        const lastMonthStr = lastMonth.toISOString().split('T')[0];
        
        document.getElementById('date_from').value = lastMonthStr;
        document.getElementById('date_to').value = today;
        document.getElementById('reportFilter').submit();
    }
    
    // Optional: Add confirmation before export
    function exportToExcel() {
        if (confirm('Export report to Excel?\nThis will download a CSV file.')) {
            const date_from = document.getElementById('date_from').value;
            const date_to = document.getElementById('date_to').value;
            window.location.href = '?export_excel=1&date_from=' + date_from + '&date_to=' + date_to;
        }
    }
    </script>
</body>
</html>
<?php 
$conn->close(); 
?>