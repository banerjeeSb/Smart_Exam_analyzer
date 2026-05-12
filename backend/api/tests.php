<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
// ============================================================
//  backend/api/tests.php
//  GET    → list tests / single test with questions
//  POST   → create test + questions (teacher)
//  DELETE → delete test (teacher)
// ============================================================

require_once '../config/helpers.php';
require_once '../config/db.php';

$user   = requireAuth();
$db     = getDB();
$method = $_SERVER['REQUEST_METHOD'];

// ── GET single test with questions ──
if ($method === 'GET' && !empty($_GET['id'])) {
    $id   = (int)$_GET['id'];
    $stmt = $db->prepare('SELECT * FROM tests WHERE id=?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $test = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$test) respond(false, 'Test not found.');

    // Hide correct_ans from students
    $cols  = $user['role'] === 'teacher' || $user['role'] === 'admin' ? '*' : 'id,question,option_a,option_b,option_c,option_d,marks';
    $stmt  = $db->prepare("SELECT $cols FROM questions WHERE test_id=?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $test['questions'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    // Check if student already attempted
    if ($user['role'] === 'student') {
        $stmt = $db->prepare('SELECT * FROM test_attempts WHERE test_id=? AND student_id=?');
        $stmt->bind_param('ii', $id, $user['id']);
        $stmt->execute();
        $test['my_attempt'] = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
    respond(true, 'OK', $test);
}

// ── GET list of tests ──
// ── GET list of tests ──
if ($method === 'GET') {

    $where = ['1=1'];
    $params = [];
    $types = '';

    // STUDENT FILTER
    if ($user['role'] === 'student') {

        $where[] = 't.department=?';
        $params[] = $user['department'];
        $types .= 's';

        $where[] = 't.semester=?';
        $params[] = $user['semester'];
        $types .= 's';
    }

    // FILTERS
    if (!empty($_GET['department'])) {
        $where[] = 't.department=?';
        $params[] = clean($_GET['department']);
        $types .= 's';
    }

    if (!empty($_GET['semester'])) {
        $where[] = 't.semester=?';
        $params[] = clean($_GET['semester']);
        $types .= 's';
    }

    // TEACHER SHOW OWN TESTS
    if ($user['role'] === 'teacher') {
        $where[] = 't.created_by=?';
        $params[] = $user['id'];
        $types .= 'i';
    }

    $uid = (int)$user['id'];

    $sql = "
    SELECT 
        t.*,
        u.name AS teacher_name,

        (
            SELECT COUNT(*)
            FROM questions
            WHERE test_id = t.id
        ) AS question_count,

        (
            SELECT score
            FROM test_attempts
            WHERE test_id = t.id
            AND student_id = $uid
            LIMIT 1
        ) AS my_score,

        (
            SELECT percentage
            FROM test_attempts
            WHERE test_id = t.id
            AND student_id = $uid
            LIMIT 1
        ) AS my_pct

    FROM tests t

    LEFT JOIN users u
    ON t.created_by = u.id

    WHERE " . implode(' AND ', $where) . "

    ORDER BY t.id DESC
    ";

    $stmt = $db->prepare($sql);

    if ($types) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();

    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $stmt->close();

    respond(true, 'OK', $rows);
}

// ── POST create test ──
if ($method === 'POST' && empty($_GET['add_question'])) {
    if ($user['role'] !== 'teacher' && $user['role'] !== 'admin') respond(false, 'Teachers only.');
    $body = getBody();
    $title      = clean($body['title']       ?? '');
    $subject    = clean($body['subject']     ?? '');
    $department = clean($body['department']  ?? '');
    $semester   = clean($body['semester']    ?? '');
    $duration   = (int)($body['duration']    ?? 30);
    $marks      = (int)($body['total_marks'] ?? 20);
    $date       = clean($body['scheduled_at'] ?? date('Y-m-d'));
    $questions  = $body['questions'] ?? [];

    if (!$title || !$subject || !$department || !$semester) respond(false, 'Required fields missing.');

    $stmt = $db->prepare('INSERT INTO tests (title,subject,department,semester,duration,total_marks,scheduled_at,status,created_by) VALUES(?,?,?,?,?,?,?,"active",?)');
    $stmt->bind_param('ssssiisi', $title, $subject, $department, $semester, $duration, $marks, $date, $user['id']);
    if (!$stmt->execute()) respond(false, 'Failed to create test.');
    $testId = $stmt->insert_id;
    $stmt->close();

    // Insert questions
    if (!empty($questions)) {
        $qst = $db->prepare('INSERT INTO questions (test_id,question,option_a,option_b,option_c,option_d,correct_ans,marks) VALUES(?,?,?,?,?,?,?,?)');
        foreach ($questions as $q) {
            $qt = clean($q['question'] ?? '');
            $a = clean($q['option_a'] ?? '');
            $b = clean($q['option_b'] ?? '');
            $c  = clean($q['option_c'] ?? '');
            $d = clean($q['option_d'] ?? '');
            $ans = strtoupper(clean($q['correct_ans'] ?? 'A'));
            $m = (int)($q['marks'] ?? 1);
            if ($qt && $a && $b && $c && $d) {
                $qst->bind_param('issssssi', $testId, $qt, $a, $b, $c, $d, $ans, $m);
                $qst->execute();
            }
        }
        $qst->close();
    }
    respond(true, 'Test created!', ['test_id' => $testId]);
}

// ── POST add single question ──
if ($method === 'POST' && !empty($_GET['add_question'])) {
    if ($user['role'] !== 'teacher' && $user['role'] !== 'admin') respond(false, 'Teachers only.');
    $body = getBody();
    $testId = (int)($body['test_id'] ?? 0);
    $q = clean($body['question'] ?? '');
    $a = clean($body['option_a'] ?? '');
    $b = clean($body['option_b'] ?? '');
    $c = clean($body['option_c'] ?? '');
    $d = clean($body['option_d'] ?? '');
    $ans = strtoupper(clean($body['correct_ans'] ?? 'A'));
    $m = (int)($body['marks'] ?? 1);
    if (!$testId || !$q || !$a || !$b || !$c || !$d) respond(false, 'All question fields required.');
    $stmt = $db->prepare('INSERT INTO questions (test_id,question,option_a,option_b,option_c,option_d,correct_ans,marks) VALUES(?,?,?,?,?,?,?,?)');
    $stmt->bind_param('issssssi', $testId, $q, $a, $b, $c, $d, $ans, $m);
    $stmt->execute();
    $id = $stmt->insert_id;
    $stmt->close();
    respond(true, 'Question added!', ['id' => $id]);
}

// ── DELETE ──
if ($method === 'DELETE') {
    if ($user['role'] !== 'teacher' && $user['role'] !== 'admin') respond(false, 'Teachers only.');
    $body = getBody();
    $id = (int)($body['id'] ?? 0);
    if (!$id) respond(false, 'ID required.');
    $stmt = $db->prepare('SELECT created_by FROM tests WHERE id=?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$row) respond(false, 'Not found.');
    if ($row['created_by'] != $user['id'] && $user['role'] !== 'admin') respond(false, 'Unauthorized.');
    $stmt = $db->prepare('DELETE FROM tests WHERE id=?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
    respond(true, 'Deleted.');
}
