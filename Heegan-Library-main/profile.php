<?php
require_once __DIR__.'/includes/bootstrap.php';require_login();$u=current_user();$error='';$q=db()->prepare('SELECT u.*,sp.gender FROM users u LEFT JOIN student_profiles sp ON sp.user_id=u.id WHERE u.id=?');$q->execute([$u['id']]);$me=$q->fetch();
if($_SERVER['REQUEST_METHOD']==='POST'){
 $newAvatar=null;
 try{
  $name=trim($_POST['full_name']??'');$phone=trim($_POST['phone']??'');if($name==='')throw new RuntimeException('Full name is required.');
  $newAvatar=upload_profile_image($_FILES['profile_image']??['error'=>UPLOAD_ERR_NO_FILE]);
  $password=$_POST['new_password']??'';$confirm=$_POST['confirm_password']??'';
  if($password!==''&&(strlen($password)<8||$password!==$confirm))throw new RuntimeException('New passwords must match and contain at least 8 characters.');
  $pdo=db();$pdo->beginTransaction();
  if($newAvatar)$pdo->prepare('UPDATE users SET full_name=?,phone=?,profile_image=? WHERE id=?')->execute([$name,$phone,$newAvatar,$u['id']]);
  else $pdo->prepare('UPDATE users SET full_name=?,phone=? WHERE id=?')->execute([$name,$phone,$u['id']]);
  if($password!=='')$pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($password,PASSWORD_DEFAULT),$u['id']]);
  $pdo->commit();
  if($newAvatar&&$me['profile_image']&&is_file(__DIR__.'/'.$me['profile_image']))@unlink(__DIR__.'/'.$me['profile_image']);
  $_SESSION['user']['full_name']=$name;flash('Profile updated successfully.');redirect('profile.php');
 }catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();if($newAvatar&&is_file(__DIR__.'/'.$newAvatar))@unlink(__DIR__.'/'.$newAvatar);$error=$e->getMessage();}
}
$pageTitle='My Profile';require __DIR__.'/includes/header.php';?>
<div class="max-w-2xl mx-auto card"><h1 class="text-2xl font-bold mb-5">My Profile</h1><?php if($error): ?><p class="bg-red-50 text-red-700 p-3 rounded-lg mb-4"><?=e($error)?></p><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="space-y-4"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
<div class="flex items-center gap-4"><img src="<?=e(profile_src($me['profile_image'],$me['gender']??null))?>" class="w-20 h-20 rounded-full object-cover border" alt="Profile image"><div><p class="font-semibold"><?=e($me['role'])?></p><p class="text-sm text-slate-500"><?=e($me['email'])?></p></div></div>
<div><label class="label">Profile image</label><input class="field" type="file" name="profile_image" accept="image/jpeg,image/png,image/webp"></div>
<div><label class="label">Full name</label><input class="field" name="full_name" value="<?=e($me['full_name'])?>" required></div>
<div><label class="label">Phone</label><input class="field" name="phone" value="<?=e($me['phone']??'')?>"></div>
<hr><h2 class="font-semibold">Change password (optional)</h2>
<div><label class="label">New password</label><input class="field" type="password" name="new_password" minlength="8"></div><div><label class="label">Confirm new password</label><input class="field" type="password" name="confirm_password" minlength="8"></div>
<button class="btn">Save profile</button></form></div><?php require __DIR__.'/includes/footer.php';?>
