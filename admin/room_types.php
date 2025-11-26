<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once '../config/database.php';
$db = new Database();
$conn = $db->getConnection();

// Handle room type creation
if ($_POST && isset($_POST['add_type'])) {
    $stmt = $conn->prepare("INSERT INTO room_types (type_name, description, base_price, created_by_admin) VALUES (?, ?, ?, ?)");
    $stmt->execute([$_POST['type_name'], $_POST['description'], $_POST['base_price'], $_SESSION['admin_id']]);
    $success = "Room type added successfully";
}

// Get all room types
$stmt = $conn->query("SELECT * FROM room_types ORDER BY type_name");
$room_types = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Room Types - Admin</title>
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
        
        .container { max-width: 800px; margin: 2rem auto; padding: 0 1rem; }
        .page-title { font-size: 2rem; font-weight: 600; color: #1e293b; margin-bottom: 2rem; text-align: center; }
        
        .form-container { background: white; padding: 2rem; margin-bottom: 2rem; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .form-title { font-size: 1.25rem; font-weight: 600; color: #1e293b; margin-bottom: 1.5rem; }
        .form-group { margin-bottom: 1.5rem; }
        .form-label { display: block; margin-bottom: 0.5rem; font-weight: 500; color: #374151; }
        .form-input, .form-textarea { width: 100%; padding: 0.75rem; border: 2px solid #e2e8f0; border-radius: 8px; transition: border-color 0.2s; }
        .form-input:focus, .form-textarea:focus { outline: none; border-color: #3b82f6; }
        .btn { background: #3b82f6; color: white; padding: 0.75rem 1.5rem; border: none; border-radius: 8px; cursor: pointer; transition: background 0.2s; }
        .btn:hover { background: #2563eb; }
        
        .type-card { background: white; border-radius: 12px; padding: 1.5rem; margin-bottom: 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .type-card h4 { color: #1e293b; margin-bottom: 1rem; }
        .type-card p { color: #64748b; margin-bottom: 0.5rem; }
        .price { font-size: 1.25rem; font-weight: 600; color: #3b82f6; }
        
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
        <h1 class="page-title">Room Type Management</h1>
        
        <?php if (isset($success)): ?>
            <div class="success"><?= $success ?></div>
        <?php endif; ?>

        <div class="form-container">
            <h3 class="form-title">Add New Room Type</h3>
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Type Name</label>
                    <input type="text" name="type_name" class="form-input" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-textarea" rows="4"></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Base Price (per night)</label>
                    <input type="number" name="base_price" class="form-input" step="0.01" min="0" required>
                </div>
                <button type="submit" name="add_type" class="btn">Add Room Type</button>
            </form>
        </div>

        <h3 style="margin-bottom: 1.5rem; color: #1e293b;">All Room Types</h3>
        <?php foreach ($room_types as $type): ?>
            <div class="type-card">
                <h4><?= htmlspecialchars($type['type_name']) ?></h4>
                <p><?= htmlspecialchars($type['description']) ?></p>
                <div class="price">$<?= number_format($type['base_price'], 2) ?> per night</div>
            </div>
        <?php endforeach; ?>
    </div>
</body>
</html>
