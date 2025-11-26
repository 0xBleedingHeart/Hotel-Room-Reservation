<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once '../config/database.php';
$db = new Database();
$conn = $db->getConnection();

// Get statistics
$stats = [];
$stmt = $conn->query("SELECT COUNT(*) as total_reservations FROM reservations");
$stats['reservations'] = $stmt->fetch(PDO::FETCH_ASSOC)['total_reservations'];

$stmt = $conn->query("SELECT COUNT(*) as total_users FROM users WHERE is_active = 1");
$stats['users'] = $stmt->fetch(PDO::FETCH_ASSOC)['total_users'];

$stmt = $conn->query("SELECT COUNT(*) as total_rooms FROM rooms");
$stats['rooms'] = $stmt->fetch(PDO::FETCH_ASSOC)['total_rooms'];

$stmt = $conn->query("SELECT SUM(total_price) as total_revenue FROM reservations WHERE status IN ('confirmed', 'completed')");
$stats['revenue'] = $stmt->fetch(PDO::FETCH_ASSOC)['total_revenue'] ?? 0;

// Get recent reservations
$stmt = $conn->prepare("
    SELECT r.*, u.full_name, ro.room_number, rt.type_name 
    FROM reservations r
    JOIN users u ON r.user_id = u.user_id
    JOIN rooms ro ON r.room_id = ro.room_id
    JOIN room_types rt ON ro.type_id = rt.type_id
    ORDER BY r.created_at DESC
    LIMIT 10
");
$stmt->execute();
$recent_reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard - Hotel Reservation</title>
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
        
        .container { max-width: 1200px; margin: 2rem auto; padding: 0 1rem; }
        .welcome { background: white; padding: 2rem; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 2rem; }
        .welcome h1 { color: #1e293b; margin-bottom: 0.5rem; }
        .welcome p { color: #64748b; }
        
        .nav-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 3rem; }
        .nav-card { background: white; padding: 1.5rem; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); text-align: center; transition: transform 0.2s; }
        .nav-card:hover { transform: translateY(-2px); }
        .nav-card a { text-decoration: none; color: #1e293b; font-weight: 500; }
        .nav-card-icon { font-size: 2rem; margin-bottom: 1rem; }
        
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 3rem; }
        .stat-card { background: white; padding: 1.5rem; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); text-align: center; }
        .stat-number { font-size: 2rem; font-weight: 600; color: #3b82f6; }
        .stat-label { color: #6b7280; font-size: 0.875rem; margin-top: 0.5rem; }
        
        .section-title { font-size: 1.5rem; font-weight: 600; color: #1e293b; margin-bottom: 1.5rem; }
        .reservation { background: white; border-radius: 12px; padding: 1.5rem; margin-bottom: 1rem; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .status { padding: 0.5rem 1rem; border-radius: 6px; font-size: 0.875rem; font-weight: 500; }
        .status.confirmed { background: #dcfce7; color: #166534; }
        .status.pending { background: #fef3c7; color: #92400e; }
        .status.cancelled { background: #fee2e2; color: #dc2626; }
        .status.completed { background: #dbeafe; color: #1d4ed8; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <div class="logo">🏨 Admin Panel</div>
            <nav class="nav">
                <span>Welcome, <?= htmlspecialchars($_SESSION['admin_username']) ?> (<?= ucfirst($_SESSION['admin_role']) ?>)</span>
                <a href="logout.php">Logout</a>
            </nav>
        </div>
    </div>

    <div class="container">
        <div class="welcome">
            <h1>Admin Dashboard</h1>
            <p>Manage your hotel operations from this central hub.</p>
        </div>

        <div class="nav-cards">
            <div class="nav-card">
                <div class="nav-card-icon">📋</div>
                <a href="reservations.php">Manage Reservations</a>
            </div>
            <div class="nav-card">
                <div class="nav-card-icon">🏠</div>
                <a href="rooms.php">Manage Rooms</a>
            </div>
            <div class="nav-card">
                <div class="nav-card-icon">👥</div>
                <a href="users.php">Manage Users</a>
            </div>
            <div class="nav-card">
                <div class="nav-card-icon">🛏️</div>
                <a href="room_types.php">Room Types</a>
            </div>
        </div>
        
        <div class="stats">
            <div class="stat-card">
                <div class="stat-number"><?= $stats['reservations'] ?></div>
                <div class="stat-label">Total Reservations</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $stats['users'] ?></div>
                <div class="stat-label">Active Users</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $stats['rooms'] ?></div>
                <div class="stat-label">Total Rooms</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">$<?= number_format($stats['revenue'], 0) ?></div>
                <div class="stat-label">Total Revenue</div>
            </div>
        </div>

        <h2 class="section-title">Recent Reservations</h2>
        <?php foreach ($recent_reservations as $reservation): ?>
            <div class="reservation">
                <strong><?= htmlspecialchars($reservation['full_name']) ?></strong> - 
                Room <?= htmlspecialchars($reservation['room_number']) ?> (<?= htmlspecialchars($reservation['type_name']) ?>)
                <br>
                <?= $reservation['check_in_date'] ?> to <?= $reservation['check_out_date'] ?> - 
                $<?= number_format($reservation['total_price'], 2) ?>
                <span class="status <?= $reservation['status'] ?>"><?= ucfirst($reservation['status']) ?></span>
            </div>
        <?php endforeach; ?>
    </div>
</body>
</html>
