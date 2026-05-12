<?php
// ============================================================
//  backend/config/helpers.php
//  Shared utilities — included in every API file
// ============================================================

// CORS headers — allow frontend to call backend
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200); exit();
}

// Start session for auth
if (session_status() === PHP_SESSION_NONE) session_start();

// ── Send JSON response and stop ──
function respond($success, $message, $data = []) {
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data'    => $data,
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

// ── Require logged-in user ──
function requireAuth($role = null) {
    if (empty($_SESSION['user'])) {
        respond(false, 'Not logged in. Please login first.');
    }
    if ($role && $_SESSION['user']['role'] !== $role && $_SESSION['user']['role'] !== 'admin') {
        respond(false, 'Access denied.');
    }
    return $_SESSION['user'];
}

// ── Sanitize string input ──
function clean($value) {
    return htmlspecialchars(strip_tags(trim((string)$value)));
}

// ── Read raw JSON body ──
function getBody() {
    $raw = file_get_contents('php://input');
    return json_decode($raw, true) ?? [];
}

// ── Hash password ──
function hashPass($pass) {
    return password_hash($pass, PASSWORD_BCRYPT);
}

// ── Verify password ──
function verifyPass($pass, $hash) {
    return password_verify($pass, $hash);
}

// ── Format bytes to human size ──
function formatSize($bytes) {
    if ($bytes >= 1048576) return round($bytes / 1048576, 1) . ' MB';
    if ($bytes >= 1024)    return round($bytes / 1024, 1)    . ' KB';
    return $bytes . ' B';
}
