<?php
// ============================================================
//  backend/api/students.php  (teacher/admin only)
// ============================================================

require_once '../config/helpers.php';
require_once '../config/db.php';

requireAuth();
$user=$_SESSION['user'];
if($user['role']==='student') respond(false,'Access denied.');
$db=getDB();

if(!empty($_GET['id'])){
    $sid=(int)$_GET['id'];
    $stmt=$db->prepare('SELECT id,name,email,photo,department,semester,created_at FROM users WHERE id=? AND role="student"');
    $stmt->bind_param('i',$sid);$stmt->execute();
    $s=$stmt->get_result()->fetch_assoc();$stmt->close();
    if(!$s) respond(false,'Not found.');
    $stmt=$db->prepare('SELECT ta.*,t.title,t.subject FROM test_attempts ta JOIN tests t ON ta.test_id=t.id WHERE ta.student_id=? ORDER BY ta.submitted_at DESC');
    $stmt->bind_param('i',$sid);$stmt->execute();
    $attempts=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);$stmt->close();
    $stmt=$db->prepare('SELECT AVG(percentage) AS avg_score, COUNT(*) AS total FROM test_attempts WHERE student_id=?');
    $stmt->bind_param('i',$sid);$stmt->execute();
    $stats=$stmt->get_result()->fetch_assoc();$stmt->close();
    $stmt=$db->prepare('SELECT COUNT(*) AS total, SUM(status="present") AS present FROM attendance WHERE student_id=?');
    $stmt->bind_param('i',$sid);$stmt->execute();
    $att=$stmt->get_result()->fetch_assoc();$stmt->close();
    respond(true,'OK',['student'=>$s,'attempts'=>$attempts,'avg_score'=>round($stats['avg_score']??0,1),'total_tests'=>$stats['total'],'attendance'=>$att['total']>0?round($att['present']/$att['total']*100):0]);
}

$where=['u.role="student"'];$params=[];$types='';
if(!empty($_GET['department'])){$where[]='u.department=?';$params[]=clean($_GET['department']);$types.='s';}
if(!empty($_GET['semester']))  {$where[]='u.semester=?';  $params[]=clean($_GET['semester']);  $types.='s';}
if(!empty($_GET['search'])){$s='%'.clean($_GET['search']).'%';$where[]='(u.name LIKE ? OR u.email LIKE ?)';$params[]=$s;$params[]=$s;$types.='ss';}

$sql="SELECT u.id,u.name,u.email,u.photo,u.department,u.semester,ROUND(AVG(ta.percentage),1) AS avg_score,COUNT(ta.id) AS tests_taken FROM users u LEFT JOIN test_attempts ta ON ta.student_id=u.id WHERE ".implode(' AND ',$where)." GROUP BY u.id ORDER BY avg_score DESC";
$stmt=$db->prepare($sql);
if($types) $stmt->bind_param($types,...$params);
$stmt->execute();
respond(true,'OK',$stmt->get_result()->fetch_all(MYSQLI_ASSOC));
