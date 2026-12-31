<?php
require_once __DIR__.'/includes/bootstrap.php';
if(current_user()) redirect(strtolower(current_user()['role']).'/dashboard.php');
$error='';$fac=db()->query('SELECT id,name FROM faculties ORDER BY name')->fetchAll();$deps=db()->query('SELECT id,name,faculty_id FROM departments ORDER BY name')->fetchAll();$years=db()->query('SELECT id,name FROM academic_years ORDER BY name DESC')->fetchAll();$sems=db()->query('SELECT s.id,s.name,y.name year_name FROM semesters s JOIN academic_years y ON y.id=s.academic_year_id ORDER BY y.name DESC,s.name')->fetchAll();
if($_SERVER['REQUEST_METHOD']==='POST'){
 $avatar=null;
 try{
  $name=trim($_POST['full_name']??'');$sid=trim($_POST['student_id']??'');$email=filter_var($_POST['email']??'',FILTER_VALIDATE_EMAIL);$phone=trim($_POST['phone']??'');$pass=$_POST['password']??'';$confirm=$_POST['confirm_password']??'';
  foreach(['faculty_id','department_id','academic_year_id','semester_id'] as $k)if(empty($_POST[$k]))throw new RuntimeException('Faculty, department, academic year and semester are required.');
  if(!$name||!$sid||!$email||!$phone||strlen($pass)<8||$pass!==$confirm)throw new RuntimeException('Complete all fields, use a valid email and matching password of at least 8 characters.');
  $check=db()->prepare('SELECT COUNT(*) FROM departments WHERE id=? AND faculty_id=?');$check->execute([$_POST['department_id'],$_POST['faculty_id']]);if(!(int)$check->fetchColumn())throw new RuntimeException('The selected department does not belong to the selected faculty.');
  $check=db()->prepare('SELECT COUNT(*) FROM semesters WHERE id=? AND academic_year_id=?');$check->execute([$_POST['semester_id'],$_POST['academic_year_id']]);if(!(int)$check->fetchColumn())throw new RuntimeException('The selected semester does not belong to the selected academic year.');
  $avatar=upload_profile_image($_FILES['profile_image']??['error'=>UPLOAD_ERR_NO_FILE]);
  $pdo=db();$pdo->beginTransaction();
  $q=$pdo->prepare("INSERT INTO users(full_name,student_id,email,username,phone,password_hash,role,status,profile_image) VALUES(?,?,?,?,?,?,'Student','active',?)");
  $q->execute([$name,$sid,$email,$sid,$phone,password_hash($pass,PASSWORD_DEFAULT),$avatar]);$uid=(int)$pdo->lastInsertId();
  $q=$pdo->prepare('INSERT INTO student_profiles(user_id,gender,faculty_id,department_id,academic_year_id,semester_id) VALUES(?,?,?,?,?,?)');
  $q->execute([$uid,$_POST['gender']??'prefer_not_say',$_POST['faculty_id'],$_POST['department_id'],$_POST['academic_year_id'],$_POST['semester_id']]);
  $pdo->commit();session_regenerate_id(true);$_SESSION['user_id']=$uid;$_SESSION['user']=['id'=>$uid,'full_name'=>$name,'email'=>$email,'role'=>'Student'];$_SESSION['last_activity']=time();notify($uid,'Welcome to Heegan Library','Your student account has been created successfully.');redirect('student/dashboard.php');
 }catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();if($avatar&&is_file(__DIR__.'/'.$avatar))@unlink(__DIR__.'/'.$avatar);$error=$e instanceof PDOException?'Student ID or email already exists.':$e->getMessage();}
}
$pageTitle='Student Registration';require __DIR__.'/includes/header.php';
?>
<div class="max-w-4xl mx-auto card"><h1 class="text-2xl font-bold">Create student account</h1><p class="text-slate-500 text-sm mb-5">Complete your student and academic information to access the library and examination archive.</p>
<?php if($error): ?><div class="bg-red-50 text-red-700 p-3 rounded-lg mb-4"><?=e($error)?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="grid md:grid-cols-2 gap-4">
<input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
<?php foreach(['full_name'=>'Full Name','student_id'=>'Student ID','email'=>'Email Address','phone'=>'Phone Number'] as $n=>$label): ?><div><label class="label"><?=e($label)?></label><input class="field" name="<?=$n?>" required value="<?=e($_POST[$n]??'')?>"></div><?php endforeach; ?>
<div><label class="label">Gender</label><select class="field" name="gender"><option value="prefer_not_say">Prefer not to say</option><option value="male">Male</option><option value="female">Female</option></select></div>
<div><label class="label">Profile image (optional, JPG/PNG/WEBP)</label><input class="field" type="file" name="profile_image" accept="image/jpeg,image/png,image/webp"></div>
<div><label class="label">Faculty *</label><select class="field" id="faculty" name="faculty_id" required><option value="">Select faculty</option><?php foreach($fac as $v): ?><option value="<?=$v['id']?>"><?=e($v['name'])?></option><?php endforeach; ?></select></div>
<div><label class="label">Department *</label><select class="field" id="department" name="department_id" required><option value="">Select department</option><?php foreach($deps as $v): ?><option data-faculty="<?=$v['faculty_id']?>" value="<?=$v['id']?>"><?=e($v['name'])?></option><?php endforeach; ?></select></div>
<div><label class="label">Academic year *</label><select class="field" name="academic_year_id" required><option value="">Select academic year</option><?php foreach($years as $v): ?><option value="<?=$v['id']?>"><?=e($v['name'])?></option><?php endforeach; ?></select></div>
<div><label class="label">Current semester *</label><select class="field" name="semester_id" required><option value="">Select semester</option><?php foreach($sems as $v): ?><option value="<?=$v['id']?>"><?=e($v['name'].' · '.$v['year_name'])?></option><?php endforeach; ?></select></div>
<div><label class="label">Password (minimum 8 characters)</label><input class="field" type="password" name="password" required minlength="8"></div>
<div><label class="label">Confirm password</label><input class="field" type="password" name="confirm_password" required></div>
<div class="md:col-span-2"><button class="btn w-full">Register and continue</button></div>
</form></div>
<script>const f=document.getElementById('faculty'),d=document.getElementById('department');function filterDepartments(){[...d.options].forEach((o,i)=>{if(!o.value)return;o.hidden=!!f.value&&o.dataset.faculty!==f.value;});if(d.selectedOptions[0]?.hidden)d.value='';}f.addEventListener('change',filterDepartments);filterDepartments();</script>
<?php require __DIR__.'/includes/footer.php'; ?>
