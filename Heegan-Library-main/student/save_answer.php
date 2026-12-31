<?php
require_once __DIR__.'/../includes/bootstrap.php';require_role(['Student']);
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit;}
$attemptId=(int)($_POST['attempt_id']??0);$questionId=(int)($_POST['question_id']??0);$answer=trim((string)($_POST['answer']??''));$examId=(int)($_POST['exam_id']??0);
$q=db()->prepare("SELECT a.started_at,e.duration_minutes FROM exam_attempts a JOIN exams e ON e.id=a.exam_id WHERE a.id=? AND a.exam_id=? AND a.student_id=? AND a.status='in_progress'");
$q->execute([$attemptId,$examId,$_SESSION['user_id']]);$attempt=$q->fetch();
if(!$attempt){http_response_code(403);exit('Attempt is not active.');}
if(time()>strtotime($attempt['started_at'])+(int)$attempt['duration_minutes']*60){http_response_code(403);exit('Time expired.');}
$q=db()->prepare('SELECT question_type FROM exam_questions WHERE id=? AND exam_id=?');$q->execute([$questionId,$examId]);$type=$q->fetchColumn();
if(!$type){http_response_code(400);exit('Invalid question.');}
if($answer!==''){
 if($type==='MCQ'){$v=db()->prepare('SELECT COUNT(*) FROM exam_options WHERE question_id=? AND option_key=?');$v->execute([$questionId,$answer]);if(!(int)$v->fetchColumn()){http_response_code(400);exit('Invalid option.');}}
 elseif($type==='TRUE_FALSE'&&!in_array($answer,['TRUE','FALSE'],true)){http_response_code(400);exit('Invalid answer.');}
}
db()->prepare('INSERT INTO exam_answers(attempt_id,question_id,answer_text) VALUES(?,?,?) ON DUPLICATE KEY UPDATE answer_text=VALUES(answer_text)')->execute([$attemptId,$questionId,$answer]);
header('Content-Type: application/json');echo json_encode(['saved'=>true]);
