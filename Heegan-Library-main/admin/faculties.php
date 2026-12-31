<?php
require_once __DIR__.'/../includes/bootstrap.php';require_role(['Admin']);$pageTitle='Faculties';$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{$id=(int)($_POST['id']??0);$name=trim($_POST['name']??'');$description=trim($_POST['description']??'');
 if(($_POST['action']??'')==='delete'){db()->prepare('DELETE FROM faculties WHERE id=?')->execute([$id]);flash('Faculty deleted if no academic records depend on it.');redirect('admin/faculties.php');}
 if($name==='')throw new RuntimeException('Faculty name is required.');
 if($id)db()->prepare('UPDATE faculties SET name=?,description=? WHERE id=?')->execute([$name,$description,$id]);
 else db()->prepare('INSERT INTO faculties(name,description) VALUES(?,?)')->execute([$name,$description]);
 flash('Faculty saved.');redirect('admin/faculties.php');
 }catch(Throwable $e){$error=$e instanceof PDOException?'Faculty name already exists or it is referenced by other records.':$e->getMessage();}
}
$rows=db()->query('SELECT * FROM faculties ORDER BY name')->fetchAll();$edit=(int)($_GET['edit']??0);$editing=null;if($edit){$q=db()->prepare('SELECT * FROM faculties WHERE id=?');$q->execute([$edit]);$editing=$q->fetch();}
require __DIR__.'/../includes/header.php';?>
<div class="flex justify-between mb-5"><div><h1 class="text-2xl font-bold">Faculties</h1><p class="text-sm text-slate-500">Manage university faculties.</p></div><a class="btn-secondary" href="<?=url('admin/academic.php')?>">Academic structure</a></div>
<?php if($error): ?><p class="bg-red-50 text-red-700 p-3 rounded-lg mb-4"><?=e($error)?></p><?php endif; ?>
<form method="post" class="card max-w-2xl mb-5 space-y-3"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="id" value="<?=(int)($editing['id']??0)?>"><div><label class="label">Faculty name</label><input class="field" name="name" value="<?=e($editing['name']??'')?>" required></div><div><label class="label">Description</label><textarea class="field" name="description"><?=e($editing['description']??'')?></textarea></div><div class="flex gap-2"><button class="btn"><?=$editing?'Update faculty':'Add faculty'?></button><?php if($editing): ?><a class="btn-secondary" href="<?=url('admin/faculties.php')?>">Cancel</a><?php endif; ?></div></form>
<div class="card overflow-x-auto"><table class="table"><thead><tr><th>Faculty</th><th>Description</th><th>Actions</th></tr></thead><tbody><?php foreach($rows as $v): ?><tr><td><?=e($v['name'])?></td><td><?=e($v['description']??'')?></td><td><a class="text-blue-700 mr-3" href="<?=url('admin/faculties.php?edit='.$v['id'])?>">Edit</a><form method="post" class="inline"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$v['id']?>"><button class="text-red-600" onclick="return confirm('Delete faculty?')">Delete</button></form></td></tr><?php endforeach; ?></tbody></table></div>
<?php require __DIR__.'/../includes/footer.php';?>
