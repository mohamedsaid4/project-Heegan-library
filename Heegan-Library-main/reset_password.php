<?php
require_once __DIR__.'/includes/bootstrap.php';
$token=(string)($_GET['token']??$_POST['token']??'');$valid=preg_match('/^[a-f0-9]{64}$/',$token);$error='';$done=false;$reset=null;
if($valid){$q=db()->prepare('SELECT id,user_id FROM password_resets WHERE token_hash=? AND expires_at>NOW() LIMIT 1');$q->execute([hash('sha256',$token)]);$reset=$q->fetch();}
if($_SERVER['REQUEST_METHOD']==='POST'){
 $pass=$_POST['password']??'';$confirm=$_POST['confirm_password']??'';
 if(!$reset)$error='This reset link is invalid or has expired.';
 elseif(strlen($pass)<8)$error='Password must contain at least 8 characters.';
 elseif($pass!==$confirm)$error='The passwords do not match.';
 else{$pdo=db();$pdo->beginTransaction();$pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($pass,PASSWORD_DEFAULT),$reset['user_id']]);$pdo->prepare('DELETE FROM password_resets WHERE user_id=?')->execute([$reset['user_id']]);$pdo->prepare('DELETE FROM remember_tokens WHERE user_id=?')->execute([$reset['user_id']]);$pdo->commit();$done=true;}
}
$pageTitle='Reset Password';require __DIR__.'/includes/header.php';?>
<div class="max-w-md mx-auto card mt-8"><h1 class="text-2xl font-bold mb-4">Set a new password</h1>
<?php if($done): ?><p class="bg-green-50 text-green-800 rounded-lg p-3">Your password has been updated. You can now sign in.</p><a class="btn mt-4" href="<?=url('login.php')?>">Go to login</a>
<?php elseif(!$reset): ?><p class="text-red-700">This reset link is invalid or has expired. Request a new one.</p><a class="btn mt-4" href="<?=url('forgot_password.php')?>">Request another link</a>
<?php else: ?><?php if($error): ?><p class="text-red-700 mb-3"><?=e($error)?></p><?php endif; ?><form method="post" class="space-y-4"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="token" value="<?=e($token)?>"><div><label class="label">New password</label><input class="field" type="password" name="password" minlength="8" required></div><div><label class="label">Confirm password</label><input class="field" type="password" name="confirm_password" minlength="8" required></div><button class="btn w-full">Update password</button></form><?php endif; ?></div><?php require __DIR__.'/includes/footer.php';?>