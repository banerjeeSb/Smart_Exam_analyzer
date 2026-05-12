<?php
// ============================================================
//  backend/api/admin.php  (admin only)
//  GET  ?action=stats | users | tests | materials
//  POST ?action=add_user
//  DELETE ?action=delete_user&id=X
// ============================================================

require_once '../config/helpers.php';
require_once '../config/db.php';

$user = requireAuth('admin');
$db   = getDB();
$action = clean($_GET['action'] ?? '');
$method = $_SERVER['REQUEST_METHOD'];

// ── Stats overview ──
if ($action === 'stats') {
    $stats = [];
    foreach (['student','teacher'] as $role) {
        $stmt = $db->prepare('SELECT COUNT(*) AS cnt FROM users WHERE role=?');
        $stmt->bind_param('s',$role);$stmt->execute();
        $stats[$role.'s'] = $stmt->get_result()->fetch_assoc()['cnt'];$stmt->close();
    }
    $stmt=$db->query('SELECT COUNT(*) AS cnt FROM tests');$stats['tests']=$stmt->fetch_assoc()['cnt'];
    $stmt=$db->query('SELECT COUNT(*) AS cnt FROM materials');$stats['materials']=$stmt->fetch_assoc()['cnt'];
    $stmt=$db->query('SELECT COUNT(*) AS cnt FROM messages');$stats['messages']=$stmt->fetch_assoc()['cnt'];
    $stmt=$db->query('SELECT COUNT(*) AS cnt FROM test_attempts');$stats['attempts']=$stmt->fetch_assoc()['cnt'];
    respond(true,'OK',$stats);
}

// ── All users ──
if ($action === 'users' && $method === 'GET') {
    $role = clean($_GET['role']??'');
    $sql  = 'SELECT id,name,email,role,department,semester,is_active,created_at FROM users WHERE role!="admin"'.($role?" AND role='$role'":'').' ORDER BY created_at DESC';
    $rows = $db->query($sql)->fetch_all(MYSQLI_ASSOC);
    respond(true,'OK',$rows);
}

// ── Add user ──
if ($action === 'add_user' && $method === 'POST') {
    $body = getBody();
    $name=clean($body['name']??'');$email=clean($body['email']??'');
    $pass=$body['password']??'';$role=clean($body['role']??'student');
    $dept=clean($body['department']??'');$sem=clean($body['semester']??'');
    if(!$name||!$email||strlen($pass)<6) respond(false,'Name, email, and 6+ char password required.');
    $stmt=$db->prepare('SELECT id FROM users WHERE email=?');$stmt->bind_param('s',$email);$stmt->execute();$stmt->store_result();
    if($stmt->num_rows>0) respond(false,'Email already exists.');$stmt->close();
    $h=hashPass($pass);
    $stmt=$db->prepare('INSERT INTO users (name,email,password,role,department,semester) VALUES(?,?,?,?,?,?)');
    $stmt->bind_param('ssssss',$name,$email,$h,$role,$dept,$sem);
    if(!$stmt->execute()) respond(false,'Failed.');
    respond(true,'User added!',['id'=>$stmt->insert_id]);
}

// ── Delete user ──
if ($action === 'delete_user' && $method === 'DELETE') {
    $body=getBody();$id=(int)($body['id']??0);
    if(!$id) respond(false,'ID required.');
    $stmt=$db->prepare('DELETE FROM users WHERE id=? AND role!="admin"');
    $stmt->bind_param('i',$id);$stmt->execute();$stmt->close();
    respond(true,'Deleted.');
}

// ── Toggle active ──
if ($action === 'toggle_user' && $method === 'POST') {
    $body=getBody();$id=(int)($body['id']??0);
    if(!$id) respond(false,'ID required.');
    $stmt=$db->prepare('UPDATE users SET is_active = NOT is_active WHERE id=?');
    $stmt->bind_param('i',$id);$stmt->execute();$stmt->close();
    respond(true,'Updated.');
}

respond(false,'Invalid action.');
