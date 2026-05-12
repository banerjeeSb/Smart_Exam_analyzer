<?php
// ============================================================
//  backend/api/analytics.php
//  GET ?type=student  → logged-in student stats
//  GET ?type=class    → class stats (teacher/admin)
// ============================================================
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once '../config/helpers.php';
require_once '../config/db.php';

$user = requireAuth();
$db   = getDB();
$type = clean($_GET['type'] ?? 'student');

if ($type === 'student') {
    $id = $user['id'];
    // Overall
    $stmt = $db->prepare('SELECT COUNT(*) AS total_tests,ROUND(AVG(percentage),1) AS avg_score,MAX(percentage) AS best,MIN(percentage) AS lowest FROM test_attempts WHERE student_id=?');
    $stmt->bind_param('i',$id);$stmt->execute();$overall=$stmt->get_result()->fetch_assoc();$stmt->close();
    // By subject
    $stmt = $db->prepare('SELECT t.subject,ROUND(AVG(ta.percentage),1) AS avg_pct,COUNT(*) AS cnt FROM test_attempts ta JOIN tests t ON ta.test_id=t.id WHERE ta.student_id=? GROUP BY t.subject ORDER BY avg_pct DESC');
    $stmt->bind_param('i',$id);$stmt->execute();$bySubj=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);$stmt->close();
    // Trend
    $stmt = $db->prepare('SELECT t.title,ta.percentage,ta.submitted_at FROM test_attempts ta JOIN tests t ON ta.test_id=t.id WHERE ta.student_id=? ORDER BY ta.submitted_at ASC LIMIT 10');
    $stmt->bind_param('i',$id);$stmt->execute();$trend=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);$stmt->close();
    // Rank
    $stmt = $db->prepare('SELECT COUNT(*)+1 AS my_rank FROM (SELECT student_id,AVG(percentage) AS ap FROM test_attempts GROUP BY student_id HAVING ap>(SELECT AVG(percentage) FROM test_attempts WHERE student_id=?)) AS r');
    $stmt->bind_param('i',$id);$stmt->execute();$rank=$stmt->get_result()->fetch_assoc();$stmt->close();
    // Attendance
    $stmt = $db->prepare('SELECT subject,COUNT(*) AS total,SUM(status="present") AS present FROM attendance WHERE student_id=? GROUP BY subject');
    $stmt->bind_param('i',$id);$stmt->execute();$att=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);$stmt->close();
    respond(true,'OK',['overall'=>$overall,'by_subject'=>$bySubj,'trend'=>$trend,'rank'=>$rank['my_rank']??1,'attendance'=>$att]);
}

if ($type === 'class') {
    if ($user['role']==='student') respond(false,'Access denied.');
    $dept=clean($_GET['department']??'');$sem=clean($_GET['semester']??'');
    // Distribution
    $stmt=$db->prepare('SELECT SUM(percentage<40) AS f_range,SUM(percentage BETWEEN 40 AND 59) AS d_range,SUM(percentage BETWEEN 60 AND 74) AS c_range,SUM(percentage BETWEEN 75 AND 89) AS b_range,SUM(percentage>=90) AS a_range FROM test_attempts ta JOIN users u ON ta.student_id=u.id WHERE (?="" OR u.department=?) AND (?="" OR u.semester=?)');
    $stmt->bind_param('ssss',$dept,$dept,$sem,$sem);$stmt->execute();$dist=$stmt->get_result()->fetch_assoc();$stmt->close();
    // Subject avgs
    $stmt=$db->prepare('SELECT t.subject,ROUND(AVG(ta.percentage),1) AS class_avg FROM test_attempts ta JOIN tests t ON ta.test_id=t.id JOIN users u ON ta.student_id=u.id WHERE (?="" OR u.department=?) AND (?="" OR u.semester=?) GROUP BY t.subject ORDER BY class_avg DESC');
    $stmt->bind_param('ssss',$dept,$dept,$sem,$sem);$stmt->execute();$subjs=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);$stmt->close();
    // Leaderboard
    $stmt=$db->prepare('SELECT u.id,u.name,u.photo,ROUND(AVG(ta.percentage),1) AS avg_score,COUNT(ta.id) AS tests_taken FROM test_attempts ta JOIN users u ON ta.student_id=u.id WHERE u.role="student" AND (?="" OR u.department=?) AND (?="" OR u.semester=?) GROUP BY u.id ORDER BY avg_score DESC LIMIT 10');
    $stmt->bind_param('ssss',$dept,$dept,$sem,$sem);$stmt->execute();$lb=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);$stmt->close();
    // Class avg
    $stmt=$db->prepare('SELECT ROUND(AVG(ta.percentage),1) AS class_avg FROM test_attempts ta JOIN users u ON ta.student_id=u.id WHERE (?="" OR u.department=?) AND (?="" OR u.semester=?)');
    $stmt->bind_param('ssss',$dept,$dept,$sem,$sem);$stmt->execute();$ca=$stmt->get_result()->fetch_assoc();$stmt->close();
    respond(true,'OK',['distribution'=>$dist,'subjects'=>$subjs,'leaderboard'=>$lb,'class_avg'=>$ca['class_avg']??0]);
}
respond(false,'Invalid type.');
