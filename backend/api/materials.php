<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once '../config/helpers.php';
require_once '../config/db.php';

$user = requireAuth();
$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $where = ['1=1'];
    $params = [];
    $types = '';

    if (!empty($_GET['department'])) {
        $where[] = 'm.department=?';
        $params[] = clean($_GET['department']);
        $types .= 's';
    }

    if (!empty($_GET['semester'])) {
        $where[] = 'm.semester=?';
        $params[] = clean($_GET['semester']);
        $types .= 's';
    }

    if (!empty($_GET['type'])) {
        $where[] = 'm.type=?';
        $params[] = clean($_GET['type']);
        $types .= 's';
    }

    if (!empty($_GET['search'])) {
        $s = '%' . clean($_GET['search']) . '%';
        $where[] = '(m.title LIKE ? OR m.subject LIKE ?)';
        $params[] = $s;
        $params[] = $s;
        $types .= 'ss';
    }

    $sql = 'SELECT m.*, u.name AS uploader 
            FROM materials m 
            JOIN users u ON m.uploaded_by = u.id 
            WHERE ' . implode(' AND ', $where) . ' 
            ORDER BY m.created_at DESC';

    $stmt = $db->prepare($sql);

    if ($types) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    respond(true, 'OK', $rows);
}

if ($method === 'POST') {
    if ($user['role'] !== 'teacher' && $user['role'] !== 'admin') {
        respond(false, 'Teachers only.');
    }

    $title = clean($_POST['title'] ?? '');
    $subject = clean($_POST['subject'] ?? '');
    $department = clean($_POST['department'] ?? '');
    $semester = clean($_POST['semester'] ?? '');
    $type = clean($_POST['type'] ?? '');

    if (!$title || !$subject || !$department || !$semester || !$type) {
        respond(false, 'All fields required.');
    }

    if (!in_array($type, ['pdf', 'video', 'pyq'])) {
        respond(false, 'Invalid material type.');
    }

    if (empty($_FILES['file']['tmp_name'])) {
        respond(false, 'Please select a file.');
    }

    if ($_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        respond(false, 'File upload error.');
    }

    $allowedExt = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'mp4', 'jpg', 'jpeg', 'png'];
    $ext = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowedExt)) {
        respond(false, 'Invalid file type.');
    }

    if ($_FILES['file']['size'] > 50 * 1024 * 1024) {
        respond(false, 'File size must be below 50MB.');
    }

    $dir = '../uploads/materials/';

    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }

    $filename = 'mat_' . time() . '_' . uniqid() . '.' . $ext;
    $target = $dir . $filename;

    if (!move_uploaded_file($_FILES['file']['tmp_name'], $target)) {
        respond(false, 'Failed to save uploaded file.');
    }

    $filePath = 'uploads/materials/' . $filename;
    $fileSize = formatSize($_FILES['file']['size']);

    $stmt = $db->prepare(
        'INSERT INTO materials 
        (title, subject, department, semester, type, file_path, file_size, uploaded_by) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );

    $stmt->bind_param(
        'sssssssi',
        $title,
        $subject,
        $department,
        $semester,
        $type,
        $filePath,
        $fileSize,
        $user['id']
    );

    if (!$stmt->execute()) {
        respond(false, 'Database insert failed.');
    }

    $id = $stmt->insert_id;
    $stmt->close();

    respond(true, 'Material uploaded successfully!', [
        'id' => $id,
        'title' => $title,
        'file_path' => $filePath,
        'file_size' => $fileSize
    ]);
}

if ($method === 'DELETE') {
    if ($user['role'] !== 'teacher' && $user['role'] !== 'admin') {
        respond(false, 'Teachers only.');
    }

    $body = getBody();
    $id = (int)($body['id'] ?? 0);

    if (!$id) {
        respond(false, 'ID required.');
    }

    $stmt = $db->prepare('SELECT file_path, uploaded_by FROM materials WHERE id=?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $mat = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$mat) {
        respond(false, 'Material not found.');
    }

    if ($mat['uploaded_by'] != $user['id'] && $user['role'] !== 'admin') {
        respond(false, 'Unauthorized.');
    }

    $disk = '../' . $mat['file_path'];

    if (file_exists($disk)) {
        unlink($disk);
    }

    $stmt = $db->prepare('DELETE FROM materials WHERE id=?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();

    respond(true, 'Material deleted.');
}

respond(false, 'Invalid request.');
