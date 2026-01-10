<?php
// rooms_management.php
session_start();
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: index.php");
    exit();
}

include 'db.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_room'])) {
        $room_name = $_POST['room_name'];
        $room_type = $_POST['room_type'];
        $price = $_POST['price'];
        $capacity = $_POST['capacity'];
        $description = $_POST['description'];
        $amenities = $_POST['amenities'] ?? '';
        // Remove status from form as it's not in your database schema
        
        // Handle image upload
        $image = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $target_dir = "uploads/rooms/";
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            
            $file_extension = pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION);
            $unique_name = uniqid() . '_' . time() . '.' . $file_extension;
            $target_file = $target_dir . $unique_name;
            
            // Check if image file is actual image
            $check = getimagesize($_FILES["image"]["tmp_name"]);
            if ($check !== false) {
                // Move uploaded file
                if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
                    $image = $target_file;
                }
            }
        }
        
        // Remove status from SQL as it's not in your database schema
        $sql = "INSERT INTO rooms (room_name, room_type, price, capacity, description, amenities, image) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssdisss", $room_name, $room_type, $price, $capacity, $description, $amenities, $image);
        
        if ($stmt->execute()) {
            $success = "Room added successfully!";
        } else {
            $error = "Error adding room: " . $conn->error;
        }
    }
    
    if (isset($_POST['update_room'])) {
        $id = $_POST['room_id'];
        $room_name = $_POST['room_name'];
        $room_type = $_POST['room_type'];
        $price = $_POST['price'];
        $capacity = $_POST['capacity'];
        $description = $_POST['description'];
        $amenities = $_POST['amenities'] ?? '';
        // Remove status from form as it's not in your database schema
        $current_image = $_POST['current_image'] ?? '';
        
        // Handle image upload
        $image = $current_image;
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $target_dir = "uploads/rooms/";
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            
            // Delete old image if exists
            if ($current_image && file_exists($current_image)) {
                unlink($current_image);
            }
            
            $file_extension = pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION);
            $unique_name = uniqid() . '_' . time() . '.' . $file_extension;
            $target_file = $target_dir . $unique_name;
            
            // Check if image file is actual image
            $check = getimagesize($_FILES["image"]["tmp_name"]);
            if ($check !== false) {
                // Move uploaded file
                if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
                    $image = $target_file;
                }
            }
        }
        
        // Remove status from SQL as it's not in your database schema
        $sql = "UPDATE rooms SET room_name=?, room_type=?, price=?, capacity=?, description=?, amenities=?, image=? 
                WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssdisssi", $room_name, $room_type, $price, $capacity, $description, $amenities, $image, $id);
        
        if ($stmt->execute()) {
            $success = "Room updated successfully!";
        } else {
            $error = "Error updating room: " . $conn->error;
        }
    }
    
    if (isset($_POST['delete_room'])) {
        $id = $_POST['room_id'];
        
        // Get room image path before deletion
        $sql = "SELECT image FROM rooms WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        
        // Check if room has reservations
        $check_sql = "SELECT COUNT(*) as count FROM reservations WHERE room_id = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("i", $id);
        $check_stmt->execute();
        $reservation_result = $check_stmt->get_result()->fetch_assoc();
        
        if ($reservation_result['count'] > 0) {
            $error = "Cannot delete room with existing reservations!";
        } else {
            // Delete room image if exists
            if ($result['image'] && file_exists($result['image'])) {
                unlink($result['image']);
            }
            
            $sql = "DELETE FROM rooms WHERE id=?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id);
            
            if ($stmt->execute()) {
                $success = "Room deleted successfully!";
            } else {
                $error = "Error deleting room: " . $conn->error;
            }
        }
    }
}

// Get all rooms - simplified query without status
$rooms = $conn->query("SELECT r.* FROM rooms r ORDER BY r.id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rooms Management - NAROCAFRA HOTEL</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Complete CSS styles - shortened for brevity */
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
        }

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
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark);
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            transition: border-color 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .btn-success {
            background: var(--success);
            color: white;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-danger {
            background: var(--danger);
            color: white;
        }

        .table-container {
            overflow-x: auto;
            margin-top: 20px;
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
        }

        .status-available { background: #d4edda; color: #155724; }
        .status-occupied { background: #fff3cd; color: #856404; }

        .action-btn {
            padding: 8px 12px;
            margin-right: 5px;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            font-size: 12px;
        }

        .view-btn { background: #3498db; color: white; }
        .edit-btn { background: var(--accent); color: var(--primary); }
        .delete-btn { background: var(--danger); color: white; }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
        }

        .modal-content {
            background: white;
            margin: 50px auto;
            padding: 30px;
            border-radius: var(--radius);
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .close-modal {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: var(--gray);
        }

        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .image-preview {
            max-width: 200px;
            max-height: 150px;
            margin-top: 10px;
            border: 2px solid #ddd;
            border-radius: 5px;
            display: none;
        }
        
        .amenities-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
            margin-top: 5px;
        }
        
        .amenity-tag {
            background: #e3f2fd;
            padding: 2px 8px;
            border-radius: 15px;
            font-size: 12px;
            color: #1976d2;
        }
        
        .room-image-cell {
            max-width: 80px;
        }
        
        .room-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 5px;
            cursor: pointer;
        }
        
        .room-details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-top: 20px;
        }
        
        .room-image-large {
            width: 100%;
            max-height: 300px;
            object-fit: cover;
            border-radius: 10px;
        }

        .form-text {
            display: block;
            margin-top: 5px;
            font-size: 12px;
            color: #6c757d;
        }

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
            
            .room-details-grid {
                grid-template-columns: 1fr;
            }
            
            .section-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            
            #searchRooms {
                width: 100% !important;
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
                <li><a href="rooms_management.php" class="active"><i class="fas fa-bed"></i> Rooms Management</a></li>
                <li><a href="reservations.php"><i class="fas fa-calendar-check"></i> Reservations</a></li>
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
                <h1><i class="fas fa-bed"></i> Rooms Management</h1>
                <button class="btn" onclick="openAddRoomModal()">
                    <i class="fas fa-plus"></i> Add New Room
                </button>
            </div>
            
            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <!-- Rooms List -->
            <div class="content-section">
                <div class="section-header">
                    <h2>All Rooms</h2>
                    <div class="form-group" style="margin: 0;">
                        <input type="text" class="form-control" id="searchRooms" placeholder="Search rooms..." style="width: 300px;">
                    </div>
                </div>
                
                <div class="table-container">
                    <table id="roomsTable">
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Room Number</th>
                                <th>Type</th>
                                <th>Price</th>
                                <th>Capacity</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($rooms->num_rows > 0): ?>
                                <?php while($room = $rooms->fetch_assoc()): 
                                    // Check room status based on reservations
                                    $check_status_sql = "SELECT COUNT(*) as count FROM reservations 
                                                        WHERE room_id = ? 
                                                        AND check_out >= CURDATE() 
                                                        AND check_in <= CURDATE() 
                                                        AND status IN ('confirmed', 'checked-in')";
                                    $check_stmt = $conn->prepare($check_status_sql);
                                    $check_stmt->bind_param("i", $room['id']);
                                    $check_stmt->execute();
                                    $status_result = $check_stmt->get_result()->fetch_assoc();
                                    
                                    $is_occupied = $status_result['count'] > 0;
                                    $status = $is_occupied ? 'occupied' : 'available';
                                    $status_class = $is_occupied ? 'status-occupied' : 'status-available';
                                ?>
                                <tr>
                                    <td class="room-image-cell">
                                        <?php if (!empty($room['image']) && file_exists($room['image'])): ?>
                                            <img src="<?php echo htmlspecialchars($room['image']); ?>" 
                                                 alt="Room <?php echo htmlspecialchars($room['room_name']); ?>" 
                                                 class="room-image"
                                                 onclick="viewRoomImage('<?php echo htmlspecialchars($room['image']); ?>', '<?php echo htmlspecialchars($room['room_name']); ?>')">
                                        <?php else: ?>
                                            <div style="width: 60px; height: 60px; background: #f0f0f0; border-radius: 5px; display: flex; align-items: center; justify-content: center;">
                                                <i class="fas fa-image" style="color: #ccc;"></i>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($room['room_name']); ?></td>
                                    <td><?php echo htmlspecialchars($room['room_type']); ?></td>
                                    <td>₱<?php echo number_format($room['price'], 2); ?>/night</td>
                                    <td><?php echo htmlspecialchars($room['capacity']); ?> person(s)</td>
                                    <td><span class="status <?php echo $status_class; ?>"><?php echo ucfirst($status); ?></span></td>
                                    <td>
                                        <button class="action-btn view-btn" onclick="viewRoomDetails(<?php echo $room['id']; ?>)">
                                            <i class="fas fa-eye"></i> View
                                        </button>
                                        <button class="action-btn edit-btn" onclick="editRoom(<?php echo $room['id']; ?>)">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <button class="action-btn delete-btn" onclick="deleteRoom(<?php echo $room['id']; ?>, '<?php echo htmlspecialchars($room['room_name']); ?>')">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" style="text-align: center; padding: 20px;">No rooms found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Add/Edit Room Modal -->
    <div id="roomModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Add New Room</h2>
                <button class="close-modal" onclick="closeModal()">&times;</button>
            </div>
            
            <form id="roomForm" method="POST" enctype="multipart/form-data">
                <input type="hidden" id="room_id" name="room_id">
                <input type="hidden" id="current_image" name="current_image">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="room_name">Room Number/Name *</label>
                        <input type="text" class="form-control" id="room_name" name="room_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="room_type">Room Type *</label>
                        <select class="form-control" id="room_type" name="room_type" required>
                            <option value="">Select Type</option>
                            <option value="single">Single Room</option>
                            <option value="double">Double Room</option>
                            <option value="suite">Suite</option>
                            <option value="deluxe">Deluxe</option>
                            <option value="family">Family Room</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="price">Price per Night (₱) *</label>
                        <input type="number" class="form-control" id="price" name="price" step="0.01" min="0" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="capacity">Capacity *</label>
                        <select class="form-control" id="capacity" name="capacity" required>
                            <option value="1">1 person</option>
                            <option value="2">2 persons</option>
                            <option value="3">3 persons</option>
                            <option value="4">4 persons</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="amenities">Amenities (comma-separated)</label>
                    <input type="text" class="form-control" id="amenities" name="amenities" 
                           placeholder="e.g., WiFi, TV, AC, Mini-bar">
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                </div>
                
                <div class="form-group">
                    <label for="image">Room Image</label>
                    <input type="file" class="form-control" id="image" name="image" accept="image/*" onchange="previewImage(this)">
                    <img id="imagePreview" class="image-preview" alt="Image Preview">
                    <small class="form-text text-muted">Recommended size: 800x600px, Max size: 2MB</small>
                </div>
                
                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="submit" class="btn btn-success" name="add_room" id="submitBtn">
                        <i class="fas fa-save"></i> Save Room
                    </button>
                    <button type="button" class="btn" onclick="closeModal()">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- View Room Modal -->
    <div id="viewRoomModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="viewModalTitle">Room Details</h2>
                <button class="close-modal" onclick="closeViewModal()">&times;</button>
            </div>
            <div id="roomDetailsContent">
                <!-- Room details will be loaded here -->
            </div>
        </div>
    </div>
    
    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Confirm Delete</h2>
                <button class="close-modal" onclick="closeDeleteModal()">&times;</button>
            </div>
            <p id="deleteMessage"></p>
            <form id="deleteForm" method="POST">
                <input type="hidden" id="delete_room_id" name="room_id">
                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="submit" class="btn btn-danger" name="delete_room">
                        <i class="fas fa-trash"></i> Delete
                    </button>
                    <button type="button" class="btn" onclick="closeDeleteModal()">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
    // Modal functions
    function openAddRoomModal() {
        document.getElementById('modalTitle').textContent = 'Add New Room';
        document.getElementById('roomForm').reset();
        document.getElementById('room_id').value = '';
        document.getElementById('current_image').value = '';
        document.getElementById('imagePreview').style.display = 'none';
        document.getElementById('submitBtn').name = 'add_room';
        document.getElementById('submitBtn').innerHTML = '<i class="fas fa-save"></i> Save Room';
        document.getElementById('roomModal').style.display = 'block';
    }
    
    function closeModal() {
        document.getElementById('roomModal').style.display = 'none';
    }
    
    function closeViewModal() {
        document.getElementById('viewRoomModal').style.display = 'none';
    }
    
    function closeDeleteModal() {
        document.getElementById('deleteModal').style.display = 'none';
    }
    
    // Image preview
    function previewImage(input) {
        const preview = document.getElementById('imagePreview');
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.style.display = 'block';
            }
            reader.readAsDataURL(input.files[0]);
        } else {
            preview.style.display = 'none';
        }
    }
    
    // Edit room
    function editRoom(id) {
        fetch('get_room.php?id=' + id)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const room = data.room;
                    document.getElementById('modalTitle').textContent = 'Edit Room';
                    document.getElementById('room_id').value = room.id;
                    document.getElementById('room_name').value = room.room_name;
                    document.getElementById('room_type').value = room.room_type;
                    document.getElementById('price').value = room.price;
                    document.getElementById('capacity').value = room.capacity;
                    document.getElementById('amenities').value = room.amenities || '';
                    document.getElementById('description').value = room.description || '';
                    document.getElementById('current_image').value = room.image || '';
                    
                    // Show current image preview
                    const preview = document.getElementById('imagePreview');
                    if (room.image) {
                        preview.src = room.image;
                        preview.style.display = 'block';
                    } else {
                        preview.style.display = 'none';
                    }
                    
                    document.getElementById('submitBtn').name = 'update_room';
                    document.getElementById('submitBtn').innerHTML = '<i class="fas fa-save"></i> Update Room';
                    document.getElementById('roomModal').style.display = 'block';
                }
            });
    }
    
    // View room details
    function viewRoomDetails(id) {
        fetch('get_room.php?id=' + id)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const room = data.room;
                    const amenities = room.amenities ? room.amenities.split(',').map(a => a.trim()) : [];
                    
                    let amenitiesHtml = '';
                    if (amenities.length > 0) {
                        amenitiesHtml = '<div class="amenities-tags">';
                        amenities.forEach(amenity => {
                            if (amenity) {
                                amenitiesHtml += `<span class="amenity-tag">${amenity}</span>`;
                            }
                        });
                        amenitiesHtml += '</div>';
                    }
                    
                    // Check room status
                    fetch('check_room_status.php?id=' + id)
                        .then(response => response.json())
                        .then(statusData => {
                            const status = statusData.is_occupied ? 'occupied' : 'available';
                            const statusClass = statusData.is_occupied ? 'status-occupied' : 'status-available';
                            
                            const content = `
                                <div class="room-details-grid">
                                    <div>
                                        ${room.image ? `<img src="${room.image}" alt="${room.room_name}" class="room-image-large">` : 
                                          '<div style="height: 300px; background: #f0f0f0; border-radius: 10px; display: flex; align-items: center; justify-content: center;">' +
                                          '<i class="fas fa-image fa-3x" style="color: #ccc;"></i></div>'}
                                    </div>
                                    <div>
                                        <h3>${room.room_name}</h3>
                                        <p><strong>Type:</strong> ${room.room_type}</p>
                                        <p><strong>Price:</strong> ₱${parseFloat(room.price).toFixed(2)} per night</p>
                                        <p><strong>Capacity:</strong> ${room.capacity} person(s)</p>
                                        <p><strong>Status:</strong> <span class="status ${statusClass}">${status.charAt(0).toUpperCase() + status.slice(1)}</span></p>
                                        <p><strong>Created:</strong> ${new Date(room.created_at).toLocaleDateString()}</p>
                                        <p><strong>Amenities:</strong> ${amenitiesHtml}</p>
                                        <p><strong>Description:</strong></p>
                                        <p>${room.description || 'No description provided.'}</p>
                                    </div>
                                </div>
                            `;
                            
                            document.getElementById('viewModalTitle').textContent = `Room: ${room.room_name}`;
                            document.getElementById('roomDetailsContent').innerHTML = content;
                            document.getElementById('viewRoomModal').style.display = 'block';
                        });
                }
            });
    }
    
    function viewRoomImage(imageUrl, roomName) {
        const content = `
            <img src="${imageUrl}" alt="${roomName}" style="width: 100%; max-height: 80vh; object-fit: contain;">
            <p style="text-align: center; margin-top: 10px;">${roomName}</p>
        `;
        document.getElementById('viewModalTitle').textContent = 'Room Image';
        document.getElementById('roomDetailsContent').innerHTML = content;
        document.getElementById('viewRoomModal').style.display = 'block';
    }
    
    // Delete room confirmation
    function deleteRoom(id, roomName) {
        document.getElementById('deleteMessage').textContent = 
            `Are you sure you want to delete room "${roomName}"? This action cannot be undone.`;
        document.getElementById('delete_room_id').value = id;
        document.getElementById('deleteModal').style.display = 'block';
    }
    
    // Search functionality
    document.getElementById('searchRooms').addEventListener('input', function() {
        const filter = this.value.toLowerCase();
        const rows = document.querySelectorAll('#roomsTable tbody tr');
        
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(filter) ? '' : 'none';
        });
    });
    
    // Close modal when clicking outside
    window.onclick = function(event) {
        const modal = document.getElementById('roomModal');
        const viewModal = document.getElementById('viewRoomModal');
        const deleteModal = document.getElementById('deleteModal');
        
        if (event.target === modal) {
            closeModal();
        }
        if (event.target === viewModal) {
            closeViewModal();
        }
        if (event.target === deleteModal) {
            closeDeleteModal();
        }
    }
    </script>
</body>
</html>
<?php $conn->close(); ?>