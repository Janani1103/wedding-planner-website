<?php
/**
 * Run once to add admin profile columns
 * Access: http://localhost/wedding_planner/config/admin_migrate.php
 */
require_once __DIR__ . '/database.php';
$conn = getDBConnection();

$cols = $conn->query("SHOW COLUMNS FROM admin LIKE 'full_name'");
if ($cols->num_rows == 0) {
    $conn->query("ALTER TABLE admin ADD COLUMN full_name VARCHAR(100) DEFAULT '' AFTER password");
    $conn->query("ALTER TABLE admin ADD COLUMN email VARCHAR(100) DEFAULT '' AFTER full_name");
    $conn->query("ALTER TABLE admin ADD COLUMN phone VARCHAR(20) DEFAULT '' AFTER email");
    $conn->query("UPDATE admin SET full_name='Administrator', email='admin@wedona.lk' WHERE username='admin'");
    echo "Admin migration done. <a href='../admin/dashboard.php'>Go to Dashboard</a>";
} else {
    echo "Already migrated. <a href='../admin/dashboard.php'>Go to Dashboard</a>";
}
$conn->close();
?>
