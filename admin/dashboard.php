<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$conn = getDBConnection();
$msg = '';
$msg_type = 'success';
$section = $_GET['section'] ?? 'dashboard';

// Get admin info (with fallback if columns don't exist)
$admin_row = $conn->query("SELECT * FROM admin WHERE id = " . (int)$_SESSION['admin_id'])->fetch_assoc();
$admin_name = isset($admin_row['full_name']) && $admin_row['full_name'] ? $admin_row['full_name'] : ($admin_row['username'] ?? 'Admin');
$admin_email = $admin_row['email'] ?? '';
$admin_phone = $admin_row['phone'] ?? '';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_service'])) {
        $name = trim($_POST['name'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $desc = trim($_POST['description'] ?? '');
        if (!$name || !$desc) { $msg = 'Name and description are required.'; $msg_type = 'error'; }
        elseif ($price <= 0) { $msg = 'Price must be greater than 0.'; $msg_type = 'error'; }
        else {
            $stmt = $conn->prepare("SELECT id FROM services WHERE name = ?");
            $stmt->bind_param("s", $name);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) { $msg = 'Service name already exists.'; $msg_type = 'error'; }
            else {
                $stmt = $conn->prepare("INSERT INTO services (name, price, description) VALUES (?, ?, ?)");
                $stmt->bind_param("sds", $name, $price, $desc);
                $stmt->execute();
                $msg = 'Service added successfully.';
            }
        }
    }
    if (isset($_POST['edit_service'])) {
        $id = (int)$_POST['service_id'];
        $name = trim($_POST['name'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $desc = trim($_POST['description'] ?? '');
        $stmt = $conn->prepare("UPDATE services SET name=?, price=?, description=? WHERE id=?");
        $stmt->bind_param("sdsi", $name, $price, $desc, $id);
        $stmt->execute();
        $msg = 'Service updated.';
    }
    if (isset($_POST['delete_service'])) {
        $id = (int)$_POST['service_id'];
        $check = $conn->query("SELECT COUNT(*) as c FROM bookings WHERE service_id = $id")->fetch_assoc()['c'];
        if ($check > 0) { $msg = 'Cannot delete: service has existing bookings.'; $msg_type = 'error'; }
        else { $conn->query("DELETE FROM services WHERE id = $id"); $msg = 'Service deleted.'; }
    }
    if (isset($_POST['update_booking_status'])) {
        $id = (int)$_POST['booking_id'];
        $status = $_POST['status'];
        $row = $conn->query("SELECT booking_date FROM bookings WHERE id = $id")->fetch_assoc();
        if ($status === 'Completed' && $row && strtotime($row['booking_date']) > time()) {
            $msg = 'Cannot mark as Completed: date is in the future.'; $msg_type = 'error';
        } else {
            $stmt = $conn->prepare("UPDATE bookings SET status=? WHERE id=?");
            $stmt->bind_param("si", $status, $id);
            $stmt->execute();
            $msg = 'Booking status updated.';
        }
    }
    if (isset($_POST['delete_booking'])) {
        $id = (int)$_POST['booking_id'];
        $row = $conn->query("SELECT status, booking_date FROM bookings WHERE id = $id")->fetch_assoc();
        if ($row && $row['status'] === 'Completed') {
            $msg = 'Cannot delete completed booking without confirmation.'; $msg_type = 'error';
        } else {
            $conn->query("DELETE FROM bookings WHERE id = $id");
            $msg = 'Booking deleted.';
        }
    }
    if (isset($_POST['delete_client'])) {
        $id = (int)$_POST['client_id'];
        $confirm = $_POST['confirm_delete'] ?? '';
        $bookings_count = $conn->query("SELECT COUNT(*) as c FROM bookings WHERE client_id = $id")->fetch_assoc()['c'];
        if ($bookings_count > 0 && $confirm !== 'yes') {
            $msg = 'Client has active bookings. Add confirm_delete=yes to force delete.'; $msg_type = 'error';
        } else {
            $conn->query("DELETE FROM clients WHERE id = $id");
            $msg = 'Client deleted.';
        }
    }
    if (isset($_POST['edit_client'])) {
        $id = (int)$_POST['client_id'];
        $name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $stmt = $conn->prepare("SELECT id FROM clients WHERE email=? AND id!=?");
        $stmt->bind_param("si", $email, $id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) { $msg = 'Email already in use.'; $msg_type = 'error'; }
        else {
            $stmt = $conn->prepare("UPDATE clients SET full_name=?, email=?, phone=? WHERE id=?");
            $stmt->bind_param("sssi", $name, $email, $phone, $id);
            $stmt->execute();
            $msg = 'Client updated.';
        }
    }
    if (isset($_POST['update_profile'])) {
        $name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $aid = (int)$_SESSION['admin_id'];
        $cols = $conn->query("SHOW COLUMNS FROM admin LIKE 'full_name'");
        if ($cols && $cols->num_rows > 0) {
            $stmt = $conn->prepare("UPDATE admin SET full_name=?, email=?, phone=? WHERE id=?");
            $stmt->bind_param("sssi", $name, $email, $phone, $aid);
            $stmt->execute();
            $admin_name = $name;
            $admin_email = $email;
            $admin_phone = $phone;
            $msg = 'Profile updated.';
        } else {
            $msg = 'Run config/admin_migrate.php to enable profile fields.'; $msg_type = 'error';
        }
    }
    if (isset($_POST['change_password'])) {
        $old = $_POST['old_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        $aid = (int)$_SESSION['admin_id'];
        $row = $conn->query("SELECT password FROM admin WHERE id=$aid")->fetch_assoc();
        if (!password_verify($old, $row['password'])) { $msg = 'Old password incorrect.'; $msg_type = 'error'; }
        elseif (strlen($new) < 6) { $msg = 'New password must be at least 6 characters.'; $msg_type = 'error'; }
        elseif ($new !== $confirm) { $msg = 'Passwords do not match.'; $msg_type = 'error'; }
        else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE admin SET password=? WHERE id=?");
            $stmt->bind_param("si", $hash, $aid);
            $stmt->execute();
            $msg = 'Password changed.';
        }
    }
}

// Stats for dashboard
$total_clients = $conn->query("SELECT COUNT(*) as c FROM clients")->fetch_assoc()['c'];
$total_bookings = $conn->query("SELECT COUNT(*) as c FROM bookings")->fetch_assoc()['c'];
$pending_bookings = $conn->query("SELECT COUNT(*) as c FROM bookings WHERE status='Pending'")->fetch_assoc()['c'];
$completed_bookings = $conn->query("SELECT COUNT(*) as c FROM bookings WHERE status='Completed'")->fetch_assoc()['c'];

// Search/filter params
$search = trim($_GET['search'] ?? '');
$status_filter = $_GET['status'] ?? '';
$client_page = max(1, (int)($_GET['cp'] ?? 1));
$per_page = 10;

// Clients query with search
$search_term = $search ? "%$search%" : '';
if ($search) {
    $stmt = $conn->prepare("SELECT COUNT(*) as c FROM clients WHERE full_name LIKE ? OR email LIKE ?");
    $stmt->bind_param("ss", $search_term, $search_term);
    $stmt->execute();
    $client_count = $stmt->get_result()->fetch_assoc()['c'];
} else {
    $client_count = $conn->query("SELECT COUNT(*) as c FROM clients")->fetch_assoc()['c'];
}
$client_offset = ($client_page - 1) * $per_page;

if ($search) {
    $stmt = $conn->prepare("SELECT * FROM clients WHERE full_name LIKE ? OR email LIKE ? ORDER BY created_at DESC LIMIT ? OFFSET ?");
    $stmt->bind_param("ssii", $search_term, $search_term, $per_page, $client_offset);
    $stmt->execute();
    $clients = $stmt->get_result();
} else {
    $clients = $conn->query("SELECT * FROM clients ORDER BY created_at DESC LIMIT $per_page OFFSET $client_offset");
}

// Bookings query with filter
$booking_where = [];
$booking_params = [];
$booking_types = '';
if ($status_filter) {
    $booking_where[] = "b.status = ?";
    $booking_params[] = $status_filter;
    $booking_types .= 's';
}
$booking_search = trim($_GET['bsearch'] ?? '');
if ($booking_search) {
    $bsearch = "%$booking_search%";
    $booking_where[] = "(c.full_name LIKE ? OR s.name LIKE ?)";
    $booking_params[] = $bsearch;
    $booking_params[] = $bsearch;
    $booking_types .= 'ss';
}
$where_sql = count($booking_where) ? " WHERE " . implode(" AND ", $booking_where) : "";
if (count($booking_params)) {
    $stmt = $conn->prepare("
        SELECT b.*, c.full_name, c.email, c.phone, s.name as service_name, s.price 
        FROM bookings b 
        JOIN clients c ON b.client_id = c.id 
        JOIN services s ON b.service_id = s.id 
        $where_sql
        ORDER BY b.booking_date DESC
    ");
    $stmt->bind_param($booking_types, ...$booking_params);
    $stmt->execute();
    $bookings = $stmt->get_result();
} else {
    $bookings = $conn->query("
        SELECT b.*, c.full_name, c.email, c.phone, s.name as service_name, s.price 
        FROM bookings b 
        JOIN clients c ON b.client_id = c.id 
        JOIN services s ON b.service_id = s.id 
        ORDER BY b.booking_date DESC
    ");
}

// Services with search
$svc_search = trim($_GET['svc_search'] ?? '');
$services_sql = "SELECT * FROM services";
if ($svc_search) {
    $svc_s = "%$svc_search%";
    $stmt = $conn->prepare("SELECT * FROM services WHERE name LIKE ? OR description LIKE ? ORDER BY name");
    $stmt->bind_param("ss", $svc_s, $svc_s);
    $stmt->execute();
    $services = $stmt->get_result();
} else {
    $services = $conn->query("SELECT * FROM services ORDER BY name");
}

// Recent activity
$recent_bookings = $conn->query("
    SELECT b.*, c.full_name, s.name as service_name 
    FROM bookings b 
    JOIN clients c ON b.client_id = c.id 
    JOIN services s ON b.service_id = s.id 
    ORDER BY b.created_at DESC LIMIT 5
");

// Most booked services (for charts)
$most_booked_result = $conn->query("
    SELECT s.name, COUNT(*) as cnt, s.price 
    FROM bookings b JOIN services s ON b.service_id = s.id 
    GROUP BY s.id ORDER BY cnt DESC
");
$chart_labels = [];
$chart_values = [];
while ($mb = $most_booked_result->fetch_assoc()) {
    $chart_labels[] = $mb['name'];
    $chart_values[] = (int)$mb['cnt'];
}
$confirmed_count = $total_bookings - $pending_bookings - $completed_bookings;

// Revenue (completed bookings)
$revenue = $conn->query("
    SELECT COALESCE(SUM(s.price), 0) as total 
    FROM bookings b JOIN services s ON b.service_id = s.id 
    WHERE b.status = 'Completed'
")->fetch_assoc()['total'];

// Monthly trends
$monthly = $conn->query("
    SELECT DATE_FORMAT(booking_date, '%Y-%m') as month, COUNT(*) as cnt 
    FROM bookings 
    GROUP BY month ORDER BY month DESC LIMIT 6
");

$conn->close();

$page_title = 'Admin Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Wedona</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="assets/admin.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<div class="admin-layout">
    <aside class="admin-sidebar">
        <div class="logo"><span>Wedona</span></div>
        <nav>
            <a href="?section=dashboard" class="<?php echo $section==='dashboard'?'active':''; ?>">
                <span class="icon">📊</span><span>Dashboard</span>
            </a>
            <a href="?section=clients" class="<?php echo $section==='clients'?'active':''; ?>">
                <span class="icon">👥</span><span>Clients</span>
            </a>
            <a href="?section=services" class="<?php echo $section==='services'?'active':''; ?>">
                <span class="icon">⭐</span><span>Services</span>
            </a>
            <a href="?section=bookings" class="<?php echo $section==='bookings'?'active':''; ?>">
                <span class="icon">📅</span><span>Bookings</span>
            </a>
            <a href="?section=reports" class="<?php echo $section==='reports'?'active':''; ?>">
                <span class="icon">📈</span><span>Reports</span>
            </a>
            <a href="?section=profile" class="<?php echo $section==='profile'?'active':''; ?>">
                <span class="icon">👤</span><span>Profile</span>
            </a>
            <a href="logout.php"><span class="icon">🚪</span><span>Logout</span></a>
        </nav>
    </aside>

    <main class="admin-main">
        <header class="admin-topbar">
            <div class="breadcrumb">
                <span>Admin</span> / <?php echo ucfirst($section); ?>
            </div>
            <div class="topbar-right">
                <form method="GET" action="dashboard.php" style="display:inline">
                    <input type="hidden" name="section" value="<?php echo htmlspecialchars($section); ?>">
                    <?php
                    $search_param = ($section==='clients') ? 'search' : (($section==='bookings') ? 'bsearch' : 'svc_search');
                    $search_val = $search ?: ($booking_search ?: $svc_search);
                    ?>
                    <input type="search" name="<?php echo $search_param; ?>" class="quick-search" placeholder="Quick search..." value="<?php echo htmlspecialchars($search_val); ?>">
                    <?php if ($section==='bookings'): ?><input type="hidden" name="status" value="<?php echo htmlspecialchars($status_filter); ?>"><?php endif; ?>
                </form>
                <span class="admin-name"><?php echo htmlspecialchars($admin_name); ?></span>
            </div>
        </header>

        <div class="admin-content">
            <?php if ($msg): ?>
                <div class="<?php echo $msg_type==='error'?'error-msg':'success-msg'; ?> mb-2"><?php echo htmlspecialchars($msg); ?></div>
            <?php endif; ?>

            <?php if ($section === 'dashboard'): ?>
            <h1 style="margin-bottom:1.5rem; color:var(--admin-blue);">Dashboard</h1>
            <div class="summary-cards">
                <div class="summary-card">
                    <div class="number"><?php echo $total_clients; ?></div>
                    <div class="label">Total Clients</div>
                </div>
                <div class="summary-card">
                    <div class="number"><?php echo $total_bookings; ?></div>
                    <div class="label">Total Bookings</div>
                </div>
                <div class="summary-card">
                    <div class="number"><?php echo $pending_bookings; ?></div>
                    <div class="label">Pending Bookings</div>
                </div>
                <div class="summary-card">
                    <div class="number"><?php echo $completed_bookings; ?></div>
                    <div class="label">Completed Bookings</div>
                </div>
            </div>

            <div class="quick-actions">
                <a href="?section=services" class="btn btn-gold">Add Service</a>
                <a href="?section=clients" class="btn btn-outline">View Clients</a>
                <a href="?section=bookings" class="btn btn-outline">View Bookings</a>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:1.5rem;">
                <div class="admin-card">
                    <h2>Booking Status</h2>
                    <canvas id="chartStatus" height="200"></canvas>
                </div>
                <div class="admin-card">
                    <h2>Most Booked Services</h2>
                    <canvas id="chartServices" height="200"></canvas>
                </div>
            </div>

            <div class="admin-card">
                <h2>Recent Activity (Latest 5 Bookings)</h2>
                <table class="admin-table">
                    <thead><tr><th>Client</th><th>Service</th><th>Date</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php while ($rb = $recent_bookings->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($rb['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($rb['service_name']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($rb['booking_date'])); ?></td>
                            <td><span class="status-badge status-<?php echo strtolower($rb['status']); ?>"><?php echo $rb['status']; ?></span></td>
                        </tr>
                        <?php endwhile; ?>
                        <?php if ($recent_bookings->num_rows === 0): ?><tr><td colspan="4">No bookings yet.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>

            <script>
            (function(){
                const ctx1 = document.getElementById('chartStatus')?.getContext('2d');
                if (ctx1) new Chart(ctx1, {
                    type: 'pie',
                    data: {
                        labels: ['Pending', 'Confirmed', 'Completed'],
                        datasets: [{ data: [<?php echo "$pending_bookings,$confirmed_count,$completed_bookings"; ?>], backgroundColor: ['#93c5fd','#d4edda','#bfdbfe'] }]
                    },
                    options: { responsive: true }
                });
                const ctx2 = document.getElementById('chartServices')?.getContext('2d');
                if (ctx2) new Chart(ctx2, {
                    type: 'bar',
                    data: {
                        labels: <?php echo json_encode($chart_labels); ?>,
                        datasets: [{ label: 'Bookings', data: <?php echo json_encode($chart_values); ?>, backgroundColor: 'rgba(30,58,95,0.7)' }]
                    },
                    options: { responsive: true, scales: { y: { beginAtZero: true } } }
                });
            })();
            </script>
            <?php endif; ?>

            <?php if ($section === 'clients'): ?>
            <h1 style="margin-bottom:1.5rem; color:var(--admin-blue);">Clients Management</h1>
            <div class="filter-bar">
                <form method="GET" style="display:flex; gap:0.5rem;">
                    <input type="hidden" name="section" value="clients">
                    <input type="text" name="search" placeholder="Search by name or email" value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="btn btn-gold">Search</button>
                </form>
            </div>
            <div class="admin-card">
                <table class="admin-table">
                    <thead>
                        <tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Registered</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php while ($c = $clients->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $c['id']; ?></td>
                            <td><?php echo htmlspecialchars($c['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($c['email']); ?></td>
                            <td><?php echo htmlspecialchars($c['phone']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($c['created_at'])); ?></td>
                            <td>
                                <div class="actions">
                                    <button type="button" class="btn-action btn-view" onclick="viewClient(<?php echo htmlspecialchars(json_encode($c)); ?>)">View</button>
                                    <button type="button" class="btn-action btn-edit" onclick="editClient(<?php echo htmlspecialchars(json_encode($c)); ?>)">Edit</button>
                                    <form method="POST" style="display:inline" onsubmit="return confirm('Delete this client? All their bookings will be removed.');">
                                        <input type="hidden" name="client_id" value="<?php echo $c['id']; ?>">
                                        <input type="hidden" name="delete_client" value="1">
                                        <input type="hidden" name="confirm_delete" value="yes">
                                        <button type="submit" class="btn-action btn-delete">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php
                $total_pages = ceil($client_count / $per_page);
                if ($total_pages > 1):
                ?>
                <div class="pagination">
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="?section=clients&cp=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>" class="<?php echo $i==$client_page?'current':''; ?>"><?php echo $i; ?></a>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
            </div>

            <div class="admin-card" id="client-modal" style="display:none;">
                <h2 id="client-modal-title">Client Details</h2>
                <div id="client-modal-content"></div>
                <button type="button" class="btn btn-outline mt-2" onclick="document.getElementById('client-modal').style.display='none'">Close</button>
            </div>

            <div class="admin-card" id="client-edit-form" style="display:none;">
                <h2>Edit Client</h2>
                <form method="POST">
                    <input type="hidden" name="edit_client" value="1">
                    <input type="hidden" name="client_id" id="edit_client_id">
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="full_name" id="edit_client_name" required>
                    </div>
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" id="edit_client_email" required>
                    </div>
                    <div class="form-group">
                        <label>Phone *</label>
                        <input type="tel" name="phone" id="edit_client_phone" required>
                    </div>
                    <button type="submit" class="btn btn-gold">Update</button>
                    <button type="button" class="btn btn-outline" onclick="document.getElementById('client-edit-form').style.display='none'">Cancel</button>
                </form>
            </div>
            <script>
            function viewClient(c) {
                document.getElementById('client-modal-title').textContent = 'Client Details';
                document.getElementById('client-modal-content').innerHTML = '<p><strong>ID:</strong> ' + c.id + '</p><p><strong>Name:</strong> ' + c.full_name + '</p><p><strong>Email:</strong> ' + c.email + '</p><p><strong>Phone:</strong> ' + c.phone + '</p><p><strong>Registered:</strong> ' + c.created_at + '</p>';
                document.getElementById('client-modal').style.display = 'block';
            }
            function editClient(c) {
                document.getElementById('edit_client_id').value = c.id;
                document.getElementById('edit_client_name').value = c.full_name;
                document.getElementById('edit_client_email').value = c.email;
                document.getElementById('edit_client_phone').value = c.phone;
                document.getElementById('client-edit-form').style.display = 'block';
            }
            </script>
            <?php endif; ?>

            <?php if ($section === 'services'): ?>
            <h1 style="margin-bottom:1.5rem; color:var(--admin-blue);">Services Management</h1>
            <div class="filter-bar">
                <form method="GET" style="display:flex; gap:0.5rem;">
                    <input type="hidden" name="section" value="services">
                    <input type="text" name="svc_search" placeholder="Search by name or description" value="<?php echo htmlspecialchars($svc_search); ?>">
                    <button type="submit" class="btn btn-gold">Search</button>
                </form>
            </div>
            <div class="admin-card">
                <h2>Add Service</h2>
                <form method="POST" style="max-width:500px;">
                    <input type="hidden" name="add_service" value="1">
                    <div class="form-group">
                        <label>Name *</label>
                        <input type="text" name="name" required>
                    </div>
                    <div class="form-group">
                        <label>Description *</label>
                        <textarea name="description" required></textarea>
                    </div>
                    <div class="form-group">
                        <label>Price (LKR) *</label>
                        <input type="number" name="price" step="0.01" required min="0">
                    </div>
                    <button type="submit" class="btn btn-gold">Add Service</button>
                </form>
            </div>
            <div class="admin-card">
                <h2>All Services</h2>
                <table class="admin-table">
                    <thead><tr><th>ID</th><th>Name</th><th>Description</th><th>Price</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php while ($s = $services->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $s['id']; ?></td>
                            <td><?php echo htmlspecialchars($s['name']); ?></td>
                            <td><?php echo htmlspecialchars(substr($s['description'] ?? '', 0, 60)); ?></td>
                            <td>LKR <?php echo number_format($s['price']); ?></td>
                            <td>
                                <button type="button" class="btn-action btn-edit" onclick="editService(<?php echo htmlspecialchars(json_encode($s)); ?>)">Edit</button>
                                <form method="POST" style="display:inline" onsubmit="return confirm('Delete this service? (Only if no bookings exist)');">
                                    <input type="hidden" name="service_id" value="<?php echo $s['id']; ?>">
                                    <input type="hidden" name="delete_service" value="1">
                                    <button type="submit" class="btn-action btn-delete">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <div class="admin-card" id="edit-service-form" style="display:none;">
                <h2>Edit Service</h2>
                <form method="POST">
                    <input type="hidden" name="edit_service" value="1">
                    <input type="hidden" name="service_id" id="edit_service_id">
                    <div class="form-group">
                        <label>Name *</label>
                        <input type="text" name="name" id="edit_name" required>
                    </div>
                    <div class="form-group">
                        <label>Description *</label>
                        <textarea name="description" id="edit_description" required></textarea>
                    </div>
                    <div class="form-group">
                        <label>Price (LKR) *</label>
                        <input type="number" name="price" id="edit_price" step="0.01" required min="0">
                    </div>
                    <button type="submit" class="btn btn-gold">Update</button>
                    <button type="button" class="btn btn-outline" onclick="document.getElementById('edit-service-form').style.display='none'">Cancel</button>
                </form>
            </div>
            <script>
            function editService(s) {
                document.getElementById('edit_service_id').value = s.id;
                document.getElementById('edit_name').value = s.name;
                document.getElementById('edit_price').value = s.price;
                document.getElementById('edit_description').value = s.description || '';
                document.getElementById('edit-service-form').style.display = 'block';
            }
            </script>
            <?php endif; ?>

            <?php if ($section === 'bookings'): ?>
            <h1 style="margin-bottom:1.5rem; color:var(--admin-blue);">Bookings Management</h1>
            <div class="filter-bar">
                <form method="GET" style="display:flex; gap:0.5rem; flex-wrap:wrap;">
                    <input type="hidden" name="section" value="bookings">
                    <input type="text" name="bsearch" placeholder="Search client or service" value="<?php echo htmlspecialchars($booking_search); ?>">
                    <select name="status">
                        <option value="">All Status</option>
                        <option value="Pending" <?php echo $status_filter==='Pending'?'selected':''; ?>>Pending</option>
                        <option value="Confirmed" <?php echo $status_filter==='Confirmed'?'selected':''; ?>>Confirmed</option>
                        <option value="Completed" <?php echo $status_filter==='Completed'?'selected':''; ?>>Completed</option>
                    </select>
                    <button type="submit" class="btn btn-gold">Filter</button>
                </form>
            </div>
            <div class="admin-card">
                <table class="admin-table">
                    <thead>
                        <tr><th>ID</th><th>Client</th><th>Service</th><th>Date</th><th>Guests</th><th>Requests</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php while ($b = $bookings->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $b['id']; ?></td>
                            <td><?php echo htmlspecialchars($b['full_name']); ?><br><small><?php echo htmlspecialchars($b['email']); ?></small></td>
                            <td><?php echo htmlspecialchars($b['service_name']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($b['booking_date'])); ?></td>
                            <td><?php echo $b['num_guests']; ?></td>
                            <td><?php echo htmlspecialchars(substr($b['special_requests'] ?? '', 0, 30)); ?></td>
                            <td><span class="status-badge status-<?php echo strtolower($b['status']); ?>"><?php echo $b['status']; ?></span></td>
                            <td>
                                <form method="POST" style="display:inline">
                                    <input type="hidden" name="booking_id" value="<?php echo $b['id']; ?>">
                                    <input type="hidden" name="update_booking_status" value="1">
                                    <select name="status" onchange="if(this.value==='Completed' && new Date('<?php echo $b['booking_date']; ?>')>new Date()) { alert('Cannot mark as Completed: date is in the future.'); return false; } this.form.submit();">
                                        <option value="Pending" <?php echo $b['status']==='Pending'?'selected':''; ?>>Pending</option>
                                        <option value="Confirmed" <?php echo $b['status']==='Confirmed'?'selected':''; ?>>Confirmed</option>
                                        <option value="Completed" <?php echo $b['status']==='Completed'?'selected':''; ?>>Completed</option>
                                    </select>
                                </form>
                                <form method="POST" style="display:inline" onsubmit="return confirm('Delete this booking?');">
                                    <input type="hidden" name="booking_id" value="<?php echo $b['id']; ?>">
                                    <input type="hidden" name="delete_booking" value="1">
                                    <button type="submit" class="btn-action btn-delete">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>

            <?php if ($section === 'reports'): ?>
            <h1 style="margin-bottom:1.5rem; color:var(--admin-blue);">Reports & Analytics</h1>
            <div class="summary-cards">
                <div class="summary-card">
                    <div class="number"><?php echo $total_clients; ?></div>
                    <div class="label">Total Clients</div>
                </div>
                <div class="summary-card">
                    <div class="number"><?php echo $total_bookings; ?></div>
                    <div class="label">Total Bookings</div>
                </div>
                <div class="summary-card">
                    <div class="number">LKR <?php echo number_format($revenue); ?></div>
                    <div class="label">Revenue (Completed)</div>
                </div>
            </div>
            <div class="admin-card">
                <h2>Most Booked Services</h2>
                <table class="admin-table">
                    <thead><tr><th>Service</th><th>Bookings</th><th>Price</th></tr></thead>
                    <tbody>
                        <?php
                        $conn = getDBConnection();
                        $mb2 = $conn->query("SELECT s.name, COUNT(*) as cnt, s.price FROM bookings b JOIN services s ON b.service_id=s.id GROUP BY s.id ORDER BY cnt DESC");
                        while ($r = $mb2->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($r['name']); ?></td>
                            <td><?php echo $r['cnt']; ?></td>
                            <td>LKR <?php echo number_format($r['price']); ?></td>
                        </tr>
                        <?php endwhile;
                        $conn->close();
                        ?>
                    </tbody>
                </table>
            </div>
            <div class="admin-card">
                <h2>Monthly Trends</h2>
                <table class="admin-table">
                    <thead><tr><th>Month</th><th>Bookings</th></tr></thead>
                    <tbody>
                        <?php
                        $conn = getDBConnection();
                        $mt = $conn->query("SELECT DATE_FORMAT(booking_date, '%Y-%m') as month, COUNT(*) as cnt FROM bookings GROUP BY month ORDER BY month DESC LIMIT 6");
                        while ($r = $mt->fetch_assoc()): ?>
                        <tr><td><?php echo $r['month']; ?></td><td><?php echo $r['cnt']; ?></td></tr>
                        <?php endwhile;
                        $conn->close();
                        ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>

            <?php if ($section === 'profile'): ?>
            <h1 style="margin-bottom:1.5rem; color:var(--admin-blue);">Admin Profile</h1>
            <div class="admin-card">
                <h2>Update Info</h2>
                <form method="POST">
                    <input type="hidden" name="update_profile" value="1">
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="full_name" required value="<?php echo htmlspecialchars($admin_name); ?>">
                    </div>
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" required value="<?php echo htmlspecialchars($admin_email); ?>">
                    </div>
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="tel" name="phone" value="<?php echo htmlspecialchars($admin_phone); ?>">
                    </div>
                    <button type="submit" class="btn btn-gold">Update Profile</button>
                </form>
            </div>
            <div class="admin-card">
                <h2>Change Password</h2>
                <form method="POST">
                    <input type="hidden" name="change_password" value="1">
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
                    <button type="submit" class="btn btn-gold">Change Password</button>
                </form>
            </div>
            <?php endif; ?>
        </div>
    </main>
</div>
</body>
</html>
