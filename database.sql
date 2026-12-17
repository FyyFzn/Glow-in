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

-- 13. Data dummy untuk pengujian lokal
-- Akun uji menggunakan password "po". Ganti password sebelum aplikasi dipakai di luar lingkungan lokal.
INSERT IGNORE INTO specialties (name, description)
SELECT 'Konseling Psikologi', 'Dukungan dan konsultasi psikologis.'
WHERE NOT EXISTS (SELECT 1 FROM specialties WHERE name = 'Konseling Psikologi');

INSERT IGNORE INTO specialties (name, description)
SELECT 'Konseling Keluarga', 'Konsultasi terkait relasi dan dinamika keluarga.'
WHERE NOT EXISTS (SELECT 1 FROM specialties WHERE name = 'Konseling Keluarga');

INSERT IGNORE INTO categories (name, description)
SELECT 'Dukungan Emosional', 'Berbagi pengalaman dan dukungan antaranggota.'
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE name = 'Dukungan Emosional');

INSERT IGNORE INTO categories (name, description)
SELECT 'Kesehatan Mental', 'Diskusi umum seputar kesehatan mental.'
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE name = 'Kesehatan Mental');

INSERT IGNORE INTO categories (name, description)
SELECT 'Diskusi Umum', 'Pertanyaan dan percakapan umum komunitas.'
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE name = 'Diskusi Umum');

INSERT IGNORE INTO users (username, password, name, bio, location, role, points) VALUES
('postinger', '$2y$10$6Y5nwjSq.20inDd.k9fY1.21oUBYEloMqaDTQ0uu2N.SpxzcxZRMe', 'Postinger', 'Akun uji untuk membuat post dan booking.', 'Jakarta', 'postinger', 10),
('postinger2', '$2y$10$6Y5nwjSq.20inDd.k9fY1.21oUBYEloMqaDTQ0uu2N.SpxzcxZRMe', 'Postinger Dua', 'Akun uji kedua untuk interaksi sosial.', 'Yogyakarta', 'postinger', 5),
('spesialis', '$2y$10$6Y5nwjSq.20inDd.k9fY1.21oUBYEloMqaDTQ0uu2N.SpxzcxZRMe', 'Spesialis', 'Akun spesialis uji untuk jadwal dan konsultasi.', 'Bandung', 'spesialis', 0),
('admin', '$2y$10$6Y5nwjSq.20inDd.k9fY1.21oUBYEloMqaDTQ0uu2N.SpxzcxZRMe', 'Admin', 'Akun admin uji untuk moderasi.', 'Surabaya', 'admin', 0);

UPDATE users u
JOIN specialties s ON s.name = 'Konseling Psikologi'
SET u.specialty_id = s.id
WHERE u.username = 'spesialis' AND u.role = 'spesialis' AND u.specialty_id IS NULL;

INSERT INTO posts (user_id, category_id, content, image, is_anonymous, created_at)
SELECT u.id, (SELECT c.id FROM categories c WHERE c.name = 'Dukungan Emosional' ORDER BY c.id LIMIT 1),
       'Akhir-akhir ini saya mencoba menulis jurnal singkat setiap malam. Rasanya membantu saya memahami emosi yang muncul sepanjang hari.',
       NULL, FALSE, NOW() - INTERVAL 2 DAY
FROM users u
WHERE u.username = 'postinger' AND u.role = 'postinger'
  AND NOT EXISTS (
      SELECT 1 FROM posts p
      WHERE p.user_id = u.id
        AND p.content = 'Akhir-akhir ini saya mencoba menulis jurnal singkat setiap malam. Rasanya membantu saya memahami emosi yang muncul sepanjang hari.'
  );

INSERT INTO posts (user_id, category_id, content, image, is_anonymous, created_at)
SELECT u.id, (SELECT c.id FROM categories c WHERE c.name = 'Kesehatan Mental' ORDER BY c.id LIMIT 1),
       'Saya merasa cemas ketika harus memulai hal baru. Apakah ada yang punya cara sederhana untuk menenangkan diri?',
       NULL, TRUE, NOW() - INTERVAL 1 DAY
FROM users u
WHERE u.username = 'postinger' AND u.role = 'postinger'
  AND NOT EXISTS (
      SELECT 1 FROM posts p
      WHERE p.user_id = u.id
        AND p.content = 'Saya merasa cemas ketika harus memulai hal baru. Apakah ada yang punya cara sederhana untuk menenangkan diri?'
  );

INSERT INTO posts (user_id, category_id, content, image, is_anonymous, created_at)
SELECT u.id, (SELECT c.id FROM categories c WHERE c.name = 'Diskusi Umum' ORDER BY c.id LIMIT 1),
       'Apa kebiasaan kecil yang membantu kalian menjaga rutinitas saat sedang banyak pikiran?',
       NULL, FALSE, NOW() - INTERVAL 12 HOUR
FROM users u
WHERE u.username = 'postinger2' AND u.role = 'postinger'
  AND NOT EXISTS (
      SELECT 1 FROM posts p
      WHERE p.user_id = u.id
        AND p.content = 'Apa kebiasaan kecil yang membantu kalian menjaga rutinitas saat sedang banyak pikiran?'
  );

INSERT INTO comments (post_id, user_id, comment_text, created_at)
SELECT p.id, u.id, 'Terima kasih sudah berbagi. Menulis beberapa kalimat tanpa menghakimi diri sendiri juga bisa menjadi awal yang baik.', NOW() - INTERVAL 1 DAY
FROM posts p
JOIN users owner ON owner.id = p.user_id AND owner.username = 'postinger'
JOIN users u ON u.username = 'postinger2'
WHERE p.content = 'Akhir-akhir ini saya mencoba menulis jurnal singkat setiap malam. Rasanya membantu saya memahami emosi yang muncul sepanjang hari.'
  AND NOT EXISTS (
      SELECT 1 FROM comments c
      WHERE c.post_id = p.id AND c.user_id = u.id
        AND c.comment_text = 'Terima kasih sudah berbagi. Menulis beberapa kalimat tanpa menghakimi diri sendiri juga bisa menjadi awal yang baik.'
  );

INSERT INTO comments (post_id, user_id, comment_text, created_at)
SELECT p.id, u.id, 'Saya biasanya mencoba menarik napas perlahan dan fokus pada satu hal yang bisa dilakukan sekarang.', NOW() - INTERVAL 18 HOUR
FROM posts p
JOIN users owner ON owner.id = p.user_id AND owner.username = 'postinger'
JOIN users u ON u.username = 'spesialis'
WHERE p.content = 'Saya merasa cemas ketika harus memulai hal baru. Apakah ada yang punya cara sederhana untuk menenangkan diri?'
  AND NOT EXISTS (
      SELECT 1 FROM comments c
      WHERE c.post_id = p.id AND c.user_id = u.id
        AND c.comment_text = 'Saya biasanya mencoba menarik napas perlahan dan fokus pada satu hal yang bisa dilakukan sekarang.'
  );

INSERT IGNORE INTO likes (user_id, post_id, created_at)
SELECT u.id, p.id, NOW() - INTERVAL 20 HOUR
FROM users u
JOIN posts p ON p.content = 'Akhir-akhir ini saya mencoba menulis jurnal singkat setiap malam. Rasanya membantu saya memahami emosi yang muncul sepanjang hari.'
JOIN users owner ON owner.id = p.user_id AND owner.username = 'postinger'
WHERE u.username = 'postinger2';

INSERT IGNORE INTO likes (user_id, post_id, created_at)
SELECT u.id, p.id, NOW() - INTERVAL 16 HOUR
FROM users u
JOIN posts p ON p.content = 'Apa kebiasaan kecil yang membantu kalian menjaga rutinitas saat sedang banyak pikiran?'
JOIN users owner ON owner.id = p.user_id AND owner.username = 'postinger2'
WHERE u.username = 'spesialis';

INSERT IGNORE INTO follows (follower_id, following_id, created_at)
SELECT follower.id, followed.id, NOW() - INTERVAL 2 DAY
FROM users follower
JOIN users followed ON followed.username = 'spesialis'
WHERE follower.username = 'postinger';

INSERT IGNORE INTO follows (follower_id, following_id, created_at)
SELECT follower.id, followed.id, NOW() - INTERVAL 1 DAY
FROM users follower
JOIN users followed ON followed.username = 'postinger'
WHERE follower.username = 'postinger2';

INSERT INTO reports (reporter_id, reported_type, reported_id, reason, status, created_at)
SELECT reporter.id, 'post', p.id, 'Contoh laporan untuk menguji daftar moderasi.', 'menunggu', NOW() - INTERVAL 3 HOUR
FROM users reporter
JOIN posts p ON p.content = 'Apa kebiasaan kecil yang membantu kalian menjaga rutinitas saat sedang banyak pikiran?'
JOIN users owner ON owner.id = p.user_id AND owner.username = 'postinger2'
WHERE reporter.username = 'postinger'
  AND NOT EXISTS (
      SELECT 1 FROM reports r
      WHERE r.reporter_id = reporter.id AND r.reported_type = 'post' AND r.reported_id = p.id
        AND r.reason = 'Contoh laporan untuk menguji daftar moderasi.'
  );

INSERT INTO reports (reporter_id, reported_type, reported_id, reason, status, created_at)
SELECT reporter.id, 'comment', c.id, 'Contoh laporan yang sedang ditinjau admin.', 'diproses', NOW() - INTERVAL 2 HOUR
FROM users reporter
JOIN comments c ON c.comment_text = 'Terima kasih sudah berbagi. Menulis beberapa kalimat tanpa menghakimi diri sendiri juga bisa menjadi awal yang baik.'
JOIN users comment_author ON comment_author.id = c.user_id AND comment_author.username = 'postinger2'
JOIN posts p ON p.id = c.post_id
JOIN users post_author ON post_author.id = p.user_id AND post_author.username = 'postinger'
WHERE reporter.username = 'postinger'
  AND NOT EXISTS (
      SELECT 1 FROM reports r
      WHERE r.reporter_id = reporter.id AND r.reported_type = 'comment' AND r.reported_id = c.id
        AND r.reason = 'Contoh laporan yang sedang ditinjau admin.'
  );

INSERT INTO reports (reporter_id, reported_type, reported_id, reason, status, created_at)
SELECT reporter.id, 'user', target.id, 'Contoh laporan selesai untuk menguji filter status.', 'selesai', NOW() - INTERVAL 1 DAY
FROM users reporter
JOIN users target ON target.username = 'spesialis'
WHERE reporter.username = 'postinger2'
  AND NOT EXISTS (
      SELECT 1 FROM reports r
      WHERE r.reporter_id = reporter.id AND r.reported_type = 'user' AND r.reported_id = target.id
        AND r.reason = 'Contoh laporan selesai untuk menguji filter status.'
  );

INSERT INTO messages (sender_id, receiver_id, message, is_read, created_at)
SELECT sender.id, receiver.id, 'Halo, saya ingin bertanya tentang jadwal konsultasi yang tersedia.', TRUE, NOW() - INTERVAL 2 HOUR
FROM users sender
JOIN users receiver ON receiver.username = 'spesialis'
WHERE sender.username = 'postinger'
  AND NOT EXISTS (
      SELECT 1 FROM messages m
      WHERE m.sender_id = sender.id AND m.receiver_id = receiver.id
        AND m.message = 'Halo, saya ingin bertanya tentang jadwal konsultasi yang tersedia.'
  );

INSERT INTO messages (sender_id, receiver_id, message, is_read, created_at)
SELECT sender.id, receiver.id, 'Silakan lihat jadwal yang tersedia di halaman spesialis. Saya akan membalas pertanyaan Anda di sini.', FALSE, NOW() - INTERVAL 1 HOUR
FROM users sender
JOIN users receiver ON receiver.username = 'postinger'
WHERE sender.username = 'spesialis'
  AND NOT EXISTS (
      SELECT 1 FROM messages m
      WHERE m.sender_id = sender.id AND m.receiver_id = receiver.id
        AND m.message = 'Silakan lihat jadwal yang tersedia di halaman spesialis. Saya akan membalas pertanyaan Anda di sini.'
  );

INSERT INTO notifications (user_id, actor_id, type, reference_id, is_read, created_at)
SELECT recipient.id, actor.id, 'comment', p.id, FALSE, NOW() - INTERVAL 1 DAY
FROM users recipient
JOIN posts p ON p.content = 'Akhir-akhir ini saya mencoba menulis jurnal singkat setiap malam. Rasanya membantu saya memahami emosi yang muncul sepanjang hari.'
JOIN users owner ON owner.id = p.user_id AND owner.username = 'postinger'
JOIN users actor ON actor.username = 'postinger2'
WHERE recipient.username = 'postinger'
  AND NOT EXISTS (
      SELECT 1 FROM notifications n
      WHERE n.user_id = recipient.id AND n.actor_id = actor.id AND n.type = 'comment' AND n.reference_id = p.id
  );

INSERT INTO notifications (user_id, actor_id, type, reference_id, is_read, created_at)
SELECT recipient.id, actor.id, 'follow', NULL, TRUE, NOW() - INTERVAL 20 HOUR
FROM users recipient
JOIN users actor ON actor.username = 'postinger2'
WHERE recipient.username = 'spesialis'
  AND NOT EXISTS (
      SELECT 1 FROM notifications n
      WHERE n.user_id = recipient.id AND n.actor_id = actor.id AND n.type = 'follow' AND n.reference_id IS NULL
  );

INSERT INTO schedules (spesialis_id, available_date, start_time, end_time, price_amount, status)
SELECT u.id, CURDATE() + INTERVAL 2 DAY, '10:00:00', '11:00:00', 150000, 'available'
FROM users u
WHERE u.username = 'spesialis'
  AND NOT EXISTS (
      SELECT 1 FROM schedules s
      WHERE s.spesialis_id = u.id AND s.available_date = CURDATE() + INTERVAL 2 DAY
        AND s.start_time = '10:00:00' AND s.end_time = '11:00:00'
  );

INSERT INTO schedules (spesialis_id, available_date, start_time, end_time, price_amount, status)
SELECT u.id, CURDATE() + INTERVAL 3 DAY, '13:00:00', '14:00:00', 200000, 'held'
FROM users u
WHERE u.username = 'spesialis'
  AND NOT EXISTS (
      SELECT 1 FROM schedules s
      WHERE s.spesialis_id = u.id AND s.available_date = CURDATE() + INTERVAL 3 DAY
        AND s.start_time = '13:00:00' AND s.end_time = '14:00:00'
  );

INSERT INTO schedules (spesialis_id, available_date, start_time, end_time, price_amount, status)
SELECT u.id, CURDATE() + INTERVAL 4 DAY, '15:00:00', '16:00:00', 175000, 'held'
FROM users u
WHERE u.username = 'spesialis'
  AND NOT EXISTS (
      SELECT 1 FROM schedules s
      WHERE s.spesialis_id = u.id AND s.available_date = CURDATE() + INTERVAL 4 DAY
        AND s.start_time = '15:00:00' AND s.end_time = '16:00:00'
  );

INSERT INTO schedules (spesialis_id, available_date, start_time, end_time, price_amount, status)
SELECT u.id, CURDATE() + INTERVAL 5 DAY, '10:00:00', '11:00:00', 150000, 'booked'
FROM users u
WHERE u.username = 'spesialis'
  AND NOT EXISTS (
      SELECT 1 FROM schedules s
      WHERE s.spesialis_id = u.id AND s.available_date = CURDATE() + INTERVAL 5 DAY
        AND s.start_time = '10:00:00' AND s.end_time = '11:00:00'
  );

INSERT INTO schedules (spesialis_id, available_date, start_time, end_time, price_amount, status)
SELECT u.id, CURDATE() + INTERVAL 6 DAY, '10:00:00', '11:00:00', 125000, 'available'
FROM users u
WHERE u.username = 'spesialis'
  AND NOT EXISTS (
      SELECT 1 FROM schedules s
      WHERE s.spesialis_id = u.id AND s.available_date = CURDATE() + INTERVAL 6 DAY
        AND s.start_time = '10:00:00' AND s.end_time = '11:00:00'
  );

INSERT INTO bookings (postinger_id, schedule_id, status, payment_status, price_amount,
                      platform_fee_rate_bps, platform_fee_amount, total_amount,
                      specialist_response_deadline, payment_deadline, notes, created_at)
SELECT customer.id, s.id, 'pending_specialist', 'unpaid', 200000, 550, 11000, 211000,
       LEAST(DATE_ADD(NOW(), INTERVAL 12 HOUR), DATE_SUB(TIMESTAMP(s.available_date, s.start_time), INTERVAL 1 HOUR)),
       NULL, 'Data uji: menunggu respons spesialis.', NOW() - INTERVAL 2 HOUR
FROM users customer
JOIN users specialist ON specialist.username = 'spesialis'
JOIN schedules s ON s.spesialis_id = specialist.id
WHERE customer.username = 'postinger'
  AND s.available_date = CURDATE() + INTERVAL 3 DAY AND s.start_time = '13:00:00'
  AND NOT EXISTS (
      SELECT 1 FROM bookings b WHERE b.schedule_id = s.id AND b.postinger_id = customer.id
        AND b.notes = 'Data uji: menunggu respons spesialis.'
  );

INSERT INTO bookings (postinger_id, schedule_id, status, payment_status, price_amount,
                      platform_fee_rate_bps, platform_fee_amount, total_amount,
                      specialist_response_deadline, payment_deadline, notes, created_at)
SELECT customer.id, s.id, 'pending_payment', 'pending', 175000, 550, 9625, 184625,
       NULL, LEAST(DATE_ADD(NOW(), INTERVAL 25 MINUTE), DATE_SUB(TIMESTAMP(s.available_date, s.start_time), INTERVAL 15 MINUTE)),
       'Data uji: menunggu pembayaran simulasi.', NOW() - INTERVAL 5 MINUTE
FROM users customer
JOIN users specialist ON specialist.username = 'spesialis'
JOIN schedules s ON s.spesialis_id = specialist.id
WHERE customer.username = 'postinger'
  AND s.available_date = CURDATE() + INTERVAL 4 DAY AND s.start_time = '15:00:00'
  AND NOT EXISTS (
      SELECT 1 FROM bookings b WHERE b.schedule_id = s.id AND b.postinger_id = customer.id
        AND b.notes = 'Data uji: menunggu pembayaran simulasi.'
  );

INSERT INTO bookings (postinger_id, schedule_id, status, payment_status, price_amount,
                      platform_fee_rate_bps, platform_fee_amount, total_amount,
                      specialist_response_deadline, payment_deadline, notes, created_at)
SELECT customer.id, s.id, 'confirmed', 'paid', 150000, 550, 8250, 158250,
       NULL, NULL, 'Data uji: booking terkonfirmasi dengan pembayaran simulasi.', NOW() - INTERVAL 1 DAY
FROM users customer
JOIN users specialist ON specialist.username = 'spesialis'
JOIN schedules s ON s.spesialis_id = specialist.id
WHERE customer.username = 'postinger'
  AND s.available_date = CURDATE() + INTERVAL 5 DAY AND s.start_time = '10:00:00'
  AND NOT EXISTS (
      SELECT 1 FROM bookings b WHERE b.schedule_id = s.id AND b.postinger_id = customer.id
        AND b.notes = 'Data uji: booking terkonfirmasi dengan pembayaran simulasi.'
  );

INSERT INTO bookings (postinger_id, schedule_id, status, payment_status, price_amount,
                      platform_fee_rate_bps, platform_fee_amount, total_amount,
                      specialist_response_deadline, payment_deadline, notes, created_at)
SELECT customer.id, s.id, 'rejected', 'unpaid', 125000, 550, 6875, 131875,
       NULL, NULL, 'Data uji: booking ditolak dan slot tersedia kembali.', NOW() - INTERVAL 2 DAY
FROM users customer
JOIN users specialist ON specialist.username = 'spesialis'
JOIN schedules s ON s.spesialis_id = specialist.id
WHERE customer.username = 'postinger'
  AND s.available_date = CURDATE() + INTERVAL 6 DAY AND s.start_time = '10:00:00'
  AND NOT EXISTS (
      SELECT 1 FROM bookings b WHERE b.schedule_id = s.id AND b.postinger_id = customer.id
        AND b.notes = 'Data uji: booking ditolak dan slot tersedia kembali.'
  );
