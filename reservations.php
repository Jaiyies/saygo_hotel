<?php
// reservations.php
session_start();
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: index.php");
    exit();
}

include 'db.php';

// Handle status updates
if (isset($_POST['update_status'])) {
    $id = $_POST['reservation_id'];
    $status = $_POST['status'];
    
    $sql = "UPDATE reservations SET status = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $status, $id);
    
    if ($stmt->execute()) {
        $success = "Reservation status updated successfully!";
    } else {
        $error = "Error updating status: " . $conn->error;
    }
}

// Handle deletion
if (isset($_GET['delete_id'])) {
    $id = $_GET['delete_id'];
    $sql = "DELETE FROM reservations WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $success = "Reservation deleted successfully!";
    } else {
        $error = "Error deleting reservation: " . $conn->error;
    }
}

// Build filter query
$where_clause = "1=1";
$params = [];

if (isset($_GET['status']) && !empty($_GET['status'])) {
    $where_clause .= " AND r.status = ?";
    $params[] = $_GET['status'];
}

if (isset($_GET['date_from']) && !empty($_GET['date_from'])) {
    $where_clause .= " AND r.check_in >= ?";
    $params[] = $_GET['date_from'];
}

if (isset($_GET['date_to']) && !empty($_GET['date_to'])) {
    $where_clause .= " AND r.check_out <= ?";
    $params[] = $_GET['date_to'];
}

// Get all reservations with filters
$sql = "
    SELECT r.*, g.name as guest_name, g.email, g.phone, 
           rm.room_name, rm.room_type, rm.price
    FROM reservations r 
    JOIN guests g ON r.guest_id = g.id 
    JOIN rooms rm ON r.room_id = rm.id 
    WHERE $where_clause
    ORDER BY r.created_at DESC
";

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $types = str_repeat('s', count($params));
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$reservations = $stmt->get_result();

// Get status counts for statistics
$status_counts = [];
$statuses = ['pending', 'confirmed', 'checked_in', 'checked_out', 'cancelled'];
foreach ($statuses as $status) {
    $count_sql = "SELECT COUNT(*) as count FROM reservations WHERE status = ?";
    $count_stmt = $conn->prepare($count_sql);
    $count_stmt->bind_param("s", $status);
    $count_stmt->execute();
    $result = $count_stmt->get_result()->fetch_assoc();
    $status_counts[$status] = $result['count'];
}

// Preserve filter values
$filter_status = isset($_GET['status']) ? $_GET['status'] : '';
$filter_date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$filter_date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservations - NAROCAFRA HOTEL</title>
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

        /* Sidebar - Same as admin_dashboard.php */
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

        /* Filter Section */
        .filter-section {
            background: white;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 25px;
            margin-bottom: 30px;
        }

        .filter-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            align-items: end;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 0;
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

        /* Stats Badges */
        .stats-small {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .stat-badge {
            background: white;
            padding: 10px 20px;
            border-radius: var(--radius);
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
            border: 1px solid #eee;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }

        .pending-badge { 
            border-left: 4px solid #ffc107;
            color: #856404;
        }
        
        .confirmed-badge { 
            border-left: 4px solid var(--success);
            color: #155724;
        }
        
        .cancelled-badge { 
            border-left: 4px solid var(--danger);
            color: #721c24;
        }
        
        .checked-in-badge { 
            border-left: 4px solid var(--secondary);
            color: var(--secondary);
        }
        
        .checked-out-badge { 
            border-left: 4px solid #9b59b6;
            color: #9b59b6;
        }

        /* Content Section */
        .content-section {
            background: white;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 25px;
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

        /* Status Select */
        .status-select {
            padding: 8px 12px;
            border-radius: var(--radius);
            border: 1px solid #ddd;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s;
            background: white;
        }

        .status-select:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(246, 185, 59, 0.1);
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

        /* Action Buttons */
        .action-btn {
            padding: 8px 12px;
            margin-right: 5px;
            border: none;
            border-radius: var(--radius);
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
        }

        .view-btn { 
            background: var(--secondary); 
            color: white;
        }
        .view-btn:hover { 
            background: #1a2980; 
        }
        
        .edit-btn { 
            background: var(--accent); 
            color: var(--primary); 
        }
        .edit-btn:hover { 
            background: #e5a82b; 
        }
        
        .delete-btn { 
            background: var(--danger); 
            color: white; 
        }
        .delete-btn:hover { 
            background: #c0392b; 
        }

        /* Total Price */
        .total-price {
            font-weight: 700;
            color: var(--primary);
            font-size: 16px;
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
            
            .filter-row {
                grid-template-columns: 1fr;
            }
            
            .stats-small {
                flex-direction: column;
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
                <li><a href="reservations.php" class="active"><i class="fas fa-calendar-check"></i> Reservations</a></li>
                <li><a href="guests.php"><i class="fas fa-users"></i> Guests</a></li>
                <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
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
                <h1><i class="fas fa-calendar-check"></i> Reservations Management</h1>
            </div>
            
            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <!-- Filters -->
            <div class="filter-section">
                <form method="GET" id="filterForm">
                    <div class="filter-row">
                        <div class="form-group">
                            <label for="status_filter">Status</label>
                            <select class="form-control" id="status_filter" name="status">
                                <option value="">All Status</option>
                                <option value="pending" <?php echo $filter_status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="confirmed" <?php echo $filter_status == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                <option value="cancelled" <?php echo $filter_status == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                <option value="checked_in" <?php echo $filter_status == 'checked_in' ? 'selected' : ''; ?>>Checked In</option>
                                <option value="checked_out" <?php echo $filter_status == 'checked_out' ? 'selected' : ''; ?>>Checked Out</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="date_from">Check-in From</label>
                            <input type="date" class="form-control" id="date_from" name="date_from" value="<?php echo $filter_date_from; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="date_to">Check-out To</label>
                            <input type="date" class="form-control" id="date_to" name="date_to" value="<?php echo $filter_date_to; ?>">
                        </div>
                        
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary" style="width: 100%;">
                                <i class="fas fa-filter"></i> Apply Filters
                            </button>
                        </div>
                        
                        <div class="form-group">
                            <button type="button" class="btn" onclick="clearFilters()" style="width: 100%; background: #f8f9fa; color: var(--dark);">
                                <i class="fas fa-times"></i> Clear Filters
                            </button>
                        </div>
                    </div>
                </form>
                
                <div class="stats-small">
                    <div class="stat-badge pending-badge">
                        <i class="fas fa-clock"></i> Pending: <?php echo $status_counts['pending']; ?>
                    </div>
                    <div class="stat-badge confirmed-badge">
                        <i class="fas fa-check-circle"></i> Confirmed: <?php echo $status_counts['confirmed']; ?>
                    </div>
                    <div class="stat-badge checked-in-badge">
                        <i class="fas fa-sign-in-alt"></i> Checked In: <?php echo $status_counts['checked_in']; ?>
                    </div>
                    <div class="stat-badge checked-out-badge">
                        <i class="fas fa-sign-out-alt"></i> Checked Out: <?php echo $status_counts['checked_out']; ?>
                    </div>
                    <div class="stat-badge cancelled-badge">
                        <i class="fas fa-times-circle"></i> Cancelled: <?php echo $status_counts['cancelled']; ?>
                    </div>
                </div>
            </div>
            
            <!-- Reservations List -->
            <div class="content-section">
                <div class="table-container">
                    <table id="reservationsTable">
                        <thead>
                            <tr>
                                <th>Reservation ID</th>
                                <th>Guest</th>
                                <th>Room</th>
                                <th>Dates</th>
                                <th>Guests</th>
                                <th>Nights</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($reservations->num_rows > 0): ?>
                                <?php while($res = $reservations->fetch_assoc()): 
                                    $check_in = new DateTime($res['check_in']);
                                    $check_out = new DateTime($res['check_out']);
                                    $nights = $check_in->diff($check_out)->days;
                                    $total = $nights * $res['price'];
                                    
                                    // Format dates
                                    $check_in_formatted = date('M j, Y', strtotime($res['check_in']));
                                    $check_out_formatted = date('M j, Y', strtotime($res['check_out']));
                                    
                                    // Status class for display
                                    $status_class = 'status-' . $res['status'];
                                ?>
                                <tr>
                                    <td>#<?php echo str_pad($res['id'], 5, '0', STR_PAD_LEFT); ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($res['guest_name']); ?></strong><br>
                                        <small style="color: var(--gray);"><?php echo htmlspecialchars($res['email']); ?></small><br>
                                        <small style="color: var(--gray);"><?php echo htmlspecialchars($res['phone']); ?></small>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($res['room_name']); ?></strong><br>
                                        <small style="color: var(--gray);"><?php echo ucfirst($res['room_type']); ?></small>
                                    </td>
                                    <td>
                                        <div style="margin-bottom: 5px;">
                                            <i class="fas fa-sign-in-alt" style="color: var(--success); margin-right: 5px;"></i>
                                            <?php echo $check_in_formatted; ?>
                                        </div>
                                        <div>
                                            <i class="fas fa-sign-out-alt" style="color: var(--danger); margin-right: 5px;"></i>
                                            <?php echo $check_out_formatted; ?>
                                        </div>
                                    </td>
                                    <td style="text-align: center;">
                                        <span style="font-weight: 600;"><?php echo $res['guest_count']; ?></span>
                                    </td>
                                    <td style="text-align: center;">
                                        <span style="font-weight: 600;"><?php echo $nights; ?></span>
                                    </td>
                                    <td class="total-price">₱<?php echo number_format($total, 2); ?></td>
                                    <td>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="reservation_id" value="<?php echo $res['id']; ?>">
                                            <select class="status-select" name="status" onchange="this.form.submit()">
                                                <option value="pending" <?php echo $res['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                <option value="confirmed" <?php echo $res['status'] == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                                <option value="cancelled" <?php echo $res['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                                <option value="checked_in" <?php echo $res['status'] == 'checked_in' ? 'selected' : ''; ?>>Checked In</option>
                                                <option value="checked_out" <?php echo $res['status'] == 'checked_out' ? 'selected' : ''; ?>>Checked Out</option>
                                            </select>
                                            <input type="hidden" name="update_status" value="1">
                                        </form>
                                        <div style="margin-top: 5px;">
                                            <span class="status <?php echo $status_class; ?>">
                                                <?php echo ucfirst($res['status']); ?>
                                            </span>
                                        </div>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 5px;">
                                            <button class="action-btn view-btn" onclick="viewReservation(<?php echo $res['id']; ?>)" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="action-btn delete-btn" onclick="confirmDelete(<?php echo $res['id']; ?>)" title="Delete Reservation">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" style="text-align: center; padding: 40px;">
                                        <i class="fas fa-calendar-times" style="font-size: 48px; color: #ddd; margin-bottom: 15px;"></i>
                                        <h3 style="color: var(--gray); margin-bottom: 10px;">No reservations found</h3>
                                        <p style="color: var(--gray); margin-bottom: 20px;">Try adjusting your filters or add a new reservation.</p>
                                        <button class="btn" onclick="openAddReservationModal()">
                                            <i class="fas fa-plus"></i> Add New Reservation
                                        </button>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    function openAddReservationModal() {
        window.location.href = 'add_reservation.php';
    }
    
    function viewReservation(id) {
        window.open('reservation_details.php?id=' + id, '_blank');
    }
    
    function editReservation(id) {
        window.location.href = 'edit_reservation.php?id=' + id;
    }
    
    function confirmDelete(id) {
        if (confirm('Are you sure you want to delete this reservation?\nThis action cannot be undone.')) {
            window.location.href = 'reservations.php?delete_id=' + id;
        }
    }
    
    function clearFilters() {
        document.getElementById('status_filter').value = '';
        document.getElementById('date_from').value = '';
        document.getElementById('date_to').value = '';
        document.getElementById('filterForm').submit();
    }
    
    // Initialize date inputs with default values if empty
    window.onload = function() {
        const today = new Date().toISOString().split('T')[0];
        const dateFrom = document.getElementById('date_from');
        const dateTo = document.getElementById('date_to');
        
        if (!dateFrom.value) {
            // Set to first day of current month
            const firstDay = new Date();
            firstDay.setDate(1);
            dateFrom.value = firstDay.toISOString().split('T')[0];
        }
        
        if (!dateTo.value) {
            // Set to last day of next month
            const lastDay = new Date();
            lastDay.setMonth(lastDay.getMonth() + 2);
            lastDay.setDate(0);
            dateTo.value = lastDay.toISOString().split('T')[0];
        }
    };
    </script>
</body>
</html>
<?php 
$reservations->close();
$stmt->close();
$conn->close(); 
?>