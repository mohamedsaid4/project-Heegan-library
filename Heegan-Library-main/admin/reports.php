<?php
require_once __DIR__.'/../includes/bootstrap.php';require_role(['Admin']);$pageTitle='Reports & Analytics';
$from=$_GET['from']??date('Y-m-01');$to=$_GET['to']??date('Y-m-d');
$valid=DateTime::createFromFormat('Y-m-d',$from)&&DateTime::createFromFormat('Y-m-d',$to);
if(!$valid){$from=date('Y-m-01');$to=date('Y-m-d');}
$stats=[
'Students'=>(int)db()->query("SELECT COUNT(*) FROM users WHERE role='Student'")->fetchColumn(),
'Staff'=>(int)db()->query("SELECT COUNT(*) FROM users WHERE role='Staff'")->fetchColumn(),
'Books'=>(int)db()->query('SELECT COUNT(*) FROM books')->fetchColumn(),
'Examinations'=>(int)db()->query('SELECT COUNT(*) FROM exams')->fetchColumn(),
'Quiz exams'=>(int)db()->query("SELECT COUNT(*) FROM exams WHERE exam_type='Quiz'")->fetchColumn(),
'Term exams'=>(int)db()->query("SELECT COUNT(*) FROM exams WHERE exam_type='Term Exam'")->fetchColumn(),
'Final exams'=>(int)db()->query("SELECT COUNT(*) FROM exams WHERE exam_type='Final Exam'")->fetchColumn(),
'Pending payments'=>(int)db()->query("SELECT COUNT(*) FROM payments WHERE status='PENDING_REVIEW'")->fetchColumn(),
'Approved payments'=>(int)db()->query("SELECT COUNT(*) FROM payments WHERE status='APPROVED'")->fetchColumn(),
'Rejected payments'=>(int)db()->query("SELECT COUNT(*) FROM payments WHERE status='REJECTED'")->fetchColumn()];
$q=db()->prepare("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='APPROVED' AND DATE(reviewed_at) BETWEEN ? AND ?");$q->execute([$from,$to]);$revenue=(float)$q->fetchColumn();
$q=db()->prepare('SELECT u.full_name,u.email,u.created_at FROM users u WHERE DATE(u.created_at) BETWEEN ? AND ? ORDER BY u.created_at DESC LIMIT 10');$q->execute([$from,$to]);$newUsers=$q->fetchAll();
$q=db()->prepare("SELECT p.amount,p.currency,p.status,p.created_at,u.full_name,e.title FROM payments p JOIN users u ON u.id=p.student_id JOIN exams e ON e.id=p.exam_id WHERE DATE(p.created_at) BETWEEN ? AND ? ORDER BY p.created_at DESC LIMIT 10");$q->execute([$from,$to]);$recentPayments=$q->fetchAll();
$q=db()->prepare('SELECT a.started_at,a.submitted_at,a.status,a.score,a.percentage,u.full_name,e.title FROM exam_attempts a JOIN users u ON u.id=a.student_id JOIN exams e ON e.id=a.exam_id WHERE DATE(a.started_at) BETWEEN ? AND ? ORDER BY a.started_at DESC LIMIT 10');$q->execute([$from,$to]);$attempts=$q->fetchAll();
require __DIR__.'/../includes/header.php';?>
<h1 class="text-2xl font-bold mb-1">Reports & Analytics</h1><p class="text-sm text-slate-500 mb-5">Live figures from Heegan Library records.</p>
<form class="card flex flex-wrap items-end gap-3 mb-5"><div><label class="label">From</label><input class="field" type="date" name="from" value="<?=e($from)?>"></div><div><label class="label">To</label><input class="field" type="date" name="to" value="<?=e($to)?>"></div><button class="btn">Apply date range</button></form>
<div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3 mb-6"><?php foreach($stats as $label=>$value): ?><div class="card"><p class="text-sm text-slate-500"><?=e($label)?></p><p class="text-2xl font-bold mt-1"><?=number_format($value)?></p></div><?php endforeach; ?><div class="card"><p class="text-sm text-slate-500">Approved revenue (<?=e($from)?> to <?=e($to)?>)</p><p class="text-2xl font-bold mt-1"><?=number_format($revenue,2)?></p></div></div>
<div class="grid lg:grid-cols-2 gap-5"><section class="card overflow-x-auto"><h2 class="font-bold mb-3">Recent registrations</h2><table class="table"><thead><tr><th>Name</th><th>Email</th><th>Date</th></tr></thead><tbody><?php foreach($newUsers as $v): ?><tr><td><?=e($v['full_name'])?></td><td><?=e($v['email'])?></td><td><?=e($v['created_at'])?></td></tr><?php endforeach; ?></tbody></table></section>
<section class="card overflow-x-auto"><h2 class="font-bold mb-3">Recent payments</h2><table class="table"><thead><tr><th>Student</th><th>Exam</th><th>Amount</th><th>Status</th></tr></thead><tbody><?php foreach($recentPayments as $v): ?><tr><td><?=e($v['full_name'])?></td><td><?=e($v['title'])?></td><td><?=e($v['currency'].' '.$v['amount'])?></td><td><?=e($v['status'])?></td></tr><?php endforeach; ?></tbody></table></section>
<section class="card overflow-x-auto lg:col-span-2"><h2 class="font-bold mb-3">Recent examination attempts</h2><table class="table"><thead><tr><th>Student</th><th>Exam</th><th>Started</th><th>Status</th><th>Score</th></tr></thead><tbody><?php foreach($attempts as $v): ?><tr><td><?=e($v['full_name'])?></td><td><?=e($v['title'])?></td><td><?=e($v['started_at'])?></td><td><?=e($v['status'])?></td><td><?=e((string)$v['score'])?> (<?=e((string)$v['percentage'])?>%)</td></tr><?php endforeach; ?></tbody></table></section></div>
<?php require __DIR__.'/../includes/footer.php';?>
