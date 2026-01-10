<?php
// guests.php
session_start();
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: index.php");
    exit();
}

include 'db.php';

// Handle guest operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_guest'])) {
        $name = $_POST['name'];
        $email = $_POST['email'];
        $phone = $_POST['phone'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        
        // Check if email already exists
        $check_sql = "SELECT id FROM guests WHERE email = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("s", $email);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $error = "Email already exists!";
        } else {
            $sql = "INSERT INTO guests (name, email, phone, password) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssss", $name, $email, $phone, $password);
            
            if ($stmt->execute()) {
                $success = "Guest added successfully!";
            } else {
                $error = "Error adding guest: " . $conn->error;
            }
        }
    }
    
    if (isset($_POST['update_guest'])) {
        $id = $_POST['guest_id'];
        $name = $_POST['name'];
        $email = $_POST['email'];
        $phone = $_POST['phone'];
        
        // Check if email already exists for other guests
        $check_sql = "SELECT id FROM guests WHERE email = ? AND id != ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("si", $email, $id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $error = "Email already exists for another guest!";
        } else {
            $sql = "UPDATE guests SET name = ?, email = ?, phone = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssi", $name, $email, $phone, $id);
            
            if ($stmt->execute()) {
                $success = "Guest updated successfully!";
            } else {
                $error = "Error updating guest: " . $conn->error;
            }
        }
    }
}

// Handle deletion
if (isset($_GET['delete_id'])) {
    $id = $_GET['delete_id'];
    
    // Get guest name for confirmation message
    $guest_sql = "SELECT name FROM guests WHERE id = ?";
    $guest_stmt = $conn->prepare($guest_sql);
    $guest_stmt->bind_param("i", $id);
    $guest_stmt->execute();
    $guest_result = $guest_stmt->get_result();
    $guest = $guest_result->fetch_assoc();
    
    $sql = "DELETE FROM guests WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $success = "Guest '" . htmlspecialchars($guest['name']) . "' deleted successfully!";
    } else {
        $error = "Error deleting guest: " . $conn->error;
    }
}

// Search functionality
$search = isset($_GET['search']) ? $_GET['search'] : '';
$where_clause = "1=1";
$params = [];
$types = "";

if (!empty($search)) {
    $where_clause .= " AND (g.name LIKE ? OR g.email LIKE ? OR g.phone LIKE ?)";
    $search_param = "%$search%";
    $params = array_fill(0, 3, $search_param);
    $types = "sss";
}

// Get all guests with reservation count and total spent
$sql = "
    SELECT g.*, 
           (SELECT COUNT(*) FROM reservations WHERE guest_id = g.id) as reservation_count,
           (SELECT SUM(r.total_price) FROM reservations r WHERE guest_id = g.id AND r.status IN ('confirmed', 'checked_in', 'checked_out')) as total_spent,
           (SELECT COUNT(*) FROM reservations WHERE guest_id = g.id AND status = 'checked_in') as current_stays
    FROM guests g 
    WHERE $where_clause
    ORDER BY g.created_at DESC
";

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$guests = $stmt->get_result();

// Get statistics
$total_guests = $conn->query("SELECT COUNT(*) as count FROM guests")->fetch_assoc()['count'];
$active_guests = $conn->query("SELECT COUNT(DISTINCT guest_id) as count FROM reservations WHERE status = 'checked_in'")->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Guests Management - NAROCAFRA HOTEL</title>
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

        /* Stats Cards */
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
            display: flex;
            align-items: center;
            gap: 15px;
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: white;
        }

        .guests-icon { background: var(--primary); }
        .active-icon { background: var(--success); }
        .booking-icon { background: var(--accent); }

        .stat-info h3 {
            font-size: 14px;
            color: var(--gray);
            margin-bottom: 5px;
        }

        .stat-number {
            font-size: 24px;
            font-weight: 700;
            color: var(--dark);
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
            display: flex;
            gap: 20px;
            align-items: end;
            margin-bottom: 20px;
        }

        .form-group {
            flex: 1;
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

        .section-header h2 {
            color: var(--primary);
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

        /* Status Badges */
        .status {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }

        .status-active { background: #d4edda; color: #155724; }
        .status-inactive { background: #f8f9fa; color: var(--gray); }
        .status-checked-in { background: #cce5ff; color: #004085; }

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

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: white;
            border-radius: var(--radius);
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: var(--shadow);
        }

        .modal-header {
            padding: 20px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h2 {
            color: var(--primary);
            margin: 0;
        }

        .close-modal {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: var(--gray);
        }

        .modal-body {
            padding: 20px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 15px;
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
                flex-direction: column;
            }
            
            .form-row {
                grid-template-columns: 1fr;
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
                <li><a href="guests.php" class="active"><i class="fas fa-users"></i> Guests</a></li>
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
                <h1><i class="fas fa-users"></i> Guests Management</h1>

            </div>
            
            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <!-- Statistics -->
            <div class="stats-grid">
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
                    <div class="stat-icon active-icon">
                        <i class="fas fa-bed"></i>
                    </div>
                    <div class="stat-info">
                        <h3>Currently Staying</h3>
                        <div class="stat-number"><?php echo $active_guests; ?></div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon booking-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-info">
                        <h3>Most Bookings</h3>
                        <div class="stat-number">
                            <?php
                            $most_bookings = $conn->query("
                                SELECT COUNT(*) as count FROM reservations 
                                GROUP BY guest_id 
                                ORDER BY count DESC 
                                LIMIT 1
                            ")->fetch_assoc();
                            echo $most_bookings ? $most_bookings['count'] : 0;
                            ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Filter Section -->
            <div class="filter-section">
                <form method="GET" id="searchForm">
                    <div class="filter-row">
                        <div class="form-group">
                            <label for="search">Search Guests</label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   placeholder="Search by name, email, or phone..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary" style="width: 100%;">
                                <i class="fas fa-search"></i> Search
                            </button>
                        </div>
                        
                        <?php if (!empty($search)): ?>
                        <div class="form-group">
                            <a href="guests.php" class="btn" style="width: 100%; background: #f8f9fa; color: var(--dark); display: block; text-align: center;">
                                <i class="fas fa-times"></i> Clear Search
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
            
            <!-- Guests List -->
            <div class="content-section">
                <div class="section-header">
                    <h2>All Guests</h2>
                    <div>
                        <span style="color: var(--gray); font-size: 14px;">
                            Showing <?php echo $guests->num_rows; ?> guest(s)
                        </span>
                    </div>
                </div>
                
                <div class="table-container">
                    <table id="guestsTable">
                        <thead>
                            <tr>
                                <th>Guest ID</th>
                                <th>Guest Details</th>
                                <th>Contact Info</th>
                                <th>Reservations</th>
                                <th>Total Spent</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($guests->num_rows > 0): ?>
                                <?php while($guest = $guests->fetch_assoc()): 
                                    $status_class = $guest['current_stays'] > 0 ? 'status-checked-in' : 'status-inactive';
                                    $status_text = $guest['current_stays'] > 0 ? 'Checked In' : 'Inactive';
                                ?>
                                <tr>
                                    <td style="font-weight: 600; color: var(--primary);">
                                        #<?php echo str_pad($guest['id'], 5, '0', STR_PAD_LEFT); ?>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($guest['name']); ?></strong><br>
                                        <small style="color: var(--gray);">
                                            <i class="fas fa-calendar-alt"></i> 
                                            Joined: <?php echo date('M j, Y', strtotime($guest['created_at'])); ?>
                                        </small>
                                    </td>
                                    <td>
                                        <div style="margin-bottom: 5px;">
                                            <i class="fas fa-envelope" style="color: var(--accent); margin-right: 5px;"></i>
                                            <?php echo htmlspecialchars($guest['email']); ?>
                                        </div>
                                        <div>
                                            <i class="fas fa-phone" style="color: var(--success); margin-right: 5px;"></i>
                                            <?php echo htmlspecialchars($guest['phone']); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div style="text-align: center;">
                                            <div style="font-size: 20px; font-weight: 700; color: var(--primary);">
                                                <?php echo $guest['reservation_count']; ?>
                                            </div>
                                            <small style="color: var(--gray);">bookings</small>
                                        </div>
                                    </td>
                                    <td>
                                        <div style="font-weight: 700; color: var(--success);">
                                            $<?php echo number_format($guest['total_spent'] ?? 0, 2); ?>
                                        </div>
                                        <?php if ($guest['reservation_count'] > 0): ?>
                                            <small style="color: var(--gray);">
                                                Avg: $<?php echo number_format(($guest['total_spent'] ?? 0) / $guest['reservation_count'], 2); ?>
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="status <?php echo $status_class; ?>">
                                            <?php echo $status_text; ?>
                                        </span>
                                        <?php if ($guest['current_stays'] > 0): ?>
                                            <br>
                                            <small style="color: var(--secondary);">
                                                <?php echo $guest['current_stays']; ?> active stay(s)
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 5px;">
                                            <button class="action-btn view-btn" onclick="viewGuest(<?php echo $guest['id']; ?>)" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="action-btn delete-btn" onclick="confirmDelete(<?php echo $guest['id']; ?>, '<?php echo addslashes($guest['name']); ?>')" title="Delete Guest">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" style="text-align: center; padding: 40px;">
                                        <i class="fas fa-user-slash" style="font-size: 48px; color: #ddd; margin-bottom: 15px;"></i>
                                        <h3 style="color: var(--gray); margin-bottom: 10px;">
                                            <?php echo empty($search) ? 'No guests found' : 'No guests match your search'; ?>
                                        </h3>
                                        <?php if (!empty($search)): ?>
                                            <p style="color: var(--gray); margin-bottom: 20px;">
                                                Try a different search term or <a href="guests.php" style="color: var(--accent);">view all guests</a>
                                            </p>
                                        <?php else: ?>
                                            <p style="color: var(--gray); margin-bottom: 20px;">
                                                Add your first guest to get started
                                            </p>
                                        <?php endif; ?>
                                        <button class="btn" onclick="openAddGuestModal()">
                                            <i class="fas fa-user-plus"></i> Add New Guest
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
    
    <!-- Add Guest Modal -->
    <div id="addGuestModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-user-plus"></i> Add New Guest</h2>
                <button class="close-modal" onclick="closeAddGuestModal()">&times;</button>
            </div>
            
            <div class="modal-body">
                <form method="POST" id="addGuestForm">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="name">Full Name *</label>
                            <input type="text" class="form-control" id="name" name="name" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email Address *</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="phone">Phone Number *</label>
                            <input type="tel" class="form-control" id="phone" name="phone" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="password">Password *</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                            <small style="color: var(--gray);">For guest login purposes</small>
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 10px; margin-top: 20px;">
                        <button type="submit" class="btn btn-primary" name="add_guest">
                            <i class="fas fa-save"></i> Save Guest
                        </button>
                        <button type="button" class="btn" onclick="closeAddGuestModal()" style="background: #f8f9fa; color: var(--dark);">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit Guest Modal -->
    <div id="editGuestModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-user-edit"></i> Edit Guest</h2>
                <button class="close-modal" onclick="closeEditGuestModal()">&times;</button>
            </div>
            
            <div class="modal-body">
                <form method="POST" id="editGuestForm">
                    <input type="hidden" id="edit_guest_id" name="guest_id">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="edit_name">Full Name *</label>
                            <input type="text" class="form-control" id="edit_name" name="name" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="edit_email">Email Address *</label>
                            <input type="email" class="form-control" id="edit_email" name="email" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="edit_phone">Phone Number *</label>
                            <input type="tel" class="form-control" id="edit_phone" name="phone" required>
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 10px; margin-top: 20px;">
                        <button type="submit" class="btn btn-primary" name="update_guest">
                            <i class="fas fa-save"></i> Update Guest
                        </button>
                        <button type="button" class="btn" onclick="closeEditGuestModal()" style="background: #f8f9fa; color: var(--dark);">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
    // Modal functions
    function openAddGuestModal() {
        document.getElementById('addGuestModal').style.display = 'flex';
        document.getElementById('name').focus();
    }
    
    function closeAddGuestModal() {
        document.getElementById('addGuestModal').style.display = 'none';
        document.getElementById('addGuestForm').reset();
    }
    
    function openEditGuestModal(id, name, email, phone) {
        document.getElementById('edit_guest_id').value = id;
        document.getElementById('edit_name').value = name;
        document.getElementById('edit_email').value = email;
        document.getElementById('edit_phone').value = phone;
        document.getElementById('editGuestModal').style.display = 'flex';
        document.getElementById('edit_name').focus();
    }
    
    function closeEditGuestModal() {
        document.getElementById('editGuestModal').style.display = 'none';
        document.getElementById('editGuestForm').reset();
    }
    
    function viewGuest(id) {
        window.open('guest_details.php?id=' + id, '_blank');
    }
    
    function confirmDelete(id, name) {
        if (confirm('Are you sure you want to delete guest "' + name + '"?\n\n⚠️ This will permanently delete:\n• All their reservations\n• All their booking history\n• All payment records\n\nThis action cannot be undone.')) {
            window.location.href = 'guests.php?delete_id=' + id;
        }
    }
    
    // Close modal when clicking outside
    window.onclick = function(event) {
        if (event.target.classList.contains('modal')) {
            closeAddGuestModal();
            closeEditGuestModal();
        }
    }
    
    // Escape key closes modal
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            closeAddGuestModal();
            closeEditGuestModal();
        }
    });
    </script>
</body>
</html>
<?php 
$guests->close();
$stmt->close();
$conn->close(); 
?>