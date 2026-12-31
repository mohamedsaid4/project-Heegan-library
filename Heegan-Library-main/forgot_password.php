<?php
require_once __DIR__.'/includes/bootstrap.php';
if(current_user()) redirect(strtolower(current_user()['role']).'/dashboard.php');
$message='If the address belongs to an active account, a password-reset link will be sent.';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $email=filter_var(trim($_POST['email']??''),FILTER_VALIDATE_EMAIL);
 if($email){
  try{
   $q=db()->prepare("SELECT id,full_name,email FROM users WHERE email=? AND status='active' LIMIT 1");$q->execute([$email]);$user=$q->fetch();
   if($user){
    $token=bin2hex(random_bytes(32));$hash=hash('sha256',$token);
    db()->prepare('DELETE FROM password_resets WHERE user_id=?')->execute([$user['id']]);
    db()->prepare('INSERT INTO password_resets(user_id,token_hash,expires_at) VALUES(?,?,DATE_ADD(NOW(),INTERVAL 30 MINUTE))')->execute([$user['id'],$hash]);
    $link=url('reset_password.php?token='.rawurlencode($token));
    $body="Hello {$user['full_name']},\n\nUse this link within 30 minutes to reset your Heegan Library password:\n{$link}\n\nIf you did not request this, ignore this email.";
    $headers='From: '.MAIL_FROM."\r\n".'Content-Type: text/plain; charset=UTF-8';
    @mail($user['email'],'Heegan Library password reset',$body,$headers);
   }
  }catch(Throwable $e){error_log('Password reset request failed: '.$e->getMessage());}
 }
 $sent=true;
}
$pageTitle='Forgot Password';require __DIR__.'/includes/header.php';?>
<div class="max-w-md mx-auto card mt-8"><h1 class="text-2xl font-bold mb-2">Forgot password?</h1><p class="text-sm text-slate-500 mb-5">Enter your account email. If it is registered, we will send a secure reset link valid for 30 minutes.</p>
<?php if(!empty($sent)): ?><div class="rounded-lg bg-blue-50 text-blue-800 p-3 text-sm"><?=e($message)?></div><?php else: ?><form method="post" class="space-y-4"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><div><label class="label">Email address</label><input class="field" type="email" name="email" autocomplete="email" required></div><button class="btn w-full">Send reset link</button></form><?php endif; ?>
<p class="text-sm mt-5"><a class="text-brand font-semibold" href="<?=url('login.php')?>">Back to login</a></p></div><?php require __DIR__.'/includes/footer.php';?>