<?php
require_once __DIR__ . '/user-auth.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'super_admin') {
    http_response_code(403);
    die("Access Denied: You do not have administrator permissions.");
}