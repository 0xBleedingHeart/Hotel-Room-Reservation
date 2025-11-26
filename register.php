<?php
session_start();
require_once 'config/database.php';

if ($_POST) {
    $db = new Database();
    $conn = $db->getConnection();
    
    $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
    $stmt->execute([$_POST['email']]);
    
    if ($stmt->fetch()) {
        $error = "Email already exists";
    } else {
        $stmt = $conn->prepare("INSERT INTO users (full_name, email, password_hash, phone) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([$_POST['full_name'], $_POST['email'], password_hash($_POST['password'], PASSWORD_DEFAULT), $_POST['phone']])) {
            $_SESSION['user_id'] = $conn->lastInsertId();
            $_SESSION['user_name'] = $_POST['full_name'];
            header('Location: user/dashboard.php');
            exit;
        } else {
            $error = "Registration failed";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Register - Hotel Reservation</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 2rem 1rem; }
        
        .register-container { background: white; border-radius: 16px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1), 0 10px 10px -5px rgba(0,0,0,0.04); padding: 3rem; width: 100%; max-width: 450px; }
        .logo { text-align: center; margin-bottom: 2rem; }
        .logo h1 { font-size: 1.75rem; font-weight: 600; color: #1e293b; margin-bottom: 0.5rem; }
        .logo p { color: #64748b; }
        
        .form-group { margin-bottom: 1.5rem; }
        .form-label { display: block; margin-bottom: 0.5rem; font-weight: 500; color: #374151; }
        .form-input { width: 100%; padding: 0.875rem 1rem; border: 2px solid #e2e8f0; border-radius: 8px; font-size: 1rem; transition: border-color 0.2s; }
        .form-input:focus { outline: none; border-color: #3b82f6; }
        
        .btn { width: 100%; padding: 0.875rem; background: #3b82f6; color: white; border: none; border-radius: 8px; font-weight: 500; font-size: 1rem; cursor: pointer; transition: background 0.2s; }
        .btn:hover { background: #2563eb; }
        
        .alert { padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; background: #fee2e2; color: #dc2626; border: 1px solid #fecaca; }
        
        .links { text-align: center; margin-top: 2rem; }
        .links a { color: #3b82f6; text-decoration: none; font-weight: 500; }
        .links a:hover { text-decoration: underline; }
        .links p { margin: 0.5rem 0; color: #64748b; }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="logo">
            <h1>🏨 Join Us</h1>
            <p>Create your account</p>
        </div>
        
        <?php if (isset($error)): ?>
            <div class="alert"><?= $error ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label class="form-label">Full Name</label>
                <input type="text" name="full_name" class="form-input" placeholder="Enter your full name" required>
            </div>
            <div class="form-group">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-input" placeholder="Enter your email" required>
            </div>
            <div class="form-group">
                <label class="form-label">Phone Number</label>
                <input type="tel" name="phone" class="form-input" placeholder="Enter your phone number">
            </div>
            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-input" placeholder="Create a password" required>
            </div>
            <button type="submit" class="btn">Create Account</button>
        </form>
        
        <div class="links">
            <p>Already have an account? <a href="login.php">Sign in</a></p>
            <p><a href="index.php">← Back to Home</a></p>
        </div>
    </div>
</body>
</html>
