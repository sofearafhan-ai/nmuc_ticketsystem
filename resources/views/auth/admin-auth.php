<?php
require_once __DIR__ . '/user-auth.php';

$allowed_roles = ['admin', 'super_admin'];
if (!isset($_SESSION['user_role']) || !in_array($_SESSION['user_role'], $allowed_roles)) {
    http_response_code(403);
    die("Access Denied: You do not have administrator permissions.");
}