-- Skema instalasi baru. CREATE TABLE IF NOT EXISTS tidak mengubah tabel yang sudah ada;
-- database lama perlu diperbarui dengan ALTER TABLE yang sesuai sebelum memakai alur booking baru.
CREATE DATABASE IF NOT EXISTS glowin_db;
USE glowin_db;

-- 1. Users
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(100) DEFAULT NULL,
    bio TEXT DEFAULT NULL,
    location VARCHAR(100) DEFAULT NULL,
    profile_pic VARCHAR(255) DEFAULT 'https://images.unsplash.com/photo-1502685104226-ee32379fefbe?auto=format&fit=crop&w=200&q=80',
    header_pic VARCHAR(255) DEFAULT 'https://images.unsplash.com/photo-1505839673365-e3971f8d9184?auto=format&fit=crop&w=1400&q=80',
    role ENUM('postinger', 'spesialis', 'admin') DEFAULT 'postinger',
    specialty_id INT DEFAULT NULL,
    points INT DEFAULT 0,
    
    is_anonymous BOOLEAN DEFAULT FALSE,
    profile_pos VARCHAR(50) DEFAULT '50% 50%',
    header_pos VARCHAR(50) DEFAULT '50% 50%',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 4. Categories
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Posts
CREATE TABLE IF NOT EXISTS posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    category_id INT DEFAULT NULL,
    content TEXT NOT NULL,
    image VARCHAR(255) DEFAULT NULL,
    is_anonymous BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- 3. Comments
CREATE TABLE IF NOT EXISTS comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    user_id INT NOT NULL,
    comment_text TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 5. Specialties
CREATE TABLE IF NOT EXISTS specialties (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE users ADD CONSTRAINT fk_user_specialty FOREIGN KEY (specialty_id) REFERENCES specialties(id) ON DELETE SET NULL;

-- 6. Schedules (Jadwal Spesialis)
CREATE TABLE IF NOT EXISTS schedules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    spesialis_id INT NOT NULL,
    available_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    price_amount BIGINT UNSIGNED NOT NULL DEFAULT 0,
    status ENUM('available', 'held', 'booked') NOT NULL DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_schedules_availability (status, available_date, start_time),
    FOREIGN KEY (spesialis_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 7. Bookings
CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    postinger_id INT NOT NULL,
    schedule_id INT NOT NULL,
    status ENUM('pending_specialist', 'pending_payment', 'confirmed', 'completed', 'rejected', 'cancelled', 'expired', 'cancellation_requested') NOT NULL DEFAULT 'pending_specialist',
    payment_status ENUM('unpaid', 'pending', 'paid', 'failed', 'expired', 'cancelled', 'refund_pending', 'refunded') NOT NULL DEFAULT 'unpaid',
    price_amount BIGINT UNSIGNED NOT NULL,
    platform_fee_rate_bps SMALLINT UNSIGNED NOT NULL,
    platform_fee_amount BIGINT UNSIGNED NOT NULL,
    total_amount BIGINT UNSIGNED NOT NULL,
    specialist_response_deadline DATETIME DEFAULT NULL,
    payment_deadline DATETIME DEFAULT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_bookings_expiry (status, specialist_response_deadline, payment_deadline),
    INDEX idx_bookings_schedule_status (schedule_id, status),
    FOREIGN KEY (postinger_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (schedule_id) REFERENCES schedules(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 8. Reports
CREATE TABLE IF NOT EXISTS reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reporter_id INT NOT NULL,
    reported_type ENUM('user', 'post', 'comment') NOT NULL,
    reported_id INT NOT NULL,
    reason TEXT NOT NULL,
    status ENUM('menunggu', 'diproses', 'selesai') DEFAULT 'menunggu',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 9. Messages
CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 10. Notifications
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    actor_id INT NOT NULL,
    type ENUM('like', 'comment', 'follow', 'system') NOT NULL,
    reference_id INT DEFAULT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Data Dummy Users untuk Role
INSERT INTO users (username, password, name, bio, location, role, points) VALUES
('postinger', '$2y$10$6Y5nwjSq.20inDd.k9fY1.21oUBYEloMqaDTQ0uu2N.SpxzcxZRMe', 'Postinger', 'Akun Postinger', 'Jakarta', 'postinger', 0),
('spesialis', '$2y$10$6Y5nwjSq.20inDd.k9fY1.21oUBYEloMqaDTQ0uu2N.SpxzcxZRMe', 'Spesialis', 'Akun Spesialis', 'Bandung', 'spesialis', 0),
('admin', '$2y$10$6Y5nwjSq.20inDd.k9fY1.21oUBYEloMqaDTQ0uu2N.SpxzcxZRMe', 'Admin', 'Akun Admin', 'Surabaya', 'admin', 0);

-- 11. Likes
CREATE TABLE IF NOT EXISTS likes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    post_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    UNIQUE(user_id, post_id)
);

-- 12. Follows
CREATE TABLE IF NOT EXISTS follows (
    id INT AUTO_INCREMENT PRIMARY KEY,
    follower_id INT NOT NULL,
    following_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (follower_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (following_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE(follower_id, following_id)
);

-- Add api_key column for REST API auth
ALTER TABLE users ADD COLUMN api_key VARCHAR(64) DEFAULT NULL UNIQUE;
