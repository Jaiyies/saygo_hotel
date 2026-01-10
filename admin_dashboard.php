<?php
// admin_dashboard.php
session_start();
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// Check if username is set in session
if (!isset($_SESSION['username'])) {
    $_SESSION['username'] = 'Administrator'; // Default value
}

include 'db.php';

// Get statistics
$total_rooms = $conn->query("SELECT COUNT(*) as count FROM rooms")->fetch_assoc()['count'];
$total_reservations = $conn->query("SELECT COUNT(*) as count FROM reservations")->fetch_assoc()['count'];
$total_guests = $conn->query("SELECT COUNT(*) as count FROM guests")->fetch_assoc()['count'];
$pending_reservations = $conn->query("SELECT COUNT(*) as count FROM reservations WHERE status = 'pending'")->fetch_assoc()['count'];

// Get recent reservations
$recent_reservations = $conn->query("
    SELECT r.*, g.name as guest_name, rm.room_name 
    FROM reservations r 
    JOIN guests g ON r.guest_id = g.id 
    JOIN rooms rm ON r.room_id = rm.id 
    ORDER BY r.created_at DESC LIMIT 5
");

// Get recent guests
$recent_guests = $conn->query("
    SELECT g.*, 
           (SELECT COUNT(*) FROM reservations WHERE guest_id = g.id) as reservation_count
    FROM guests g 
    ORDER BY g.created_at DESC LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - NAROCAFRA HOTEL</title>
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

        .user-info .username {
            font-weight: 600;
            color: var(--accent);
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

        .date-time {
            color: var(--gray);
            font-size: 14px;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            display: flex;
            align-items: center;
            gap: 20px;
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }

        .rooms-icon { background: var(--primary); }
        .reservations-icon { background: var(--success); }
        .guests-icon { background: var(--accent); }
        .pending-icon { background: var(--danger); }

        .stat-info h3 {
            font-size: 14px;
            color: var(--gray);
            margin-bottom: 5px;
        }

        .stat-number {
            font-size: 28px;
            font-weight: 700;
            color: var(--dark);
        }

        /* Tables */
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

        .section-header h2 {
            color: var(--primary);
        }

        .btn {
            background: var(--accent);
            color: var(--primary);
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            text-decoration: none;
            transition: all 0.3s;
        }

        .btn:hover {
            background: #e5a82b;
        }

        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #f8f9fa;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: var(--primary);
            border-bottom: 2px solid #eee;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #eee;
        }

        .status {
            padding: 5px 10px;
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

        .action-btn {
            padding: 5px 10px;
            margin-right: 5px;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            font-size: 12px;
            transition: all 0.3s;
        }

        .view-btn { background: #3498db; color: white; }
        .view-btn:hover { background: #2980b9; }
        .edit-btn { background: var(--accent); color: var(--primary); }
        .edit-btn:hover { background: #e5a82b; }
        .delete-btn { background: var(--danger); color: white; }
        .delete-btn:hover { background: #c0392b; }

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
            
            .nav-menu {
                display: flex;
                flex-wrap: wrap;
            }
            
            .nav-menu li {
                flex: 1;
                min-width: 120px;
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
                <li><a href="admin_dashboard.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="rooms_management.php"><i class="fas fa-bed"></i> Rooms Management</a></li>
                <li><a href="reservations.php"><i class="fas fa-calendar-check"></i> Reservations</a></li>
                <li><a href="guests.php"><i class="fas fa-users"></i> Guests</a></li>
                <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
                <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
            </ul>
            
            <div class="user-info">
                <p><strong>Logged in as:</strong></p>
                <p class="username"><?php echo htmlspecialchars($_SESSION['username']); ?> (Admin)</p>
                <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <div class="top-bar">
                <h1>Admin Dashboard</h1>
                <div class="date-time">
                    <?php echo date('F j, Y'); ?> | <?php echo date('h:i A'); ?>
                </div>
            </div>
            
            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon rooms-icon">
                        <i class="fas fa-bed"></i>
                    </div>
                    <div class="stat-info">
                        <h3>Total Rooms</h3>
                        <div class="stat-number"><?php echo $total_rooms; ?></div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon reservations-icon">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <div class="stat-info">
                        <h3>Total Reservations</h3>
                        <div class="stat-number"><?php echo $total_reservations; ?></div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon guests-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-info">
                        <h3>Total Guests</h3>
                        <div class="stat-number"><?php echo $total_guests; ?></div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon pending-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-info">
                        <h3>Pending Reservations</h3>
                        <div class="stat-number"><?php echo $pending_reservations; ?></div>
                    </div>
                </div>
            </div>
            
            <!-- Recent Reservations -->
            <div class="content-section">
                <div class="section-header">
                    <h2>Recent Reservations</h2>
                    <a href="reservations.php" class="btn"><i class="fas fa-eye"></i> View All</a>
                </div>
                
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Reservation ID</th>
                                <th>Guest Name</th>
                                <th>Room</th>
                                <th>Check-in</th>
                                <th>Check-out</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($recent_reservations->num_rows > 0): ?>
                                <?php while($row = $recent_reservations->fetch_assoc()): ?>
                                    <?php
                                    $status_class = '';
                                    switch($row['status']) {
                                        case 'confirmed': $status_class = 'status-confirmed'; break;
                                        case 'cancelled': $status_class = 'status-cancelled'; break;
                                        case 'checked_in': $status_class = 'status-checked_in'; break;
                                        case 'checked_out': $status_class = 'status-checked_out'; break;
                                        default: $status_class = 'status-pending';
                                    }
                                    ?>
                                    <tr>
                                        <td>#<?php echo str_pad($row['id'], 5, '0', STR_PAD_LEFT); ?></td>
                                        <td><?php echo htmlspecialchars($row['guest_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['room_name']); ?></td>
                                        <td><?php echo date('M j, Y', strtotime($row['check_in'])); ?></td>
                                        <td><?php echo date('M j, Y', strtotime($row['check_out'])); ?></td>
                                        <td><span class="status <?php echo $status_class; ?>"><?php echo ucfirst($row['status']); ?></span></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" style="text-align: center; padding: 20px;">No reservations found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Recent Guests -->
            <div class="content-section">
                <div class="section-header">
                    <h2>Recent Guests</h2>
                </div>
                
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Reservations</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($recent_guests->num_rows > 0): ?>
                                <?php while($row = $recent_guests->fetch_assoc()): ?>
                                    <tr>
                                        <td>#<?php echo str_pad($row['id'], 5, '0', STR_PAD_LEFT); ?></td>
                                        <td><?php echo htmlspecialchars($row['name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['email']); ?></td>
                                        <td><?php echo htmlspecialchars($row['phone']); ?></td>
                                        <td><?php echo $row['reservation_count']; ?> bookings</td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; padding: 20px;">No guests found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    // JavaScript functions for admin dashboard
    function viewReservation(id) {
        window.location.href = 'view_reservation.php?id=' + id;
    }
    
    function editReservation(id) {
        window.location.href = 'edit_reservation.php?id=' + id;
    }
    
    function viewGuest(id) {
        window.location.href = 'view_guest.php?id=' + id;
    }
    
    function editGuest(id) {
        window.location.href = 'edit_guest.php?id=' + id;
    }
    
    // Auto-refresh dashboard every 30 seconds
    setInterval(() => {
        // Refresh page
        location.reload();
    }, 30000);
    </script>
</body>
</html>
<?php $conn->close(); ?>