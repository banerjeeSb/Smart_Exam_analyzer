<?php
// ============================================================
//  backend/api/auth.php
//  Handles: login / register / logout / profile get & update
//  Usage: ?action=login | register | logout | profile
// ============================================================

require_once '../config/helpers.php';
require_once '../config/db.php';

$action = clean($_GET['action'] ?? $_POST['action'] ?? '');
$method = $_SERVER['REQUEST_METHOD'];

// ────────────────────────────────
//  LOGIN
// ────────────────────────────────
if ($action === 'login' && $method === 'POST') {
    $body  = getBody();
    $email = clean($body['email']    ?? '');
    $pass  =       $body['password'] ?? '';

    if (!$email || !$pass) respond(false, 'Email and password are required.');

    $db   = getDB();
    $stmt = $db->prepare('SELECT id, name, email, password, role, photo, department, semester FROM users WHERE email = ? AND is_active = 1');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$user)                       respond(false, 'No account found with this email.');
    if (!verifyPass($pass, $user['password'])) respond(false, 'Incorrect password.');

    unset($user['password']);
    $_SESSION['user'] = $user;
    respond(true, 'Login successful!', $user);
}

// ────────────────────────────────
//  REGISTER
// ────────────────────────────────
if ($action === 'register') {
    // Support both JSON body and multipart form (for photo)
    $name       = clean($_POST['name']       ?? '');
    $email      = clean($_POST['email']      ?? '');
    $password   =       $_POST['password']   ?? '';
    $role       = clean($_POST['role']       ?? 'student');
    $department = clean($_POST['department'] ?? '');
    $semester   = clean($_POST['semester']   ?? '');

    if (!$name)                   respond(false, 'Name is required.');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) respond(false, 'Invalid email address.');
    if (strlen($password) < 6)    respond(false, 'Password must be at least 6 characters.');
    if (!in_array($role, ['student', 'teacher'])) respond(false, 'Invalid role.');
    if ($role === 'student' && (!$department || !$semester)) respond(false, 'Department and semester are required for students.');

    $db   = getDB();
    $stmt = $db->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) respond(false, 'Email already registered. Please login.');
    $stmt->close();

    // Handle profile photo upload
    $photoPath = null;
    if (!empty($_FILES['photo']['tmp_name'])) {
        $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $mime    = mime_content_type($_FILES['photo']['tmp_name']);
        if (in_array($mime, $allowed)) {
            $ext      = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $filename = 'photo_' . uniqid() . '.' . $ext;
            $dir      = '../uploads/photos/';
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            move_uploaded_file($_FILES['photo']['tmp_name'], $dir . $filename);
            $photoPath = 'uploads/photos/' . $filename;
        }
    }

    $hashed = hashPass($password);
    $stmt   = $db->prepare('INSERT INTO users (name, email, password, role, photo, department, semester) VALUES (?,?,?,?,?,?,?)');
    $stmt->bind_param('sssssss', $name, $email, $hashed, $role, $photoPath, $department, $semester);
    if (!$stmt->execute()) respond(false, 'Registration failed. Try again.');
    $uid = $stmt->insert_id;
    $stmt->close();

    $newUser = ['id' => $uid, 'name' => $name, 'email' => $email, 'role' => $role, 'photo' => $photoPath, 'department' => $department, 'semester' => $semester];
    $_SESSION['user'] = $newUser;
    respond(true, 'Registration successful!', $newUser);
}

// ────────────────────────────────
//  LOGOUT
// ────────────────────────────────
if ($action === 'logout') {
    session_destroy();
    respond(true, 'Logged out.');
}

// ────────────────────────────────
//  GET PROFILE
// ────────────────────────────────
if ($action === 'profile' && $method === 'GET') {
    $user = requireAuth();
    $db   = getDB();
    $stmt = $db->prepare('SELECT id,name,email,role,photo,department,semester,created_at FROM users WHERE id=?');
    $stmt->bind_param('i', $user['id']);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    respond(true, 'Profile fetched.', $data);
}

// ────────────────────────────────
//  UPDATE PROFILE
// ────────────────────────────────
if ($action === 'profile' && $method === 'POST') {
    $user       = requireAuth();
    $name       = clean($_POST['name']       ?? $user['name']);
    $department = clean($_POST['department'] ?? $user['department']);
    $semester   = clean($_POST['semester']   ?? $user['semester']);
    $newPass    =       $_POST['new_password'] ?? '';
    $photoPath  = $user['photo'];

    // New photo
    if (!empty($_FILES['photo']['tmp_name'])) {
        $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $mime    = mime_content_type($_FILES['photo']['tmp_name']);
        if (in_array($mime, $allowed)) {
            $ext      = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $filename = 'photo_' . $user['id'] . '_' . time() . '.' . $ext;
            $dir      = '../uploads/photos/';
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            move_uploaded_file($_FILES['photo']['tmp_name'], $dir . $filename);
            $photoPath = 'uploads/photos/' . $filename;
        }
    }

    $db = getDB();
    if ($newPass && strlen($newPass) >= 6) {
        $hashed = hashPass($newPass);
        $stmt = $db->prepare('UPDATE users SET name=?,photo=?,department=?,semester=?,password=? WHERE id=?');
        $stmt->bind_param('sssssi', $name, $photoPath, $department, $semester, $hashed, $user['id']);
    } else {
        $stmt = $db->prepare('UPDATE users SET name=?,photo=?,department=?,semester=? WHERE id=?');
        $stmt->bind_param('ssssi', $name, $photoPath, $department, $semester, $user['id']);
    }
    $stmt->execute();
    $stmt->close();

    $_SESSION['user'] = array_merge($_SESSION['user'], ['name' => $name, 'photo' => $photoPath, 'department' => $department, 'semester' => $semester]);
    respond(true, 'Profile updated.', $_SESSION['user']);
}
// ────────────────────────────────
//  FORGOT PASSWORD
// ────────────────────────────────
if ($action === 'forgot_password' && $method === 'POST') {
    $body = getBody();

    $email = clean($body['email'] ?? '');
    $password = $body['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        respond(false, 'Invalid email address.');
    }

    if (strlen($password) < 6) {
        respond(false, 'Password must be at least 6 characters.');
    }

    $db = getDB();

    $stmt = $db->prepare('SELECT id FROM users WHERE email = ? AND is_active = 1');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$user) {
        respond(false, 'No account found with this email.');
    }

    $hashedPassword = hashPass($password);

    $stmt = $db->prepare('UPDATE users SET password = ? WHERE email = ?');
    $stmt->bind_param('ss', $hashedPassword, $email);

    if (!$stmt->execute()) {
        respond(false, 'Password reset failed.');
    }

    $stmt->close();

    respond(true, 'Password reset successful. Please login with your new password.');
}

respond(false, 'Invalid action or method.');
