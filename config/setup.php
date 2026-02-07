<?php
/**
 * Run this file once to set up the database
 * Access: http://localhost/wedding_planner/config/setup.php
 */
$conn = new mysqli('localhost', 'root', '');
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$conn->query("CREATE DATABASE IF NOT EXISTS wedding_planner");
$conn->select_db("wedding_planner");

$conn->query("CREATE TABLE IF NOT EXISTS admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) DEFAULT '',
    email VARCHAR(100) DEFAULT '',
    phone VARCHAR(20) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
// Add profile columns to existing admin table (for upgrades)
$cols = $conn->query("SHOW COLUMNS FROM admin LIKE 'full_name'");
if ($cols && $cols->num_rows == 0) {
    $conn->query("ALTER TABLE admin ADD COLUMN full_name VARCHAR(100) DEFAULT '' AFTER password");
    $conn->query("ALTER TABLE admin ADD COLUMN email VARCHAR(100) DEFAULT '' AFTER full_name");
    $conn->query("ALTER TABLE admin ADD COLUMN phone VARCHAR(20) DEFAULT '' AFTER email");
}

$conn->query("CREATE TABLE IF NOT EXISTS clients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(15) NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$conn->query("CREATE TABLE IF NOT EXISTS services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    price DECIMAL(10, 2) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$conn->query("CREATE TABLE IF NOT EXISTS bookings (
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
)");

$conn->query("CREATE TABLE IF NOT EXISTS contact_inquiries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Insert default admin (username: admin, password: admin123)
$adminPass = password_hash('admin123', PASSWORD_DEFAULT);
$stmt = $conn->prepare("INSERT IGNORE INTO admin (username, password, full_name, email, phone) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("sssss", $u, $p, $fn, $em, $ph);
$u = 'admin';
$p = $adminPass;
$fn = 'Administrator';
$em = 'admin@wedona.lk';
$ph = '0112345678';
$stmt->execute();
$stmt->close();
$conn->query("UPDATE admin SET full_name='Administrator', email='admin@wedona.lk', phone='0112345678' WHERE username='admin'");

// Insert default services
$services = [
    ['Venue', 150000.00, 'Beautiful wedding venue selection and booking'],
    ['Decoration', 75000.00, 'Elegant floral and décor arrangements'],
    ['Catering', 120000.00, 'Delicious menu for your special day'],
    ['Photography', 85000.00, 'Professional wedding photography'],
    ['Entertainment', 50000.00, 'Music and entertainment for your celebration']
];
$stmt = $conn->prepare("INSERT IGNORE INTO services (name, price, description) VALUES (?, ?, ?)");
foreach ($services as $s) {
    $stmt->bind_param("sds", $s[0], $s[1], $s[2]);
    $stmt->execute();
}
$stmt->close();

// Mock clients (password: client123 for all)
$clientPass = password_hash('client123', PASSWORD_DEFAULT);
$clients = [
    ['John Silva', 'john@example.com', '0771234567'],
    ['Mary Perera', 'mary@example.com', '0772345678'],
    ['David Fernando', 'david@example.com', '0773456789'],
    ['Emma Jayawardena', 'emma@example.com', '0774567890'],
    ['James Wijesinghe', 'james@example.com', '0775678901'],
];
$stmt = $conn->prepare("INSERT IGNORE INTO clients (full_name, email, phone, password) VALUES (?, ?, ?, ?)");
foreach ($clients as $c) {
    $stmt->bind_param("ssss", $c[0], $c[1], $c[2], $clientPass);
    $stmt->execute();
}
$stmt->close();

// Mock bookings (only if no bookings exist)
$count = $conn->query("SELECT COUNT(*) as n FROM bookings")->fetch_assoc()['n'];
if ($count == 0) {
    $clientIds = [];
    $emails = array_column($clients, 1);
    foreach ($emails as $email) {
        $r = $conn->query("SELECT id FROM clients WHERE email = '" . $conn->real_escape_string($email) . "' LIMIT 1");
        if ($r && $row = $r->fetch_assoc()) $clientIds[$email] = $row['id'];
    }
    $bookings = [
        ['john@example.com', 1, '2025-06-15', 150, 'Outdoor garden venue preferred', 'Pending'],
        ['john@example.com', 2, '2025-06-15', 150, 'Pastel flowers', 'Confirmed'],
        ['mary@example.com', 3, '2025-07-20', 200, 'Buffet style', 'Confirmed'],
        ['mary@example.com', 4, '2025-07-20', 200, 'Full day coverage', 'Pending'],
        ['david@example.com', 1, '2025-08-10', 80, null, 'Completed'],
        ['emma@example.com', 5, '2025-09-05', 120, 'Live band requested', 'Pending'],
        ['james@example.com', 2, '2025-10-12', 100, null, 'Pending'],
    ];
    $stmt = $conn->prepare("INSERT INTO bookings (client_id, service_id, booking_date, num_guests, special_requests, status) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($bookings as $b) {
        $cid = $clientIds[$b[0]] ?? null;
        if (!$cid) continue;
        $stmt->bind_param("iisiss", $cid, $b[1], $b[2], $b[3], $b[4], $b[5]);
        $stmt->execute();
    }
    $stmt->close();
}

// Mock contact inquiries (only if none exist)
$count = $conn->query("SELECT COUNT(*) as n FROM contact_inquiries")->fetch_assoc()['n'];
if ($count == 0) {
    $inquiries = [
        ['Samantha Costa', 'samantha@email.com', 'Interested in full wedding package for December 2025. Please send details.'],
        ['Michael Dias', 'michael@email.com', 'Would like to know availability for venue on 15th March 2026.'],
        ['Nadia Fonseka', 'nadia@email.com', 'We need photography and catering for 80 guests. Can you provide a quote?'],
    ];
    $stmt = $conn->prepare("INSERT INTO contact_inquiries (name, email, message) VALUES (?, ?, ?)");
    foreach ($inquiries as $i) {
        $stmt->bind_param("sss", $i[0], $i[1], $i[2]);
        $stmt->execute();
    }
    $stmt->close();
}

$conn->close();
echo "Database setup complete with mock data!<br>";
echo "Admin: username <b>admin</b>, password <b>admin123</b><br>";
echo "Sample clients: john@example.com, mary@example.com, etc. — password <b>client123</b><br>";
echo "<a href='../index.php'>Go to Home</a>";
?>
