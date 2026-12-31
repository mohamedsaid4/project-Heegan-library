<?php
require_once __DIR__.'/../includes/bootstrap.php';
if((int)db()->query("SELECT COUNT(*) FROM users WHERE role='Admin'")->fetchColumn()>0){http_response_code(403);exit('An Admin already exists. Setup is closed.');}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $avatar=null;
 try{$name=trim($_POST['name']??'');$email=filter_var($_POST['email']??'',FILTER_VALIDATE_EMAIL);$pass=$_POST['password']??'';
 if(!$name||!$email||strlen($pass)<12)throw new RuntimeException('Use valid details and a password of at least 12 characters.');
 $avatar=upload_profile_image($_FILES['profile_image']??['error'=>UPLOAD_ERR_NO_FILE]);
 $s=db()->prepare("INSERT INTO users(full_name,email,username,password_hash,role,status,profile_image) VALUES(?,?,?,?,'Admin','active',?)");$s->execute([$name,$email,$email,password_hash($pass,PASSWORD_DEFAULT),$avatar]);log_activity('INITIAL_ADMIN_CREATED');header('Location: '.url('login.php'));exit;
 }catch(Throwable $e){if($avatar&&is_file(__DIR__.'/../'.$avatar))@unlink(__DIR__.'/../'.$avatar);$error=$e instanceof PDOException?'Email already exists.':$e->getMessage();}
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><script src="https://cdn.tailwindcss.com"></script><title>Heegan setup</title></head><body class="bg-slate-100 p-8"><form method="post" enctype="multipart/form-data" class="bg-white max-w-md mx-auto p-8 rounded-xl space-y-4 shadow-sm"><h1 class="text-2xl font-bold">Create first Admin</h1><p class="text-sm text-slate-500">This one-time setup closes after the first Admin is created.</p><?php if($error):?><p class="text-red-600"><?=e($error)?></p><?php endif;?><input class="border p-3 w-full rounded" name="name" placeholder="Full name" required><input class="border p-3 w-full rounded" name="email" type="email" placeholder="Email" required><input class="border p-3 w-full rounded" name="password" type="password" minlength="12" placeholder="Password (12+ characters)" required><label class="block text-sm">Profile image (optional)<input class="border p-3 w-full rounded mt-1" type="file" name="profile_image" accept="image/jpeg,image/png,image/webp"></label><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><button class="bg-blue-800 text-white p-3 w-full rounded">Create Admin</button></form></body></html>
