<?php
require_once __DIR__.'/includes/bootstrap.php';
require_login();
$userId=(int)$_SESSION['user_id'];
$pageTitle='Notifications';
$q=db()->prepare('SELECT id,title,message,is_read,created_at FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 100');
$q->execute([$userId]);
$rows=$q->fetchAll();
$mark=db()->prepare('UPDATE notifications SET is_read=1 WHERE user_id=? AND is_read=0');
$mark->execute([$userId]);
require __DIR__.'/includes/header.php';
?>
<div class="space-y-3">
 <?php if(!$rows): ?><div class="card text-slate-500">No notifications yet. New updates will appear here.</div>
 <?php else: foreach($rows as $r): ?>
  <article class="card border-l-4 <?=((int)$r['is_read']===0?'border-blue-600':'border-slate-200')?>">
   <div class="flex items-start justify-between gap-3"><h2 class="font-semibold"><?=e($r['title'])?></h2><?php if(!(int)$r['is_read']): ?><span class="text-xs rounded-full bg-blue-50 text-blue-700 px-2 py-1">New</span><?php endif; ?></div>
   <p class="text-sm text-slate-600 mt-1"><?=nl2br(e($r['message']??''))?></p>
   <time class="text-xs text-slate-400 mt-2 block"><?=e($r['created_at'])?></time>
  </article>
 <?php endforeach; endif; ?>
</div>
<?php require __DIR__.'/includes/footer.php'; ?>
