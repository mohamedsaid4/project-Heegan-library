<?php
// Shared, server-side CRUD screens. $entity controls a strict allow-list of fields and SQL identifiers.
$schemas=[
'books'=>['title'=>'Books','table'=>'books','fields'=>['title'=>'Book Title','author'=>'Author','description'=>'Description','category_id'=>'Category ID','faculty_id'=>'Faculty ID','department_id'=>'Department ID','semester_id'=>'Semester ID','status'=>'Status','allow_download'=>'Allow Download'],'required'=>['title','author']],
'exams'=>['title'=>'Examinations','table'=>'exams','fields'=>['title'=>'Exam Title','exam_type'=>'Type (Quiz/Term Exam/Final Exam)','faculty_id'=>'Faculty ID','department_id'=>'Department ID','academic_year_id'=>'Academic Year ID','semester_id'=>'Semester ID','course_id'=>'Course ID','description'=>'Description','price'=>'Price','exam_mode'=>'Mode (document/interactive)','duration_minutes'=>'Duration Minutes','max_attempts'=>'Maximum Attempts','status'=>'Status'],'required'=>['title','exam_type','exam_mode']],
'faculties'=>['title'=>'Faculties','table'=>'faculties','fields'=>['name'=>'Faculty Name','description'=>'Description'],'required'=>['name']],
'departments'=>['title'=>'Departments','table'=>'departments','fields'=>['faculty_id'=>'Faculty ID','name'=>'Department Name'],'required'=>['faculty_id','name']],
'payments'=>['title'=>'Payments','table'=>'payments','fields'=>[],'required'=>[]]
];
$cfg=$schemas[$entity]??null;if(!$cfg){http_response_code(404);exit('Unknown module');}
if($entity==='payments'){$rows=db()->query("SELECT p.*,u.full_name,e.title exam_title FROM payments p JOIN users u ON u.id=p.student_id JOIN exams e ON e.id=p.exam_id ORDER BY p.created_at DESC")->fetchAll();}
else{$rows=db()->query('SELECT * FROM '.$cfg['table'].' ORDER BY id DESC')->fetchAll();}
if($_SERVER['REQUEST_METHOD']==='POST' && $entity!=='payments'){
 $id=(int)($_POST['id']??0);$data=[];foreach($cfg['fields'] as $key=>$label){$v=trim($_POST[$key]??'');if(in_array($key,['description'],true))$v=$_POST[$key]??'';$data[$key]=$v===''?null:$v;}
 foreach($cfg['required'] as $r){if(empty($data[$r])){flash('Please complete required fields.');redirect(strtolower(current_user()['role']).'/'.$entity.'.php');}}
 if($id){$set=implode(',',array_map(fn($k)=>"$k=?",array_keys($data)));$vals=array_values($data);$vals[]=$id;$s=db()->prepare("UPDATE {$cfg['table']} SET $set WHERE id=?");$s->execute($vals);log_activity('UPDATE',$entity.' #'.$id);flash('Record updated.');}
 else{$cols=implode(',',array_keys($data));$marks=implode(',',array_fill(0,count($data),'?'));$s=db()->prepare("INSERT INTO {$cfg['table']}($cols) VALUES($marks)");$s->execute(array_values($data));log_activity('CREATE',$entity);flash('Record created.');}
 redirect(strtolower(current_user()['role']).'/'.$entity.'.php');
}
if(isset($_POST['delete_id']) && $entity!=='payments'){$deleteId=(int)$_POST['delete_id'];$s=db()->prepare("DELETE FROM {$cfg['table']} WHERE id=?");$s->execute([$deleteId]);log_activity('DELETE',$entity.' #'.$deleteId);flash('Record deleted if it was not referenced.');redirect(strtolower(current_user()['role']).'/'.$entity.'.php');}
