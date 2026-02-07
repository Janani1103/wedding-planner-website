<?php
$current_page = basename($_SERVER['PHP_SELF'], '.php');
$is_home = ($current_page == 'index' || $current_page == '');
// Asset path: use ../ when in client/ or admin/ subdirectory
$asset_path = (strpos($_SERVER['SCRIPT_NAME'], '/client/') !== false || strpos($_SERVER['SCRIPT_NAME'], '/admin/') !== false) ? '../' : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?>Wedona</title>
    <link rel="stylesheet" href="<?php echo $asset_path; ?>assets/css/style.css">
</head>
<body>
    <nav class="navbar" id="navbar">
        <div class="container">
            <a href="<?php echo $asset_path; ?>index.php" class="logo">Wedona</a>
            <button class="nav-toggle" id="nav-toggle" aria-label="Menu">
                <span></span><span></span><span></span>
            </button>
            <ul class="nav-links">
                <li><a href="<?php echo $asset_path; ?>index.php#home" class="<?php echo $is_home ? 'active' : ''; ?>">Home</a></li>
                <li><a href="<?php echo $asset_path; ?>index.php#about">About</a></li>
                <li><a href="<?php echo $asset_path; ?>index.php#services">Services</a></li>
                <li><a href="<?php echo $asset_path; ?>index.php#contact">Contact</a></li>
                <?php if (isset($_SESSION['client_id'])): ?>
                    <li><a href="<?php echo $asset_path; ?>client/dashboard.php">Dashboard</a></li>
                    <li><a href="<?php echo $asset_path; ?>client/logout.php">Logout</a></li>
                <?php elseif (isset($_SESSION['admin_id'])): ?>
                    <li><a href="<?php echo $asset_path; ?>admin/dashboard.php">Dashboard</a></li>
                    <li><a href="<?php echo $asset_path; ?>admin/logout.php">Logout</a></li>
                <?php else: ?>
                    <li class="nav-cta">
                        <a href="<?php echo $asset_path; ?>client/register.php" class="btn btn-nav btn-nav-client">Client Login / Register</a>
                        <a href="<?php echo $asset_path; ?>admin/login.php" class="btn btn-nav btn-nav-admin">Admin Login</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>
