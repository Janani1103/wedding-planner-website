-- Wedona Database Setup + Mock Data
-- Run via phpMyAdmin or: mysql -u root < setup.sql
-- Or use: http://localhost/wedding_planner/config/setup.php (recommended; creates DB + mock data)

CREATE DATABASE IF NOT EXISTS wedding_planner;
USE wedding_planner;

-- Admin table
CREATE TABLE IF NOT EXISTS admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) DEFAULT '',
    email VARCHAR(100) DEFAULT '',
    phone VARCHAR(20) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Clients table
CREATE TABLE IF NOT EXISTS clients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(15) NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Services table
CREATE TABLE IF NOT EXISTS services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    price DECIMAL(10, 2) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Bookings table
CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    service_id INT NOT NULL,
    booking_date DATE NOT NULL,
    num_guests INT NOT NULL,
    special_requests TEXT,
    status ENUM('Pending', 'Confirmed', 'Completed') DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
);

-- Contact inquiries table
CREATE TABLE IF NOT EXISTS contact_inquiries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ========== MOCK DATA ==========
-- Admin (password: admin123 - use setup.php to generate correct hash)
INSERT IGNORE INTO admin (username, password, full_name, email, phone) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin@wedona.lk', '0112345678');

-- Services
INSERT IGNORE INTO services (name, price, description) VALUES
('Venue', 150000.00, 'Beautiful wedding venue selection and booking'),
('Decoration', 75000.00, 'Elegant floral and décor arrangements'),
('Catering', 120000.00, 'Delicious menu for your special day'),
('Photography', 85000.00, 'Professional wedding photography'),
('Entertainment', 50000.00, 'Music and entertainment for your celebration');

-- Mock clients (password: client123 - use setup.php for correct hashed passwords)
INSERT IGNORE INTO clients (full_name, email, phone, password) VALUES
('John Silva', 'john@example.com', '0771234567', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('Mary Perera', 'mary@example.com', '0772345678', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('David Fernando', 'david@example.com', '0773456789', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('Emma Jayawardena', 'emma@example.com', '0774567890', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('James Wijesinghe', 'james@example.com', '0775678901', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Mock bookings (run after clients/services exist; adjust client_id/service_id if needed)
INSERT IGNORE INTO bookings (client_id, service_id, booking_date, num_guests, special_requests, status) VALUES
(1, 1, '2025-06-15', 150, 'Outdoor garden venue preferred', 'Pending'),
(1, 2, '2025-06-15', 150, 'Pastel flowers', 'Confirmed'),
(2, 3, '2025-07-20', 200, 'Buffet style', 'Confirmed'),
(2, 4, '2025-07-20', 200, 'Full day coverage', 'Pending'),
(3, 1, '2025-08-10', 80, NULL, 'Completed'),
(4, 5, '2025-09-05', 120, 'Live band requested', 'Pending'),
(5, 2, '2025-10-12', 100, NULL, 'Pending');

-- Mock contact inquiries
INSERT IGNORE INTO contact_inquiries (name, email, message) VALUES
('Samantha Costa', 'samantha@email.com', 'Interested in full wedding package for December 2025. Please send details.'),
('Michael Dias', 'michael@email.com', 'Would like to know availability for venue on 15th March 2026.'),
('Nadia Fonseka', 'nadia@email.com', 'We need photography and catering for 80 guests. Can you provide a quote?');
