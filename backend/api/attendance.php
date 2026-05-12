<?php
// ============================================================
//  backend/api/attendance.php
//  GET  → fetch attendance for a student
//  POST → mark attendance (teacher only)
// ============================================================

require_once '../config/helpers.php';
require_once '../config/db.php';

$user   = requireAuth();
$db     = getDB();
$method = $_SERVER['REQUEST_METHOD'];

// ── GET: student views own attendance ──
if ($method === 'GET') {
    $studentId = ($user['role'] === 'student') ? $user['id'] : (int)($_GET['student_id'] ?? $user['id']);

    $stmt = $db->prepare('
        SELECT subject,
               COUNT(*) AS total,
               SUM(status = "present") AS present,
               SUM(status = "absent")  AS absent,
               ROUND(SUM(status = "present") / COUNT(*) * 100, 1) AS percentage
        FROM attendance
        WHERE student_id = ?
        GROUP BY subject
        ORDER BY subject
    ');
    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    respond(true, 'Attendance fetched.', $rows);
}

// ── POST: teacher marks attendance ──
if ($method === 'POST') {
    if ($user['role'] !== 'teacher' && $user['role'] !== 'admin') {
        respond(false, 'Teachers only.');
    }
    $body      = getBody();
    $studentId = (int)($body['student_id'] ?? 0);
    $subject   = clean($body['subject']    ?? '');
    $date      = clean($body['date']       ?? date('Y-m-d'));
    $status    = clean($body['status']     ?? 'present');

    if (!$studentId || !$subject) respond(false, 'student_id and subject required.');
    if (!in_array($status, ['present','absent','late'])) respond(false, 'Invalid status.');

    // Upsert attendance
    $stmt = $db->prepare('
        INSERT INTO attendance (student_id, subject, date, status, marked_by)
        VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE status = VALUES(status)
    ');
    $stmt->bind_param('isssi', $studentId, $subject, $date, $status, $user['id']);
    if (!$stmt->execute()) respond(false, 'Failed to mark attendance.');
    $stmt->close();
    respond(true, 'Attendance marked.');
}
