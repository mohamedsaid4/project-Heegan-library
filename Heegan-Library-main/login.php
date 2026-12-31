<?php
require_once __DIR__.'/includes/bootstrap.php';
if(current_user()) redirect(strtolower(current_user()['role']).'/dashboard.php');
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $id=trim($_POST['identity']??'');$q=db()->prepare("SELECT * FROM users WHERE (email=? OR username=?) AND status='active' LIMIT 1");$q->execute([$id,$id]);$u=$q->fetch();
 if($u && password_verify($_POST['password']??'',$u['password_hash'])){
  session_regenerate_id(true);$_SESSION['user_id']=(int)$u['id'];$_SESSION['user']=['id'=>(int)$u['id'],'full_name'=>$u['full_name'],'email'=>$u['email'],'role'=>$u['role']];$_SESSION['last_activity']=time();
  log_activity('LOGIN','User logged in');
  if(!empty($_POST['remember'])) { try { issue_remember_token((int)$u['id']); } catch(Throwable $e) { $error='Login succeeded, but Remember Me is unavailable until the database update is imported.'; } }
  if(!$error) redirect(strtolower($u['role']).'/dashboard.php');
 } else $error='Invalid login details or inactive account.';
}
$pageTitle='Login';require __DIR__.'/includes/header.php';?>
<div class="max-w-md mx-auto card mt-8">
 <div class="text-center mb-6"><div class="w-14 h-14 rounded-2xl bg-blue-100 text-brand grid place-items-center mx-auto text-2xl"><i class="fa fa-lock"></i></div><h1 class="text-2xl font-bold mt-3">Welcome back</h1><p class="text-sm text-slate-500">Sign in to your Heegan Library account</p></div>
 <?php if($error): ?><p class="text-red-600 text-sm mb-3"><?=e($error)?></p><?php endif; ?>
 <form method="post" class="space-y-4"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><div><label class="label">Email or Username</label><input class="field" name="identity" autocomplete="username" required></div><div><label class="label">Password</label><input class="field" type="password" name="password" autocomplete="current-password" required></div><div class="flex items-center justify-between text-sm"><label class="flex items-center gap-2"><input type="checkbox" name="remember" value="1"> Remember me for 14 days</label><a class="text-brand font-semibold" href="<?=url('forgot_password.php')?>">Forgot password?</a></div><button class="btn w-full">Login</button></form>
 <p class="text-center text-sm mt-5">New student? <a class="text-brand font-semibold" href="<?=url('register.php')?>">Create account</a></p>
</div><?php require __DIR__.'/includes/footer.php';?>