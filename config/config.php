<?php
session_start();

// Base URL for assets - adjust if your site is in a subfolder
$script_path = dirname($_SERVER['SCRIPT_NAME']);
$base_path = (strpos($script_path, 'wedding_planner') !== false || $script_path === '/wedding_planner') 
    ? '/wedding_planner' 
    : '';

// Simple base path: count directory depth from root
function getBasePath() {
    $script = $_SERVER['SCRIPT_NAME'];
    $parts = explode('/', trim($script, '/'));
    if (count($parts) > 1 && $parts[0] === 'wedding_planner') {
        return '/wedding_planner';
    }
    return '';
}

define('BASE_PATH', getBasePath());
?>
