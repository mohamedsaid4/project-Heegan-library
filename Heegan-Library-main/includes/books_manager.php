<?php
require_once __DIR__.'/bootstrap.php';
require_role(['Admin','Staff']);
$role=strtolower(current_user()['role']); $base=$role.'/books.php';
$error=''; $editId=(int)($_GET['edit']??0); $editing=null; $oldStored=null;
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  $pdo=db(); $action=$_POST['action']??'create'; $id=(int)($_POST['id']??0);
  if(!in_array($action,['create','update','delete'],true)) throw new RuntimeException('Invalid action.');
  if($action==='delete'){
   $s=$pdo->prepare('SELECT stored_name FROM book_files WHERE book_id=?');$s->execute([$id]);$files=$s->fetchAll();
   $pdo->beginTransaction();$pdo->prepare('DELETE FROM books WHERE id=?')->execute([$id]);$pdo->commit();
   foreach($files as $f){$path=__DIR__.'/../storage/books/'.$f['stored_name'];if(is_file($path))@unlink($path);}
   log_activity('DELETE_BOOK','Book #'.$id);flash('Book deleted.');redirect($base);
  }
  $title=trim($_POST['title']??'');$author=trim($_POST['author']??'');$desc=trim($_POST['description']??'');
  if($title===''||$author==='') throw new RuntimeException('Book title and author are required.');
  $file=$_FILES['pdf']??['error'=>UPLOAD_ERR_NO_FILE];$newStored=null;$oldStored=null;
  if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){
   if($file['error']!==UPLOAD_ERR_OK||$file['size']>MAX_UPLOAD_BYTES) throw new RuntimeException('Choose a PDF smaller than 10 MB.');
   if(strtolower(pathinfo($file['name'],PATHINFO_EXTENSION))!=='pdf'||(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name'])!=='application/pdf') throw new RuntimeException('Only valid PDF files are accepted.');
   $newStored=bin2hex(random_bytes(20)).'.pdf';
   if(!move_uploaded_file($file['tmp_name'],__DIR__.'/../storage/books/'.$newStored)) throw new RuntimeException('Could not save PDF.');
  } elseif($action==='create') throw new RuntimeException('Please select a PDF file for the new book.');
  $download=isset($_POST['allow_download'])?1:0;
  try{
   $pdo->beginTransaction();
   $fields=[$title,$author,$desc,($_POST['category_id']??'')?:null,($_POST['faculty_id']??'')?:null,($_POST['department_id']??'')?:null,($_POST['academic_year_id']??'')?:null,($_POST['semester_id']??'')?:null,$download,$_SESSION['user_id']];
   if($action==='create'){
    $q=$pdo->prepare("INSERT INTO books(title,author,description,category_id,faculty_id,department_id,academic_year_id,semester_id,status,allow_download,created_by) VALUES(?,?,?,?,?,?,?,?, 'published',?,?)");$q->execute($fields);$id=(int)$pdo->lastInsertId();
   }else{
    $q=$pdo->prepare("UPDATE books SET title=?,author=?,description=?,category_id=?,faculty_id=?,department_id=?,academic_year_id=?,semester_id=?,allow_download=? WHERE id=?");$q->execute(array_merge(array_slice($fields,0,9),[$id]));
   }
   if($action==='update'){
    // Preserve existing file unless a replacement was explicitly selected.
    if($newStored){
     $q=$pdo->prepare('SELECT stored_name FROM book_files WHERE book_id=?');$q->execute([$id]);$oldRows=$q->fetchAll();
     $pdo->prepare('DELETE FROM book_files WHERE book_id=?')->execute([$id]);
     $pdo->prepare('INSERT INTO book_files(book_id,original_name,stored_name,mime_type,file_size,allow_download) VALUES(?,?,?,?,?,?)')->execute([$id,basename($file['name']),$newStored,'application/pdf',$file['size'],$download]);
     $oldStored=array_column($oldRows,'stored_name');
    }else{
     $pdo->prepare('UPDATE book_files SET allow_download=? WHERE book_id=?')->execute([$download,$id]);
    }
   } else {
    $pdo->prepare('INSERT INTO book_files(book_id,original_name,stored_name,mime_type,file_size,allow_download) VALUES(?,?,?,?,?,?)')->execute([$id,basename($file['name']),$newStored,'application/pdf',$file['size'],$download]);
   }
   $pdo->commit();
   if($oldStored)foreach($oldStored as $old){$path=__DIR__.'/../storage/books/'.$old;if(is_file($path))@unlink($path);}
   log_activity($action==='create'?'CREATE_BOOK':'UPDATE_BOOK',$title);flash($action==='create'?'Book uploaded successfully.':'Book updated. Existing PDF was preserved unless replaced.');redirect($base);
  }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();if($newStored&&is_file(__DIR__.'/../storage/books/'.$newStored))@unlink(__DIR__.'/../storage/books/'.$newStored);throw $e;}
 }catch(Throwable $e){$error=$e->getMessage();$editId=(int)($_POST['id']??0);}
}
$cats=db()->query('SELECT id,name FROM book_categories ORDER BY name')->fetchAll();
$fac=db()->query('SELECT id,name FROM faculties ORDER BY name')->fetchAll();
$deps=db()->query('SELECT id,name,faculty_id FROM departments ORDER BY name')->fetchAll();
$years=db()->query('SELECT id,name FROM academic_years ORDER BY name DESC')->fetchAll();
$sems=db()->query('SELECT s.id,s.name,y.name year_name FROM semesters s JOIN academic_years y ON y.id=s.academic_year_id ORDER BY y.name DESC,s.name')->fetchAll();
if($editId){$q=db()->prepare('SELECT * FROM books WHERE id=?');$q->execute([$editId]);$editing=$q->fetch();if(!$editing){flash('Book not found.');redirect($base);}}
$search=trim($_GET['q']??'');$sql="SELECT b.*,c.name category,f.name faculty,d.name department,y.name academic_year,s.name semester,(SELECT stored_name FROM book_files bf WHERE bf.book_id=b.id ORDER BY bf.id DESC LIMIT 1) pdf FROM books b LEFT JOIN book_categories c ON c.id=b.category_id LEFT JOIN faculties f ON f.id=b.faculty_id LEFT JOIN departments d ON d.id=b.department_id LEFT JOIN academic_years y ON y.id=b.academic_year_id LEFT JOIN semesters s ON s.id=b.semester_id WHERE 1=1";$args=[];if($search!==''){$sql.=' AND (b.title LIKE ? OR b.author LIKE ?)';$args=['%'.$search.'%','%'.$search.'%'];}$sql.=' ORDER BY b.created_at DESC';$bq=db()->prepare($sql);$bq->execute($args);$books=$bq->fetchAll();
$pageTitle='Books';require __DIR__.'/header.php';
?>
<div class="flex flex-wrap items-center justify-between gap-4 mb-6"><div><h1 class="text-2xl font-bold">Books</h1><p class="text-slate-500 text-sm">Manage the digital library catalogue.</p></div>
<?php if(!$editing): ?><a class="btn" href="#book-upload" onclick="document.getElementById('book-upload').open=true"> <i class="fa fa-plus mr-2"></i>Upload Book PDF</a><?php else: ?><a class="btn-secondary" href="<?=e(url($base))?>">Cancel editing</a><?php endif; ?></div>
<?php if($error): ?><div class="bg-red-50 text-red-700 rounded-xl p-3 mb-4"><?=e($error)?></div><?php endif; ?>
<?php if($editing || !$editing): ?>
<details id="book-upload" class="mb-6" <?=($editing||$error||isset($_GET['open']))?'open':''?>>
<summary class="hidden"></summary><?php /* Form is opened only by the Upload Book PDF button. */ ?>
<div class="card mt-4"><form method="post" enctype="multipart/form-data" class="grid md:grid-cols-2 gap-4">
<input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="<?=$editing?'update':'create'?>"><input type="hidden" name="id" value="<?=(int)($editing['id']??0)?>">
<div><label class="label">Book title</label><input class="field" name="title" required value="<?=e($editing['title']??$_POST['title']??'')?>"></div>
<div><label class="label">Author</label><input class="field" name="author" required value="<?=e($editing['author']??$_POST['author']??'')?>"></div>
<div class="md:col-span-2"><label class="label">Description</label><textarea class="field" name="description" rows="3"><?=e($editing['description']??$_POST['description']??'')?></textarea></div>
<?php foreach([['category_id','Category',$cats],['faculty_id','Faculty',$fac],['department_id','Department',$deps],['academic_year_id','Academic year',$years],['semester_id','Semester',$sems]] as [$key,$label,$opts]): ?>
<div><label class="label"><?=e($label)?></label><select class="field" name="<?=$key?>"><option value="">Not specified</option><?php foreach($opts as $op): ?><option value="<?=$op['id']?>" <?=((string)($editing[$key]??$_POST[$key]??'')===(string)$op['id'])?'selected':''?>><?=e($op['name'].(isset($op['year_name'])?' · '.$op['year_name']:''))?></option><?php endforeach; ?></select></div>
<?php endforeach; ?>
<div class="md:col-span-2"><label class="label">PDF file (max 10 MB) <?= $editing?'— leave empty to keep the current PDF':'' ?></label><input class="field" type="file" name="pdf" accept=".pdf,application/pdf" <?=$editing?'':'required'?>></div>
<label class="flex items-center gap-2"><input type="checkbox" name="allow_download" <?=!empty($editing['allow_download'])?'checked':''?>> Allow students to download</label>
<div class="md:col-span-2"><button class="btn"><?= $editing?'Save changes':'Upload book' ?></button></div>
</form></div></details>
<?php endif; ?>
<form method="get" class="flex gap-2 mb-4"><input class="field max-w-md" name="q" value="<?=e($search)?>" placeholder="Search book title or author"><button class="btn">Search</button></form><div class="card overflow-x-auto"><table class="table"><thead><tr><th>Book</th><th>Author</th><th>Academic details</th><th>Status</th><th>PDF</th><th>Actions</th></tr></thead><tbody>
<?php foreach($books as $b): ?><tr><td class="font-semibold"><?=e($b['title'])?></td><td><?=e($b['author'])?></td><td><?=e(implode(' · ',array_filter([$b['faculty'],$b['department'],$b['academic_year'],$b['semester']])))?></td><td><?=e($b['status'])?></td><td><?=$b['pdf']?'Uploaded':'Missing'?></td><td class="whitespace-nowrap"><a class="text-blue-700 font-semibold mr-3" href="<?=e(url($base.'?edit='.$b['id']))?>">Edit</a><form method="post" class="inline" onsubmit="return confirm('Delete this book and its PDF?')"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$b['id']?>"><button class="text-red-600 font-semibold">Delete</button></form></td></tr><?php endforeach; ?>
<?php if(!$books): ?><tr><td colspan="6" class="text-slate-500 py-6">No books have been uploaded yet.</td></tr><?php endif; ?></tbody></table></div>
<?php require __DIR__.'/footer.php'; ?>
