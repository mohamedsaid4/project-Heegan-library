<?php
require_once __DIR__.'/../includes/bootstrap.php';require_role(['Admin']);$pageTitle='User Management';$error='';
$fac=db()->query('SELECT id,name FROM faculties ORDER BY name')->fetchAll();$deps=db()->query('SELECT id,name,faculty_id FROM departments ORDER BY name')->fetchAll();$years=db()->query('SELECT id,name FROM academic_years ORDER BY name DESC')->fetchAll();$sems=db()->query('SELECT s.id,s.name,y.name year_name FROM semesters s JOIN academic_years y ON y.id=s.academic_year_id ORDER BY y.name DESC,s.name')->fetchAll();
$editId=(int)($_GET['edit']??0);$editing=null;
if($editId){$q=db()->prepare("SELECT u.*,sp.gender,sp.faculty_id,sp.department_id,sp.academic_year_id,sp.semester_id,st.job_title FROM users u LEFT JOIN student_profiles sp ON sp.user_id=u.id LEFT JOIN staff_profiles st ON st.user_id=u.id WHERE u.id=?");$q->execute([$editId]);$editing=$q->fetch();if(!$editing){flash('User not found.');redirect('admin/users.php');}}
if($_SERVER['REQUEST_METHOD']==='POST'){
 $avatar=null;$pdo=db();
 try{
  $action=$_POST['action']??'save';$uid=(int)($_POST['user_id']??0);
  if($action==='delete'){
   if($uid===(int)current_user()['id'])throw new RuntimeException('You cannot delete your own active administrator account.');
   $q=$pdo->prepare("SELECT role FROM users WHERE id=?");$q->execute([$uid]);$target=$q->fetch();
   if(!$target)throw new RuntimeException('User not found.');
   if($target['role']==='Admin' && (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='Admin' AND status='active'")->fetchColumn()<=1)throw new RuntimeException('You cannot delete the last active administrator.');
   $pdo->prepare('DELETE FROM users WHERE id=?')->execute([$uid]);log_activity('DELETE_USER','User #'.$uid);flash('User account deleted.');redirect('admin/users.php');
  }
  if($action==='reset_password'){
   $newPass=$_POST['new_password']??'';if($uid<1||strlen($newPass)<8)throw new RuntimeException('Enter a password with at least 8 characters.');
   $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($newPass,PASSWORD_DEFAULT),$uid]);
   try{$pdo->prepare('DELETE FROM remember_tokens WHERE user_id=?')->execute([$uid]);}catch(Throwable $e){}
   log_activity('ADMIN_PASSWORD_RESET','User #'.$uid);flash('Password reset successfully.');redirect('admin/users.php');
  }
  $name=trim($_POST['full_name']??'');$email=filter_var(trim($_POST['email']??''),FILTER_VALIDATE_EMAIL);$role=$_POST['role']??'Staff';$phone=trim($_POST['phone']??'');$pass=$_POST['password']??'';
  if(!$name||!$email||!in_array($role,['Admin','Staff','Student'],true))throw new RuntimeException('Check the name, email and role.');
  if($uid===(int)current_user()['id'] && $role!=='Admin')throw new RuntimeException('You cannot change your own administrator role.');
  $studentId=$role==='Student'?trim($_POST['student_id']??''):null;
  if($role==='Student'&&(!$studentId||empty($_POST['faculty_id'])||empty($_POST['department_id'])||empty($_POST['academic_year_id'])||empty($_POST['semester_id'])))throw new RuntimeException('Student accounts require Student ID, faculty, department, academic year and semester.');
  if(!$uid && strlen($pass)<8)throw new RuntimeException('New accounts require a password of at least 8 characters.');
  $avatar=upload_profile_image($_FILES['profile_image']??['error'=>UPLOAD_ERR_NO_FILE]);
  $pdo->beginTransaction();
  if($uid){
   $sql='UPDATE users SET full_name=?,email=?,username=?,phone=?,role=?,student_id=?'.($avatar?',profile_image=?':'').' WHERE id=?';
   $vals=[$name,$email,$email,$phone,$role,$studentId];if($avatar)$vals[]=$avatar;$vals[]=$uid;$pdo->prepare($sql)->execute($vals);
   if($pass!==''){if(strlen($pass)<8)throw new RuntimeException('Password must contain at least 8 characters.');$pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($pass,PASSWORD_DEFAULT),$uid]);}
   if($role==='Student')$pdo->prepare("INSERT INTO student_profiles(user_id,gender,faculty_id,department_id,academic_year_id,semester_id) VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE gender=VALUES(gender),faculty_id=VALUES(faculty_id),department_id=VALUES(department_id),academic_year_id=VALUES(academic_year_id),semester_id=VALUES(semester_id)")->execute([$uid,$_POST['gender']??'prefer_not_say',$_POST['faculty_id'],$_POST['department_id'],$_POST['academic_year_id'],$_POST['semester_id']]);
   else $pdo->prepare('DELETE FROM student_profiles WHERE user_id=?')->execute([$uid]);
   if($role==='Staff')$pdo->prepare("INSERT INTO staff_profiles(user_id,job_title,avatar) VALUES(?,?,?) ON DUPLICATE KEY UPDATE job_title=VALUES(job_title),avatar=COALESCE(VALUES(avatar),avatar)")->execute([$uid,trim($_POST['job_title']??'Library Staff'),$avatar]);
   log_activity('UPDATE_USER',$email.' ('.$role.')');$pdo->commit();flash('User account updated.');
  }else{
   $q=$pdo->prepare("INSERT INTO users(full_name,student_id,email,username,phone,password_hash,role,status,profile_image) VALUES(?,?,?,?,?,?,?,'active',?)");
   $q->execute([$name,$studentId,$email,$email,$phone,password_hash($pass,PASSWORD_DEFAULT),$role,$avatar]);$uid=(int)$pdo->lastInsertId();
   if($role==='Staff')$pdo->prepare('INSERT INTO staff_profiles(user_id,job_title,avatar) VALUES(?,?,?)')->execute([$uid,trim($_POST['job_title']??'Library Staff'),$avatar]);
   if($role==='Student')$pdo->prepare('INSERT INTO student_profiles(user_id,gender,faculty_id,department_id,academic_year_id,semester_id) VALUES(?,?,?,?,?,?)')->execute([$uid,$_POST['gender']??'prefer_not_say',$_POST['faculty_id'],$_POST['department_id'],$_POST['academic_year_id'],$_POST['semester_id']]);
   $pdo->commit();log_activity('CREATE_USER',$email.' ('.$role.')');flash($role.' account created successfully.');
  }
  if($avatar && $editing && !empty($editing['profile_image']) && is_file(__DIR__.'/../'.$editing['profile_image']))@unlink(__DIR__.'/../'.$editing['profile_image']);
  redirect('admin/users.php');
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();if($avatar&&is_file(__DIR__.'/../'.$avatar))@unlink(__DIR__.'/../'.$avatar);$error=$e instanceof PDOException?'Email, username or Student ID already exists, or this record is linked to other data.':$e->getMessage();}
}
$users=db()->query('SELECT u.id,u.full_name,u.student_id,u.email,u.phone,u.role,u.status,u.profile_image,u.created_at FROM users u ORDER BY u.id DESC')->fetchAll();
require __DIR__.'/../includes/header.php';?>
<div class="flex items-center justify-between mb-5"><div><h1 class="text-2xl font-bold">User Management</h1><p class="text-sm text-slate-500">Create, edit, reset passwords and manage account access.</p></div></div>
<div class="card mb-5"><h2 class="font-bold text-lg mb-3"><?=$editing?'Edit user account':'Create user account'?></h2><?php if($error): ?><p class="bg-red-50 text-red-700 rounded-lg p-3 mb-3"><?=e($error)?></p><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="grid md:grid-cols-3 gap-3"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="user_id" value="<?=(int)($editing['id']??0)?>">
<div><label class="label">Full name</label><input class="field" name="full_name" value="<?=e($editing['full_name']??'')?>" required></div><div><label class="label">Email</label><input class="field" type="email" name="email" value="<?=e($editing['email']??'')?>" required></div><div><label class="label">Phone</label><input class="field" name="phone" value="<?=e($editing['phone']??'')?>"></div>
<div><label class="label">Role</label><select class="field" name="role" id="user-role"><option value="Staff" <?=($editing['role']??'Staff')==='Staff'?'selected':''?>>Staff</option><option value="Student" <?=($editing['role']??'')==='Student'?'selected':''?>>Student</option><option value="Admin" <?=($editing['role']??'')==='Admin'?'selected':''?>>Admin</option></select></div><div><label class="label">Password <?=$editing?'(leave blank to keep current)':''?></label><input class="field" type="password" name="password" minlength="8" <?=$editing?'':'required'?>></div><div><label class="label">Profile image</label><input class="field" type="file" name="profile_image" accept="image/jpeg,image/png,image/webp"></div>
<div id="staff-fields"><label class="label">Job title</label><input class="field" name="job_title" value="<?=e($editing['job_title']??'Library Staff')?>"></div>
<div id="student-fields" class="md:col-span-3 grid md:grid-cols-3 gap-3 hidden">
<div><label class="label">Student ID</label><input class="field" name="student_id" value="<?=e($editing['student_id']??'')?>"></div><div><label class="label">Gender</label><select class="field" name="gender"><option value="prefer_not_say">Prefer not to say</option><option value="male" <?=($editing['gender']??'')==='male'?'selected':''?>>Male</option><option value="female" <?=($editing['gender']??'')==='female'?'selected':''?>>Female</option></select></div>
<div><label class="label">Faculty</label><select class="field" name="faculty_id" id="faculty"><option value="">Select</option><?php foreach($fac as $v): ?><option value="<?=$v['id']?>" <?=($editing['faculty_id']??'')==$v['id']?'selected':''?>><?=e($v['name'])?></option><?php endforeach; ?></select></div>
<div><label class="label">Department</label><select class="field" name="department_id" id="department"><option value="">Select</option><?php foreach($deps as $v): ?><option data-faculty="<?=$v['faculty_id']?>" value="<?=$v['id']?>" <?=($editing['department_id']??'')==$v['id']?'selected':''?>><?=e($v['name'])?></option><?php endforeach; ?></select></div>
<div><label class="label">Academic year</label><select class="field" name="academic_year_id"><option value="">Select</option><?php foreach($years as $v): ?><option value="<?=$v['id']?>" <?=($editing['academic_year_id']??'')==$v['id']?'selected':''?>><?=e($v['name'])?></option><?php endforeach; ?></select></div>
<div><label class="label">Semester</label><select class="field" name="semester_id"><option value="">Select</option><?php foreach($sems as $v): ?><option value="<?=$v['id']?>" <?=($editing['semester_id']??'')==$v['id']?'selected':''?>><?=e($v['name'].' · '.$v['year_name'])?></option><?php endforeach; ?></select></div></div>
<div class="md:col-span-3 flex gap-2"><button class="btn"><?=$editing?'Save changes':'Create account'?></button><?php if($editing): ?><a class="btn btn-secondary" href="<?=url('admin/users.php')?>">Cancel</a><?php endif; ?></div></form></div>
<div class="card overflow-x-auto"><table class="table"><thead><tr><th>User</th><th>Student ID</th><th>Email</th><th>Role</th><th>Status</th><th>Created</th><th>Actions</th></tr></thead><tbody><?php foreach($users as $u): ?><tr><td class="flex items-center gap-2"><img class="w-9 h-9 rounded-full object-cover" src="<?=e(profile_src($u['profile_image']))?>" alt=""><span><?=e($u['full_name'])?></span></td><td><?=e($u['student_id']??'—')?></td><td><?=e($u['email'])?></td><td><?=e($u['role'])?></td><td><?=e($u['status'])?></td><td><?=e($u['created_at'])?></td><td class="whitespace-nowrap"><a class="text-blue-700 font-semibold mr-2" href="<?=url('admin/users.php?edit='.$u['id'])?>">Edit</a><form method="post" class="inline" onsubmit="return confirm('Delete this account? This cannot be undone.')"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="user_id" value="<?=$u['id']?>"><button class="text-red-600 font-semibold">Delete</button></form><form method="post" class="flex gap-1 mt-2"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="reset_password"><input type="hidden" name="user_id" value="<?=$u['id']?>"><input class="field min-w-32" type="password" name="new_password" minlength="8" placeholder="New password" required><button class="text-blue-700 font-semibold">Reset</button></form></td></tr><?php endforeach; ?></tbody></table></div>
<script>const role=document.getElementById('user-role'),sf=document.getElementById('student-fields'),st=document.getElementById('staff-fields');function toggleRole(){sf.classList.toggle('hidden',role.value!=='Student');st.classList.toggle('hidden',role.value!=='Staff');}role.addEventListener('change',toggleRole);toggleRole();const f=document.getElementById('faculty'),d=document.getElementById('department');if(f&&d)f.addEventListener('change',()=>{[...d.options].forEach(o=>{if(o.value)o.hidden=!!f.value&&o.dataset.faculty!==f.value;});d.value='';});</script>
<?php require __DIR__.'/../includes/footer.php';?>