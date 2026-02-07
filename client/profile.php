<?php
require_once __DIR__ . '/../config/config.php';

if (!isset($_SESSION['client_id'])) {
    header('Location: login.php');
    exit;
}
header('Location: dashboard.php?section=profile');
exit;
