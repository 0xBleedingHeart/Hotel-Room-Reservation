-- Database initialization
CREATE DATABASE hotel_reservation_system;
USE hotel_reservation_system;

-- ==============================
--  Table: admins
-- ==============================
CREATE TABLE admins (
    admin_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(60) UNIQUE NOT NULL,
    email VARCHAR(120) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('superadmin', 'manager', 'staff') DEFAULT 'staff',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    last_login DATETIME NULL
);

-- ==============================
--  Table: users
-- ==============================
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(120) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE,
    created_by_admin INT NULL,
    FOREIGN KEY (created_by_admin) REFERENCES admins(admin_id)
        ON DELETE SET NULL ON UPDATE CASCADE
);

-- ==============================
--  Table: room_types
-- ==============================
CREATE TABLE room_types (
    type_id INT AUTO_INCREMENT PRIMARY KEY,
    type_name VARCHAR(50) UNIQUE NOT NULL,
    description TEXT NULL,
    base_price DECIMAL(10,2) NOT NULL,
    created_by_admin INT NULL,
    FOREIGN KEY (created_by_admin) REFERENCES admins(admin_id)
        ON DELETE SET NULL ON UPDATE CASCADE
);

-- ==============================
--  Table: rooms
-- ==============================
CREATE TABLE rooms (
    room_id INT AUTO_INCREMENT PRIMARY KEY,
    room_number VARCHAR(10) UNIQUE NOT NULL,
    type_id INT NOT NULL,
    status ENUM('available', 'occupied', 'maintenance') DEFAULT 'available',
    max_guests INT NOT NULL,
    amenities TEXT NULL,
    created_by_admin INT NULL,
    FOREIGN KEY (type_id) REFERENCES room_types(type_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (created_by_admin) REFERENCES admins(admin_id)
        ON DELETE SET NULL ON UPDATE CASCADE
);

-- ==============================
--  Table: reservations
-- ==============================
CREATE TABLE reservations (
    reservation_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    room_id INT NOT NULL,
    check_in_date DATE NOT NULL,
    check_out_date DATE NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'confirmed', 'checked_in', 'completed', 'cancelled') DEFAULT 'pending',
    created_by_admin INT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (room_id) REFERENCES rooms(room_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (created_by_admin) REFERENCES admins(admin_id)
        ON DELETE SET NULL ON UPDATE CASCADE
);

-- ==============================
--  Table: payments
-- ==============================
CREATE TABLE payments (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('credit_card', 'paypal', 'bank_transfer', 'cash') NOT NULL,
    payment_status ENUM('pending', 'successful', 'failed', 'refunded') DEFAULT 'pending',
    processed_by_admin INT NULL,
    paid_at DATETIME NULL,
    FOREIGN KEY (reservation_id) REFERENCES reservations(reservation_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (processed_by_admin) REFERENCES admins(admin_id)
        ON DELETE SET NULL ON UPDATE CASCADE
);

-- ==============================
--  Table: reviews
-- ==============================
CREATE TABLE reviews (
    review_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    room_id INT NOT NULL,
    rating INT CHECK (rating BETWEEN 1 AND 5),
    comment TEXT NULL,
    approved_by_admin INT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (room_id) REFERENCES rooms(room_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (approved_by_admin) REFERENCES admins(admin_id)
        ON DELETE SET NULL ON UPDATE CASCADE
);

-- ==============================
--  Table: notifications
-- ==============================
CREATE TABLE notifications (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    message TEXT NOT NULL,
    type ENUM('system', 'promo', 'alert') DEFAULT 'system',
    is_read BOOLEAN DEFAULT FALSE,
    sent_by_admin INT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (sent_by_admin) REFERENCES admins(admin_id)
        ON DELETE SET NULL ON UPDATE CASCADE
);

-- ==============================
--  Table: admin_logs
-- ==============================
CREATE TABLE admin_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    action_type VARCHAR(100) NOT NULL,
    entity_affected VARCHAR(100) NOT NULL,
    entity_id INT NULL,
    timestamp DATETIME DEFAULT CURRENT_TIMESTAMP,
    details TEXT NULL,
    FOREIGN KEY (admin_id) REFERENCES admins(admin_id)
        ON DELETE CASCADE ON UPDATE CASCADE
);

