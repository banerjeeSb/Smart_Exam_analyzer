<?php
// ============================================================
//  backend/api/submit_test.php
//  POST → student submits quiz answers → auto graded
// ============================================================

require_once '../config/helpers.php';
require_once '../config/db.php';

$user = requireAuth('student');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') respond(false, 'POST only.');

$body      = getBody();
$testId    = (int)($body['test_id']   ?? 0);
$answers   = $body['answers']          ?? [];
$timeTaken = (int)($body['time_taken'] ?? 0);

if (!$testId || empty($answers)) respond(false, 'test_id and answers required.');

$db = getDB();

// Check already submitted
$stmt = $db->prepare('SELECT id FROM test_attempts WHERE test_id=? AND student_id=?');
$stmt->bind_param('ii',$testId,$user['id']); $stmt->execute(); $stmt->store_result();
if ($stmt->num_rows > 0) respond(false, 'Already submitted.');
$stmt->close();

// Fetch correct answers
$stmt = $db->prepare('SELECT id, correct_ans, marks FROM questions WHERE test_id=?');
$stmt->bind_param('i',$testId); $stmt->execute();
$correctMap=[]; $totalPossible=0;
$res=$stmt->get_result();
while($row=$res->fetch_assoc()){$correctMap[$row['id']]=$row;$totalPossible+=$row['marks'];}
$stmt->close();

// Grade
$score=0; $graded=[];
foreach($answers as $a){
    $qId=intval($a['question_id']??0); $sel=strtoupper(clean($a['selected_ans']??''));
    $isC=0;
    if(isset($correctMap[$qId])&&$sel===$correctMap[$qId]['correct_ans']){$score+=$correctMap[$qId]['marks'];$isC=1;}
    $graded[]=['qid'=>$qId,'sel'=>$sel,'correct'=>$isC];
}

// Get test total_marks
$stmt=$db->prepare('SELECT total_marks FROM tests WHERE id=?');
$stmt->bind_param('i',$testId);$stmt->execute();
$t=$stmt->get_result()->fetch_assoc();$stmt->close();
$total=$t['total_marks']??$totalPossible;
$pct=round($score/$total*100,2);

// Save attempt
$stmt=$db->prepare('INSERT INTO test_attempts (test_id,student_id,score,total_marks,percentage,time_taken) VALUES(?,?,?,?,?,?)');
$stmt->bind_param('iiiidi',$testId,$user['id'],$score,$total,$pct,$timeTaken);
if(!$stmt->execute()) respond(false,'Save failed.');
$attId=$stmt->insert_id;$stmt->close();

// Save answers
$as=$db->prepare('INSERT INTO attempt_answers (attempt_id,question_id,selected_ans,is_correct) VALUES(?,?,?,?)');
foreach($graded as $g){$as->bind_param('iisi',$attId,$g['qid'],$g['sel'],$g['correct']);$as->execute();}
$as->close();

respond(true,'Submitted!',['score'=>$score,'total'=>$total,'percentage'=>$pct,'attempt_id'=>$attId,
    'grade'=>$pct>=90?'A+':($pct>=75?'A':($pct>=60?'B':($pct>=45?'C':'F')))]);
