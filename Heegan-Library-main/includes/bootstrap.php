<?php
declare(strict_types=1);
require_once __DIR__.'/../config/database.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
 session_set_cookie_params(['httponly'=>true,'secure'=>(!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off'),'samesite'=>'Lax']);
 session_start();
}
if (isset($_SESSION['last_activity']) && time()-(int)$_SESSION['last_activity']>SESSION_TIMEOUT) {
 $_SESSION=[]; session_destroy(); session_start(); $_SESSION['flash']='Your session expired. Please log in again.';
}
if (!empty($_SESSION['user_id'])) $_SESSION['last_activity']=time();
function e(?string $v): string { return htmlspecialchars($v ?? '',ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function url(string $p=''): string { return rtrim(BASE_URL,'/').'/'.ltrim($p,'/'); }
function redirect(string $p): never { header('Location: '.url($p)); exit; }
function csrf_token(): string { if(empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrf_check(): void {
 if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $known = $_SESSION['csrf'] ?? '';
  $sent = $_POST['csrf'] ?? '';
  if (!is_string($known) || $known === '' || !is_string($sent) || $sent === '' || !hash_equals($known, $sent)) {
   http_response_code(419);
   $login = e(url('login.php'));
   echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><script src="https://cdn.tailwindcss.com"></script><body class="bg-slate-50 min-h-screen grid place-items-center p-6"><main class="bg-white border rounded-2xl shadow-sm p-8 max-w-lg w-full"><h1 class="text-xl font-bold text-slate-800">Your form session expired</h1><p class="text-slate-600 my-3">For security, this request was not processed. Your saved records have not been changed. Sign in again, reopen the form and submit it once more.</p><a class="inline-block bg-blue-800 text-white rounded-lg px-5 py-3" href="'.$login.'">Return to login</a><button class="ml-2 underline text-blue-800" onclick="location.reload()">Refresh</button></main></body></html>';
   exit;
  }
 }
}
function upload_profile_image(array $file): ?string {
 if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
 if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK || ($file['size'] ?? 0) > 3*1024*1024) throw new RuntimeException('Profile image must be smaller than 3 MB.');
 $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
 $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??null;
 if(!$ext) throw new RuntimeException('Profile image must be JPG, PNG or WEBP.');
 $name=bin2hex(random_bytes(18)).'.'.$ext;
 $dir=__DIR__.'/../uploads/profiles/';
 if(!is_dir($dir) && !mkdir($dir,0750,true)) throw new RuntimeException('Cannot create profile image folder.');
 if(!move_uploaded_file($file['tmp_name'],$dir.$name)) throw new RuntimeException('Could not save profile image.');
 return 'uploads/profiles/'.$name;
}
function profile_src(?string $path, ?string $gender=null): string {
 if($path && preg_match('~^uploads/profiles/[a-zA-Z0-9._-]+$~',$path) && is_file(__DIR__.'/../'.$path)) return url($path);
 if($gender==='male') return url('assets/images/avatar-male.svg');
 if($gender==='female') return url('assets/images/avatar-female.svg');
 return url('assets/images/default-avatar.svg');
}

function flash(?string $message=null): ?string { if($message!==null){$_SESSION['flash']=$message;return null;} $m=$_SESSION['flash']??null;unset($_SESSION['flash']);return $m; }
function current_user(): ?array { return $_SESSION['user']??null; }
function require_login(): void { if(empty($_SESSION['user_id'])) redirect('login.php'); }
function require_role(array $roles): void { require_login(); if(!in_array($_SESSION['user']['role']??'', $roles,true)){http_response_code(403);exit('403 - Access denied');} }
function log_activity(string $action, string $detail=''): void { try { $s=db()->prepare('INSERT INTO activity_logs(user_id,action,details,ip_address) VALUES(?,?,?,?)');$s->execute([$_SESSION['user_id']??null,$action,$detail,$_SERVER['REMOTE_ADDR']??null]); } catch(Throwable $e){} }
function notify(int $userId,string $title,string $message): void { $s=db()->prepare('INSERT INTO notifications(user_id,title,message) VALUES(?,?,?)');$s->execute([$userId,$title,$message]); }

/**
 * Send a notification to users with the selected roles.
 * Notification failures must never interrupt a payment operation.
 */
function notify_roles(array $roles, string $title, string $message, ?int $excludeUserId=null): void {
 if (!$roles) return;
 try {
  $roles = array_values(array_unique(array_filter($roles, 'is_string')));
  if (!$roles) return;
  $marks = implode(',', array_fill(0, count($roles), '?'));
  $sql = "SELECT id FROM users WHERE status='active' AND role IN ($marks)";
  $args = $roles;
  if ($excludeUserId !== null) {
   $sql .= ' AND id <> ?';
   $args[] = $excludeUserId;
  }
  $q = db()->prepare($sql);
  $q->execute($args);
  $insert = db()->prepare('INSERT INTO notifications(user_id,title,message) VALUES(?,?,?)');
  foreach ($q->fetchAll(PDO::FETCH_COLUMN) as $uid) {
   try { $insert->execute([(int)$uid, $title, $message]); }
   catch (Throwable $e) { error_log('Role notification insert failed: '.$e->getMessage()); }
  }
 } catch (Throwable $e) {
  error_log('Role notification failed: '.$e->getMessage());
 }
}

function remember_cookie_name(): string { return 'heegan_remember'; }
function restore_remembered_login(): void {
 if (!empty($_SESSION['user_id']) || empty($_COOKIE[remember_cookie_name()])) return;
 $parts=explode(':',(string)$_COOKIE[remember_cookie_name()],2);
 if(count($parts)!==2 || !preg_match('/^[a-f0-9]{32}$/',$parts[0]) || !preg_match('/^[a-f0-9]{64}$/',$parts[1])) return;
 try {
  $q=db()->prepare("SELECT rt.id,rt.user_id,rt.validator_hash,u.full_name,u.email,u.role,u.status
    FROM remember_tokens rt JOIN users u ON u.id=rt.user_id
    WHERE rt.selector=? AND rt.expires_at>NOW() AND u.status='active' LIMIT 1");
  $q->execute([$parts[0]]);$row=$q->fetch();
  if($row && hash_equals($row['validator_hash'],hash('sha256',$parts[1]))) {
   session_regenerate_id(true);
   $_SESSION['user_id']=(int)$row['user_id'];
   $_SESSION['user']=['id'=>(int)$row['user_id'],'full_name'=>$row['full_name'],'email'=>$row['email'],'role'=>$row['role']];
   $_SESSION['last_activity']=time();
   db()->prepare('DELETE FROM remember_tokens WHERE id=?')->execute([$row['id']]);
   $selector=bin2hex(random_bytes(16));$validator=bin2hex(random_bytes(32));
   db()->prepare('INSERT INTO remember_tokens(user_id,selector,validator_hash,expires_at) VALUES(?,?,?,DATE_ADD(NOW(),INTERVAL 14 DAY))')->execute([$row['user_id'],$selector,hash('sha256',$validator)]);
   setcookie(remember_cookie_name(),$selector.':'.$validator,['expires'=>time()+1209600,'path'=>'/Heegan-Library','httponly'=>true,'secure'=>(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off'),'samesite'=>'Lax']);
  } else {
   setcookie(remember_cookie_name(),'', ['expires'=>time()-3600,'path'=>'/Heegan-Library','httponly'=>true,'samesite'=>'Lax']);
  }
 } catch(Throwable $e) {
  // The SQL patch must be imported to enable persistent login. Normal session login remains available.
 }
}
function issue_remember_token(int $userId): void {
 $selector=bin2hex(random_bytes(16));$validator=bin2hex(random_bytes(32));
 db()->prepare('INSERT INTO remember_tokens(user_id,selector,validator_hash,expires_at) VALUES(?,?,?,DATE_ADD(NOW(),INTERVAL 14 DAY))')->execute([$userId,$selector,hash('sha256',$validator)]);
 setcookie(remember_cookie_name(),$selector.':'.$validator,['expires'=>time()+1209600,'path'=>'/Heegan-Library','httponly'=>true,'secure'=>(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off'),'samesite'=>'Lax']);
}
function clear_remember_token(): void {
 $raw=(string)($_COOKIE[remember_cookie_name()]??'');$parts=explode(':',$raw,2);
 if(count($parts)===2 && preg_match('/^[a-f0-9]{32}$/',$parts[0])) {
  try { db()->prepare('DELETE FROM remember_tokens WHERE selector=?')->execute([$parts[0]]); } catch(Throwable $e) {}
 }
 setcookie(remember_cookie_name(),'', ['expires'=>time()-3600,'path'=>'/Heegan-Library','httponly'=>true,'secure'=>(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off'),'samesite'=>'Lax']);
}

restore_remembered_login();
csrf_check();
