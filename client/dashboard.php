<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['client_id'])) {
    header('Location: login.php');
    exit;
}

$client_id = $_SESSION['client_id'];
$conn = getDBConnection();
$msg = '';
$msg_type = 'success';
$section = $_GET['section'] ?? ($_POST['section'] ?? 'dashboard');
$booking_page = max(1, (int)($_GET['bp'] ?? $_POST['bp'] ?? 1));

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_booking'])) {
        $service_id = (int)($_POST['service_id'] ?? 0);
        $booking_date = trim($_POST['booking_date'] ?? '');
        $num_guests = (int)($_POST['num_guests'] ?? 0);
        $special_requests = trim($_POST['special_requests'] ?? '');

        if ($service_id <= 0) { $msg = 'Please select a service.'; $msg_type = 'error'; }
        elseif (empty($booking_date)) { $msg = 'Date is required.'; $msg_type = 'error'; }
        elseif (strtotime($booking_date) < strtotime('today')) { $msg = 'Date cannot be in the past.'; $msg_type = 'error'; }
        elseif ($num_guests < 1) { $msg = 'Number of guests must be at least 1.'; $msg_type = 'error'; }
        else {
            $stmt = $conn->prepare("SELECT id FROM services WHERE id = ?");
            $stmt->bind_param("i", $service_id);
            $stmt->execute();
            if ($stmt->get_result()->num_rows === 0) { $msg = 'Invalid service.'; $msg_type = 'error'; }
            else {
                $stmt = $conn->prepare("INSERT INTO bookings (client_id, service_id, booking_date, num_guests, special_requests) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("iisis", $client_id, $service_id, $booking_date, $num_guests, $special_requests);
                $stmt->execute();
                $msg = 'Booking submitted successfully! Status: Pending. We will confirm shortly.';
            }
        }
    }

    if (isset($_POST['edit_booking'])) {
        $booking_id = (int)$_POST['booking_id'];
        $booking_date = trim($_POST['booking_date'] ?? '');
        $num_guests = (int)($_POST['num_guests'] ?? 0);
        $special_requests = trim($_POST['special_requests'] ?? '');

        $row = $conn->query("SELECT id, status FROM bookings WHERE id = $booking_id AND client_id = $client_id")->fetch_assoc();
        if (!$row) { $msg = 'Booking not found.'; $msg_type = 'error'; }
        elseif ($row['status'] !== 'Pending') { $msg = 'Only pending bookings can be edited.'; $msg_type = 'error'; }
        elseif (strtotime($booking_date) < strtotime('today')) { $msg = 'Date cannot be in the past.'; $msg_type = 'error'; }
        elseif ($num_guests < 1) { $msg = 'Guests must be at least 1.'; $msg_type = 'error'; }
        else {
            $stmt = $conn->prepare("UPDATE bookings SET booking_date=?, num_guests=?, special_requests=? WHERE id=? AND client_id=? AND status='Pending'");
            $stmt->bind_param("sisii", $booking_date, $num_guests, $special_requests, $booking_id, $client_id);
            $stmt->execute();
            $msg = 'Booking updated successfully.';
        }
    }

    if (isset($_POST['cancel_booking'])) {
        $booking_id = (int)$_POST['booking_id'];
        $row = $conn->query("SELECT id, status FROM bookings WHERE id = $booking_id AND client_id = $client_id")->fetch_assoc();
        if (!$row) { $msg = 'Booking not found.'; $msg_type = 'error'; }
        elseif ($row['status'] !== 'Pending') { $msg = 'Only pending bookings can be canceled.'; $msg_type = 'error'; }
        else {
            $stmt = $conn->prepare("DELETE FROM bookings WHERE id = ? AND client_id = ?");
            $stmt->bind_param("ii", $booking_id, $client_id);
            $stmt->execute();
            $msg = 'Booking canceled.';
        }
    }

    if (isset($_POST['update_profile'])) {
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if (empty($full_name)) { $msg = 'Full name is required.'; $msg_type = 'error'; }
        elseif (!preg_match('/^[a-zA-Z\s]+$/', $full_name)) { $msg = 'Name can only contain letters and spaces.'; $msg_type = 'error'; }
        elseif (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) { $msg = 'Valid email is required.'; $msg_type = 'error'; }
        elseif (empty($phone) || !preg_match('/^\d{10}$/', preg_replace('/\s+/', '', $phone))) { $msg = 'Phone must be 10 digits.'; $msg_type = 'error'; }
        else {
            $stmt = $conn->prepare("SELECT id FROM clients WHERE email = ? AND id != ?");
            $stmt->bind_param("si", $email, $client_id);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) { $msg = 'Email already in use.'; $msg_type = 'error'; }
            else {
                $stmt = $conn->prepare("UPDATE clients SET full_name=?, email=?, phone=? WHERE id=?");
                $stmt->bind_param("sssi", $full_name, $email, $phone, $client_id);
                $stmt->execute();
                $_SESSION['client_name'] = $full_name;
                $msg = 'Profile updated successfully.';
            }
        }
    }

    if (isset($_POST['change_password'])) {
        $old = $_POST['old_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $row = $conn->query("SELECT password FROM clients WHERE id = $client_id")->fetch_assoc();
        if (!password_verify($old, $row['password'])) { $msg = 'Old password is incorrect.'; $msg_type = 'error'; }
        elseif (strlen($new) < 6 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/[0-9]/', $new)) { $msg = 'New password: min 6 chars, letters + numbers.'; $msg_type = 'error'; }
        elseif ($new !== $confirm) { $msg = 'Passwords do not match.'; $msg_type = 'error'; }
        else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE clients SET password=? WHERE id=?");
            $stmt->bind_param("si", $hash, $client_id);
            $stmt->execute();
            $msg = 'Password changed successfully.';
        }
    }
}

// Stats
$total_bookings = $conn->query("SELECT COUNT(*) as c FROM bookings WHERE client_id = $client_id")->fetch_assoc()['c'];
$upcoming_bookings = $conn->query("SELECT COUNT(*) as c FROM bookings WHERE client_id = $client_id AND booking_date >= CURDATE() AND status != 'Completed'")->fetch_assoc()['c'];
$completed_bookings = $conn->query("SELECT COUNT(*) as c FROM bookings WHERE client_id = $client_id AND status = 'Completed'")->fetch_assoc()['c'];
$pending_notifications = $conn->query("SELECT COUNT(*) as c FROM bookings WHERE client_id = $client_id AND status = 'Confirmed'")->fetch_assoc()['c'];

$client = $conn->query("SELECT * FROM clients WHERE id = $client_id")->fetch_assoc();

// Services for booking form
$services = $conn->query("SELECT * FROM services ORDER BY name");

// Bookings with pagination
$per_page = 10;
$booking_offset = ($booking_page - 1) * $per_page;
$booking_count = $conn->query("SELECT COUNT(*) as c FROM bookings WHERE client_id = $client_id")->fetch_assoc()['c'];
$booking_total_pages = ceil($booking_count / $per_page);

$bookings = $conn->query("
    SELECT b.*, s.name as service_name, s.price 
    FROM bookings b 
    JOIN services s ON b.service_id = s.id 
    WHERE b.client_id = $client_id 
    ORDER BY (CASE WHEN b.booking_date >= CURDATE() THEN 0 ELSE 1 END), b.booking_date ASC
    LIMIT $per_page OFFSET $booking_offset
");

// Recent bookings (last 3)
$recent_bookings = $conn->query("
    SELECT b.*, s.name as service_name 
    FROM bookings b 
    JOIN services s ON b.service_id = s.id 
    WHERE b.client_id = $client_id 
    ORDER BY b.booking_date DESC 
    LIMIT 3
");

$conn->close();

$page_title = 'Client Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Wedona</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="assets/client.css">
</head>
<body>
<div class="client-layout">
    <aside class="client-sidebar">
        <div class="logo"><span>Wedona</span></div>
        <nav>
            <a href="?section=dashboard" class="<?php echo $section==='dashboard'?'active':''; ?>">
                <span class="icon">🏠</span><span>Dashboard</span>
            </a>
            <a href="?section=book" class="<?php echo $section==='book'?'active':''; ?>">
                <span class="icon">📅</span><span>Book Services</span>
            </a>
            <a href="?section=bookings" class="<?php echo $section==='bookings'?'active':''; ?>">
                <span class="icon">📋</span><span>My Bookings</span>
            </a>
            <a href="?section=profile" class="<?php echo $section==='profile'?'active':''; ?>">
                <span class="icon">👤</span><span>Profile</span>
            </a>
            <a href="logout.php"><span class="icon">🚪</span><span>Logout</span></a>
        </nav>
    </aside>

    <main class="client-main">
        <header class="client-topbar">
            <div class="welcome">
                Hello, <strong><?php echo htmlspecialchars($_SESSION['client_name']); ?></strong>! Welcome back.
            </div>
            <div class="notifications">
                <?php if ($pending_notifications > 0): ?>
                    <span class="notification-badge"><?php echo $pending_notifications; ?> confirmed</span>
                <?php endif; ?>
            </div>
        </header>

        <div class="client-content">
            <?php if ($msg): ?>
                <div class="<?php echo $msg_type==='error'?'error-msg':'success-msg'; ?> mb-2"><?php echo htmlspecialchars($msg); ?></div>
            <?php endif; ?>

            <?php if ($section === 'dashboard'): ?>
            <h1 style="margin-bottom:1.5rem; color:var(--client-blue);">Dashboard</h1>
            <div class="client-summary-cards">
                <div class="client-summary-card">
                    <div class="number"><?php echo $total_bookings; ?></div>
                    <div class="label">Total Bookings</div>
                </div>
                <div class="client-summary-card">
                    <div class="number"><?php echo $upcoming_bookings; ?></div>
                    <div class="label">Upcoming Bookings</div>
                </div>
                <div class="client-summary-card">
                    <div class="number"><?php echo $completed_bookings; ?></div>
                    <div class="label">Completed Bookings</div>
                </div>
            </div>

            <div class="client-quick-actions">
                <a href="?section=book" class="btn btn-gold">Book a Service</a>
                <a href="?section=bookings" class="btn btn-outline">View My Bookings</a>
                <a href="?section=profile" class="btn btn-outline">Edit Profile</a>
            </div>

            <?php if ($pending_notifications > 0): ?>
            <div class="client-alert success">
                You have <?php echo $pending_notifications; ?> confirmed booking(s)! View My Bookings for details.
            </div>
            <?php endif; ?>

            <div class="client-card">
                <h2>Recent Bookings (Last 3)</h2>
                <?php if ($recent_bookings->num_rows > 0): ?>
                <table class="client-table">
                    <thead><tr><th>Service</th><th>Date</th><th>Guests</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php while ($rb = $recent_bookings->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($rb['service_name']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($rb['booking_date'])); ?></td>
                            <td><?php echo $rb['num_guests']; ?></td>
                            <td><span class="status-badge status-<?php echo strtolower($rb['status']); ?>"><?php echo $rb['status']; ?></span></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p>No bookings yet. <a href="?section=book">Book a service</a> to get started!</p>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php if ($section === 'book'): ?>
            <h1 style="margin-bottom:1.5rem; color:var(--client-blue);">Book a Service</h1>
            <div class="client-card" style="max-width:600px;">
                <form method="POST" id="booking-form">
                    <input type="hidden" name="add_booking" value="1">
                    <input type="hidden" name="section" value="book">
                    <div class="form-group">
                        <label for="service_id">Select Service *</label>
                        <select id="service_id" name="service_id" required>
                            <option value="">-- Choose a service --</option>
                            <?php $services->data_seek(0); while ($s = $services->fetch_assoc()): ?>
                                <option value="<?php echo $s['id']; ?>" data-price="<?php echo $s['price']; ?>"><?php echo htmlspecialchars($s['name']); ?></option>
                            <?php endwhile; ?>
                        </select>
                        <div class="service-price-display" id="price-display"></div>
                    </div>
                    <div class="form-group">
                        <label for="booking_date">Date of Event *</label>
                        <input type="date" id="booking_date" name="booking_date" required min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group">
                        <label for="num_guests">Number of Guests *</label>
                        <input type="number" id="num_guests" name="num_guests" required min="1">
                    </div>
                    <div class="form-group">
                        <label for="special_requests">Special Requests (optional)</label>
                        <textarea id="special_requests" name="special_requests"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Submit Booking</button>
                </form>
            </div>
            <script>
            document.getElementById('service_id').addEventListener('change', function() {
                const opt = this.options[this.selectedIndex];
                const price = opt.dataset.price;
                const el = document.getElementById('price-display');
                el.textContent = price ? 'LKR ' + parseFloat(price).toLocaleString('en-US', {maximumFractionDigits: 0}) : '';
            });
            document.getElementById('booking-form').addEventListener('submit', function(e) {
                const date = document.getElementById('booking_date').value;
                const guests = parseInt(document.getElementById('num_guests').value);
                if (date && new Date(date) < new Date(new Date().setHours(0,0,0,0))) {
                    e.preventDefault();
                    alert('Date cannot be in the past.');
                    return false;
                }
                if (guests < 1) { e.preventDefault(); alert('Guests must be at least 1.'); return false; }
            });
            </script>
            <?php endif; ?>

            <?php if ($section === 'bookings'): ?>
            <h1 style="margin-bottom:1.5rem; color:var(--client-blue);">My Bookings</h1>
            <div class="client-card">
                <?php if ($bookings->num_rows > 0): ?>
                <table class="client-table">
                    <thead>
                        <tr><th>ID</th><th>Service</th><th>Date</th><th>Guests</th><th>Requests</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php while ($b = $bookings->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $b['id']; ?></td>
                            <td><?php echo htmlspecialchars($b['service_name']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($b['booking_date'])); ?></td>
                            <td><?php echo $b['num_guests']; ?></td>
                            <td><?php echo htmlspecialchars(substr($b['special_requests'] ?? '', 0, 30)); ?></td>
                            <td><span class="status-badge status-<?php echo strtolower($b['status']); ?>"><?php echo $b['status']; ?></span></td>
                            <td>
                                <div class="actions">
                                    <button type="button" class="btn-action btn-view" onclick="viewBooking(<?php echo htmlspecialchars(json_encode($b)); ?>)">View</button>
                                    <?php if ($b['status'] === 'Pending'): ?>
                                    <button type="button" class="btn-action btn-edit" onclick="editBooking(<?php echo htmlspecialchars(json_encode($b)); ?>)">Edit</button>
                                    <form method="POST" style="display:inline" onsubmit="return confirm('Cancel this booking?');">
                                        <input type="hidden" name="booking_id" value="<?php echo $b['id']; ?>">
                                        <input type="hidden" name="cancel_booking" value="1">
                                        <input type="hidden" name="section" value="bookings">
                                        <input type="hidden" name="bp" value="<?php echo $booking_page; ?>">
                                        <button type="submit" class="btn-action btn-cancel">Cancel</button>
                                    </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php if ($booking_total_pages > 1): ?>
                <div class="client-pagination">
                    <?php for ($i = 1; $i <= $booking_total_pages; $i++): ?>
                        <a href="?section=bookings&bp=<?php echo $i; ?>" class="<?php echo $i==$booking_page?'current':''; ?>"><?php echo $i; ?></a>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
                <?php else: ?>
                <p>No bookings yet. <a href="?section=book">Book a service</a>!</p>
                <?php endif; ?>
            </div>

            <div class="client-card" id="booking-modal" style="display:none;">
                <h2 id="booking-modal-title">Booking Details</h2>
                <div id="booking-modal-content"></div>
                <button type="button" class="btn btn-outline mt-2" onclick="document.getElementById('booking-modal').style.display='none'">Close</button>
            </div>

            <div class="client-card" id="booking-edit-form" style="display:none;">
                <h2>Edit Booking</h2>
                <form method="POST">
                    <input type="hidden" name="edit_booking" value="1">
                    <input type="hidden" name="section" value="bookings">
                    <input type="hidden" name="bp" value="<?php echo $booking_page; ?>">
                    <input type="hidden" name="booking_id" id="edit_booking_id">
                    <div class="form-group">
                        <label>Date *</label>
                        <input type="date" name="booking_date" id="edit_booking_date" required min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group">
                        <label>Number of Guests *</label>
                        <input type="number" name="num_guests" id="edit_num_guests" required min="1">
                    </div>
                    <div class="form-group">
                        <label>Special Requests</label>
                        <textarea name="special_requests" id="edit_special_requests"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Update</button>
                    <button type="button" class="btn btn-outline" onclick="document.getElementById('booking-edit-form').style.display='none'">Cancel</button>
                </form>
            </div>
            <script>
            function viewBooking(b) {
                document.getElementById('booking-modal-title').textContent = 'Booking Details';
                document.getElementById('booking-modal-content').innerHTML = 
                    '<p><strong>ID:</strong> ' + b.id + '</p>' +
                    '<p><strong>Service:</strong> ' + b.service_name + '</p>' +
                    '<p><strong>Date:</strong> ' + b.booking_date + '</p>' +
                    '<p><strong>Guests:</strong> ' + b.num_guests + '</p>' +
                    '<p><strong>Status:</strong> ' + b.status + '</p>' +
                    '<p><strong>Requests:</strong> ' + (b.special_requests || '-') + '</p>';
                document.getElementById('booking-modal').style.display = 'block';
            }
            function editBooking(b) {
                document.getElementById('edit_booking_id').value = b.id;
                document.getElementById('edit_booking_date').value = b.booking_date;
                document.getElementById('edit_num_guests').value = b.num_guests;
                document.getElementById('edit_special_requests').value = b.special_requests || '';
                document.getElementById('booking-edit-form').style.display = 'block';
            }
            </script>
            <?php endif; ?>

            <?php if ($section === 'profile'): ?>
            <h1 style="margin-bottom:1.5rem; color:var(--client-blue);">Profile</h1>
            <div class="client-card" style="max-width:600px;">
                <h2>Update Personal Info</h2>
                <form method="POST">
                    <input type="hidden" name="update_profile" value="1">
                    <input type="hidden" name="section" value="profile">
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="full_name" required pattern="[A-Za-z\s]+" value="<?php echo htmlspecialchars($client['full_name']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" required value="<?php echo htmlspecialchars($client['email']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Phone *</label>
                        <input type="tel" name="phone" required maxlength="10" pattern="\d{10}" value="<?php echo htmlspecialchars($client['phone']); ?>">
                    </div>
                    <button type="submit" class="btn btn-primary">Update Profile</button>
                </form>
            </div>
            <div class="client-card" style="max-width:600px;">
                <h2>Change Password</h2>
                <form method="POST">
                    <input type="hidden" name="change_password" value="1">
                    <input type="hidden" name="section" value="profile">
                    <div class="form-group">
                        <label>Old Password *</label>
                        <input type="password" name="old_password" required>
                    </div>
                    <div class="form-group">
                        <label>New Password *</label>
                        <input type="password" name="new_password" required minlength="6">
                    </div>
                    <div class="form-group">
                        <label>Confirm Password *</label>
                        <input type="password" name="confirm_password" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Change Password</button>
                </form>
            </div>
            <?php endif; ?>
        </div>
    </main>
</div>
</body>
</html>
