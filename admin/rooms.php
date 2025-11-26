<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once '../config/database.php';
$db = new Database();
$conn = $db->getConnection();

// Handle room creation/updates
if ($_POST) {
    if (isset($_POST['add_room'])) {
        $stmt = $conn->prepare("INSERT INTO rooms (room_number, type_id, max_guests, amenities, created_by_admin) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$_POST['room_number'], $_POST['type_id'], $_POST['max_guests'], $_POST['amenities'], $_SESSION['admin_id']]);
        $success = "Room added successfully";
    } elseif (isset($_POST['update_status'])) {
        $stmt = $conn->prepare("UPDATE rooms SET status = ? WHERE room_id = ?");
        $stmt->execute([$_POST['status'], $_POST['room_id']]);
        $success = "Room status updated";
    }
}

// Get room types for dropdown
$stmt = $conn->query("SELECT * FROM room_types ORDER BY type_name");
$room_types = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all rooms
$stmt = $conn->prepare("
    SELECT r.*, rt.type_name, rt.base_price 
    FROM rooms r
    JOIN room_types rt ON r.type_id = rt.type_id
    ORDER BY r.room_number
");
$stmt->execute();
$rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Rooms - Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f8fafc; color: #334155; line-height: 1.6; }
        
        .header { background: linear-gradient(135deg, #1e293b 0%, #334155 100%); color: white; padding: 1.5rem 2rem; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); }
        .header-content { max-width: 1200px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; }
        .logo { font-size: 1.5rem; font-weight: 600; }
        .nav { display: flex; gap: 2rem; }
        .nav a { color: white; text-decoration: none; font-weight: 500; transition: opacity 0.2s; }
        .nav a:hover { opacity: 0.8; }
        
        .container { max-width: 1000px; margin: 2rem auto; padding: 0 1rem; }
        .page-title { font-size: 2rem; font-weight: 600; color: #1e293b; margin-bottom: 2rem; text-align: center; }
        
        .form-container { background: white; padding: 2rem; margin-bottom: 2rem; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .form-title { font-size: 1.25rem; font-weight: 600; color: #1e293b; margin-bottom: 1.5rem; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; }
        .form-group { margin-bottom: 1rem; }
        .form-label { display: block; margin-bottom: 0.5rem; font-weight: 500; color: #374151; }
        .form-input, .form-select, .form-textarea { width: 100%; padding: 0.75rem; border: 2px solid #e2e8f0; border-radius: 8px; transition: border-color 0.2s; }
        .form-input:focus, .form-select:focus, .form-textarea:focus { outline: none; border-color: #3b82f6; }
        .btn { background: #3b82f6; color: white; padding: 0.75rem 1.5rem; border: none; border-radius: 8px; cursor: pointer; transition: background 0.2s; }
        .btn:hover { background: #2563eb; }
        
        .room { background: white; border-radius: 12px; padding: 1.5rem; margin-bottom: 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .room h4 { color: #1e293b; margin-bottom: 1rem; }
        .room-details { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 1rem; margin-bottom: 1rem; }
        .detail-item { }
        .detail-label { font-size: 0.875rem; color: #64748b; margin-bottom: 0.25rem; }
        .detail-value { font-weight: 500; color: #1e293b; }
        
        .status { display: inline-block; padding: 0.5rem 1rem; border-radius: 6px; font-size: 0.875rem; font-weight: 500; margin-left: 1rem; }
        .status.available { background: #dcfce7; color: #166534; }
        .status.occupied { background: #fee2e2; color: #dc2626; }
        .status.maintenance { background: #fef3c7; color: #92400e; }
        
        .form-controls { display: flex; gap: 1rem; align-items: center; margin-top: 1rem; }
        .success { background: #dcfce7; color: #166534; padding: 1rem; border-radius: 8px; margin-bottom: 2rem; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <div class="logo">🏨 Admin Panel</div>
            <nav class="nav">
                <a href="dashboard.php">Dashboard</a>
                <a href="logout.php">Logout</a>
            </nav>
        </div>
    </div>

    <div class="container">
        <h1 class="page-title">Room Management</h1>
        
        <?php if (isset($success)): ?>
            <div class="success"><?= $success ?></div>
        <?php endif; ?>

        <div class="form-container">
            <h3 class="form-title">Add New Room</h3>
            <form method="POST">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Room Number</label>
                        <input type="text" name="room_number" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Room Type</label>
                        <select name="type_id" class="form-select" required>
                            <?php foreach ($room_types as $type): ?>
                                <option value="<?= $type['type_id'] ?>"><?= htmlspecialchars($type['type_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Max Guests</label>
                        <input type="number" name="max_guests" class="form-input" min="1" max="10" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Amenities</label>
                    <textarea name="amenities" class="form-textarea" rows="3"></textarea>
                </div>
                <button type="submit" name="add_room" class="btn">Add Room</button>
            </form>
        </div>

        <h3 style="margin-bottom: 1.5rem; color: #1e293b;">All Rooms</h3>
        <?php foreach ($rooms as $room): ?>
            <div class="room">
                <h4>Room <?= htmlspecialchars($room['room_number']) ?> - <?= htmlspecialchars($room['type_name']) ?></h4>
                
                <div class="room-details">
                    <div class="detail-item">
                        <div class="detail-label">Max Guests</div>
                        <div class="detail-value"><?= $room['max_guests'] ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Base Price</div>
                        <div class="detail-value">$<?= number_format($room['base_price'], 2) ?>/night</div>
                    </div>
                    <?php if ($room['amenities']): ?>
                        <div class="detail-item">
                            <div class="detail-label">Amenities</div>
                            <div class="detail-value"><?= htmlspecialchars($room['amenities']) ?></div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="form-controls">
                    <form method="POST" style="display: flex; gap: 1rem; align-items: center;">
                        <input type="hidden" name="room_id" value="<?= $room['room_id'] ?>">
                        <select name="status" class="form-select" style="width: auto;">
                            <option value="available" <?= $room['status'] == 'available' ? 'selected' : '' ?>>Available</option>
                            <option value="occupied" <?= $room['status'] == 'occupied' ? 'selected' : '' ?>>Occupied</option>
                            <option value="maintenance" <?= $room['status'] == 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
                        </select>
                        <button type="submit" name="update_status" class="btn">Update Status</button>
                    </form>
                    
                    <span class="status <?= $room['status'] ?>"><?= ucfirst($room['status']) ?></span>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</body>
</html>
