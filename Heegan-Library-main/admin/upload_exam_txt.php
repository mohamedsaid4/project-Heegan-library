<?php
require_once __DIR__.'/../includes/bootstrap.php'; require_role(['Admin','Staff']);
$error=''; $old=$_POST??[];
function heegan_parse_exam_txt(string $text): array {
 $text=preg_replace('/^\xEF\xBB\xBF/','',$text); if(str_contains($text,"\0")) throw new RuntimeException('TXT file contains invalid binary data.');
 $blocks=preg_split('/^\s*\[QUESTION\]\s*$/mi',$text,-1,PREG_SPLIT_NO_EMPTY);$out=[];
 foreach($blocks as $block){
  $data=[];foreach(preg_split('/\R/',$block) as $line){if(preg_match('/^\s*(Type|Question|Answer|Marks|A|B|C|D)\s*:\s*(.*?)\s*$/i',$line,$m))$data[strtoupper($m[1])]=$m[2];}
  $type=strtoupper(trim($data['TYPE']??''));$question=trim($data['QUESTION']??'');$answer=strtoupper(trim($data['ANSWER']??''));$marks=filter_var($data['MARKS']??'1',FILTER_VALIDATE_FLOAT);
  if($question===''||!in_array($type,['MCQ','TRUE_FALSE'],true)||$marks===false||$marks<=0)throw new RuntimeException('Every question needs Type, Question, Answer and positive Marks.');
  $options=[];if($type==='MCQ'){foreach(['A','B','C','D'] as $k){$v=trim($data[$k]??'');if($v!=='')$options[$k]=$v;}if(count($options)<2||!isset($options[$answer]))throw new RuntimeException('MCQ requires at least two options and an Answer matching an option letter.');}
  if($type==='TRUE_FALSE'&&!in_array($answer,['TRUE','FALSE'],true))throw new RuntimeException('TRUE_FALSE Answer must be TRUE or FALSE.');
  $out[]=['type'=>$type,'question'=>$question,'answer'=>$answer,'marks'=>(float)$marks,'options'=>$options];
 }
 if(!$out)throw new RuntimeException('No [QUESTION] blocks found in this TXT file.');return $out;
}
$fac=db()->query('SELECT id,name FROM faculties ORDER BY name')->fetchAll();
$deps=db()->query('SELECT id,name,faculty_id FROM departments ORDER BY name')->fetchAll();
$years=db()->query('SELECT id,name FROM academic_years ORDER BY name DESC')->fetchAll();
$sems=db()->query('SELECT s.id,s.name,y.name year_name FROM semesters s JOIN academic_years y ON y.id=s.academic_year_id ORDER BY y.name DESC,s.name')->fetchAll();
$courses=db()->query('SELECT id,code,name FROM courses ORDER BY name')->fetchAll();
if($_SERVER['REQUEST_METHOD']==='POST'){
 $storedPath=null;
 try{
  $title=trim($_POST['title']??'');$examType=$_POST['exam_type']??'';$mode=$_POST['exam_mode']??'document';$price=filter_var($_POST['price']??'0',FILTER_VALIDATE_FLOAT);
  $duration=filter_var($_POST['duration']??'60',FILTER_VALIDATE_INT);$attempts=filter_var($_POST['attempts']??'1',FILTER_VALIDATE_INT);
  if($title===''||!in_array($examType,['Quiz','Term Exam','Final Exam'],true)||!in_array($mode,['document','interactive'],true)||$price===false||$price<0||$duration===false||$duration<1||$attempts===false||$attempts<1)throw new RuntimeException('Check title, type, mode, price, duration and maximum attempts.');
  $file=$_FILES['txt']??null;if(!$file||$file['error']!==UPLOAD_ERR_OK||$file['size']<1||$file['size']>MAX_UPLOAD_BYTES)throw new RuntimeException('Select a TXT file smaller than 10 MB.');
  if(strtolower(pathinfo($file['name'],PATHINFO_EXTENSION))!=='txt')throw new RuntimeException('Only .txt files are accepted.');
  $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);if(!in_array($mime,['text/plain','application/octet-stream','text/x-c'],true))throw new RuntimeException('The uploaded file is not recognized as a plain-text file.');
  $content=file_get_contents($file['tmp_name']);if($content===false||trim($content)==='')throw new RuntimeException('The TXT file is empty.');
  if(!empty($_POST['department_id'])&&!empty($_POST['faculty_id'])){$v=db()->prepare('SELECT COUNT(*) FROM departments WHERE id=? AND faculty_id=?');$v->execute([$_POST['department_id'],$_POST['faculty_id']]);if(!(int)$v->fetchColumn())throw new RuntimeException('Selected department does not belong to the selected faculty.');}
  if(!empty($_POST['semester_id'])&&!empty($_POST['academic_year_id'])){$v=db()->prepare('SELECT COUNT(*) FROM semesters WHERE id=? AND academic_year_id=?');$v->execute([$_POST['semester_id'],$_POST['academic_year_id']]);if(!(int)$v->fetchColumn())throw new RuntimeException('Selected semester does not belong to the selected academic year.');}
  $questions=$mode==='interactive'?heegan_parse_exam_txt($content):[];
  $stored=bin2hex(random_bytes(20)).'.txt';$storedPath=__DIR__.'/../storage/examinations/'.$stored;
  if(!move_uploaded_file($file['tmp_name'],$storedPath))throw new RuntimeException('Could not store the TXT file.');
  $pdo=db();$pdo->beginTransaction();
  $q=$pdo->prepare("INSERT INTO exams(title,exam_type,faculty_id,department_id,academic_year_id,semester_id,course_id,description,price,exam_mode,duration_minutes,max_attempts,status,created_by) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
  $q->execute([$title,$examType,($_POST['faculty_id']??'')?:null,($_POST['department_id']??'')?:null,($_POST['academic_year_id']??'')?:null,($_POST['semester_id']??'')?:null,($_POST['course_id']??'')?:null,trim($_POST['description']??''),$price,$mode,$duration,$attempts,$_POST['status']??'published',$_SESSION['user_id']]);
  $eid=(int)$pdo->lastInsertId();
  $pdo->prepare("INSERT INTO exam_files(exam_id,original_name,stored_name,file_type,file_size) VALUES(?,?,?,'txt',?)")->execute([$eid,basename($file['name']),$stored,$file['size']]);
  foreach($questions as $i=>$item){
   $q=$pdo->prepare('INSERT INTO exam_questions(exam_id,question_text,question_type,correct_answer,marks,sort_order) VALUES(?,?,?,?,?,?)');$q->execute([$eid,$item['question'],$item['type'],$item['answer'],$item['marks'],$i+1]);$qid=(int)$pdo->lastInsertId();
   foreach($item['options'] as $key=>$value)$pdo->prepare('INSERT INTO exam_options(question_id,option_key,option_text) VALUES(?,?,?)')->execute([$qid,$key,$value]);
  }
  $pdo->commit();log_activity('UPLOAD_EXAM_TXT',$title);flash('Examination saved with its academic year and semester.');redirect(strtolower(current_user()['role']).'/exams.php');
 }catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();if($storedPath&&is_file($storedPath))@unlink($storedPath);$error=$e->getMessage();}
}
$pageTitle='Upload TXT Examination';require __DIR__.'/../includes/header.php';
?>
<div class="max-w-4xl mx-auto">
 <div class="mb-5"><a class="text-brand text-sm" href="<?=e(url(strtolower(current_user()['role']).'/exams.php'))?>">← Back to examinations</a><h1 class="text-2xl font-bold mt-2">Upload examination</h1><p class="text-slate-500 text-sm">Keep previous-semester exams in the archive by selecting their original academic year and semester.</p></div>
 <?php if($error): ?><div class="bg-red-50 text-red-700 rounded-xl p-4 mb-4"><?=e($error)?></div><?php endif; ?>
 <form method="post" enctype="multipart/form-data" class="card grid md:grid-cols-2 gap-4">
 <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
 <div class="md:col-span-2"><label class="label">Examination title</label><input class="field" name="title" required value="<?=e($old['title']??'')?>"></div>
 <div><label class="label">Exam type</label><select class="field" name="exam_type"><option>Quiz</option><option>Term Exam</option><option>Final Exam</option></select></div>
 <div><label class="label">Exam mode</label><select class="field" name="exam_mode"><option value="document">Document Mode</option><option value="interactive">Interactive Exam</option></select></div>
 <div><label class="label">Faculty</label><select class="field" name="faculty_id"><option value="">Select faculty</option><?php foreach($fac as $v): ?><option value="<?=$v['id']?>"><?=e($v['name'])?></option><?php endforeach; ?></select></div>
 <div><label class="label">Department</label><select class="field" name="department_id"><option value="">Select department</option><?php foreach($deps as $v): ?><option value="<?=$v['id']?>"><?=e($v['name'])?></option><?php endforeach; ?></select></div>
 <div><label class="label">Academic year</label><select class="field" name="academic_year_id"><option value="">Select academic year</option><?php foreach($years as $v): ?><option value="<?=$v['id']?>"><?=e($v['name'])?></option><?php endforeach; ?></select></div>
 <div><label class="label">Semester</label><select class="field" name="semester_id"><option value="">Select semester</option><?php foreach($sems as $v): ?><option value="<?=$v['id']?>"><?=e($v['name'].' · '.$v['year_name'])?></option><?php endforeach; ?></select></div>
 <div><label class="label">Course / Subject</label><select class="field" name="course_id"><option value="">Select course</option><?php foreach($courses as $v): ?><option value="<?=$v['id']?>"><?=e(trim(($v['code']??'').' '.$v['name']))?></option><?php endforeach; ?></select></div>
 <div><label class="label">Price (0 = free)</label><input class="field" type="number" step=".01" min="0" name="price" value="0" required></div>
 <div><label class="label">Duration (minutes)</label><input class="field" type="number" min="1" name="duration" value="60" required></div>
 <div><label class="label">Maximum attempts</label><input class="field" type="number" min="1" name="attempts" value="1" required></div>
 <div><label class="label">Publication status</label><select class="field" name="status"><option value="published">Published</option><option value="draft">Draft</option><option value="unpublished">Unpublished</option></select></div>
 <div class="md:col-span-2"><label class="label">Description</label><textarea class="field" name="description" rows="3"></textarea></div>
 <div class="md:col-span-2"><label class="label">TXT examination file (max 10 MB)</label><input class="field" type="file" name="txt" accept=".txt,text/plain" required><p class="text-xs text-slate-500 mt-1">Document mode accepts readable text. Interactive mode requires structured [QUESTION] blocks.</p></div>
 <div class="md:col-span-2"><button class="btn">Validate and upload examination</button></div>
 </form>
</div>
<?php require __DIR__.'/../includes/footer.php'; ?>
