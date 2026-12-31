<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role(['Student']);

$id = (int)($_GET['id'] ?? $_POST['exam_id'] ?? 0);
$stmt = db()->prepare("SELECT * FROM exams WHERE id=? AND status='published' AND exam_mode='interactive'");
$stmt->execute([$id]);
$exam = $stmt->fetch();
if (!$exam) { http_response_code(404); exit('Interactive examination unavailable.'); }

if ((float)$exam['price'] > 0) {
    $purchase = db()->prepare('SELECT id FROM exam_purchases WHERE student_id=? AND exam_id=?');
    $purchase->execute([$_SESSION['user_id'], $id]);
    if (!$purchase->fetch()) { http_response_code(403); exit('Payment approval required.'); }
}

$countAttempts = db()->prepare('SELECT COUNT(*) FROM exam_attempts WHERE student_id=? AND exam_id=?');
$countAttempts->execute([$_SESSION['user_id'], $id]);
$attemptCount = (int)$countAttempts->fetchColumn();

// Starting an attempt is a CSRF-protected POST, not a link that can create attempts by refresh.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['start_attempt'])) {
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $lock = $pdo->prepare("SELECT id,max_attempts FROM exams WHERE id=? AND status='published' AND exam_mode='interactive' FOR UPDATE");
        $lock->execute([$id]);
        $lockedExam = $lock->fetch();
        $cnt = $pdo->prepare('SELECT COUNT(*) FROM exam_attempts WHERE student_id=? AND exam_id=?');
        $cnt->execute([$_SESSION['user_id'], $id]);
        $number = (int)$cnt->fetchColumn();
        if (!$lockedExam || $number >= (int)$lockedExam['max_attempts']) {
            $pdo->rollBack();
            http_response_code(403);
            exit('Maximum attempts reached.');
        }
        $ins = $pdo->prepare("INSERT INTO exam_attempts(student_id,exam_id,attempt_number,started_at,status) VALUES(?,?,?,NOW(),'in_progress')");
        $ins->execute([$_SESSION['user_id'], $id, $number + 1]);
        $attemptId = (int)$pdo->lastInsertId();
        $pdo->commit();
        redirect('student/take_exam.php?id=' . $id . '&attempt=' . $attemptId);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

$attemptId = (int)($_GET['attempt'] ?? $_POST['attempt_id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_attempt'])) {
    $check = db()->prepare("SELECT * FROM exam_attempts WHERE id=? AND student_id=? AND exam_id=? AND status='in_progress'");
    $check->execute([$attemptId, $_SESSION['user_id'], $id]);
    $attempt = $check->fetch();
    if (!$attempt) { http_response_code(403); exit('Attempt is invalid or already submitted.'); }
    $deadline = strtotime($attempt['started_at']) + (int)$exam['duration_minutes'] * 60;
    if (time() > $deadline) {
        db()->prepare("UPDATE exam_attempts SET status='submitted',submitted_at=NOW() WHERE id=?")->execute([$attemptId]);
        flash('Time expired. Your examination was submitted.');
        redirect('student/results.php');
    }

    $allowed = db()->prepare('SELECT id,correct_answer,marks FROM exam_questions WHERE exam_id=?');
    $allowed->execute([$id]);
    $score = 0.0; $total = 0.0;
    $save = db()->prepare('INSERT INTO exam_answers(attempt_id,question_id,answer_text) VALUES(?,?,?) ON DUPLICATE KEY UPDATE answer_text=VALUES(answer_text)');
    foreach ($allowed as $question) {
        $qid = (int)$question['id'];
        $answer = $_POST['answer'][$qid] ?? '';
        if (is_array($answer)) $answer = '';
        $answer = trim((string)$answer);
        if ($answer !== '') $save->execute([$attemptId, $qid, $answer]);
        $total += (float)$question['marks'];
        if ($answer !== '' && strtoupper($answer) === strtoupper(trim((string)$question['correct_answer']))) {
            $score += (float)$question['marks'];
        }
    }
    $percentage = $total > 0 ? (100 * $score / $total) : 0;
    db()->prepare("UPDATE exam_attempts SET status='submitted',submitted_at=NOW(),score=?,total_marks=?,percentage=? WHERE id=?")
        ->execute([$score, $total, $percentage, $attemptId]);
    flash('Examination submitted. Your result will appear when released.');
    redirect('student/results.php');
}

if (!$attemptId) {
    $pageTitle = 'Start Exam';
    require __DIR__ . '/../includes/header.php';
    ?>
    <div class="card max-w-2xl">
      <h1 class="text-xl font-bold"><?=e($exam['title'])?></h1>
      <p class="my-3">Duration: <?= (int)$exam['duration_minutes']?> minutes. Maximum attempts: <?= (int)$exam['max_attempts']?>.</p>
      <p class="text-sm text-slate-500 mb-4">Attempts used: <?=$attemptCount?> / <?= (int)$exam['max_attempts']?>. The timer is enforced by the server.</p>
      <?php if ($attemptCount < (int)$exam['max_attempts']): ?>
      <form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="exam_id" value="<?=$id?>"><button class="btn" name="start_attempt" value="1">Begin examination</button></form>
      <?php else: ?><p class="text-red-600">Maximum attempts reached.</p><?php endif; ?>
    </div>
    <?php require __DIR__ . '/../includes/footer.php'; exit;
}

$attemptQuery = db()->prepare("SELECT * FROM exam_attempts WHERE id=? AND student_id=? AND exam_id=? AND status='in_progress'");
$attemptQuery->execute([$attemptId, $_SESSION['user_id'], $id]);
$attempt = $attemptQuery->fetch();
if (!$attempt) { http_response_code(403); exit('Attempt not found or already submitted.'); }
$deadline = strtotime($attempt['started_at']) + (int)$exam['duration_minutes'] * 60;
$remaining = max(0, $deadline - time());
if ($remaining <= 0) {
    db()->prepare("UPDATE exam_attempts SET status='submitted',submitted_at=NOW() WHERE id=?")->execute([$attemptId]);
    flash('Time expired. Your examination was submitted.');
    redirect('student/results.php');
}
$qs = db()->prepare('SELECT id,question_text,question_type,marks FROM exam_questions WHERE exam_id=? ORDER BY sort_order,id');
$qs->execute([$id]);
$questions = $qs->fetchAll();
$saved = db()->prepare('SELECT question_id,answer_text FROM exam_answers WHERE attempt_id=?');
$saved->execute([$attemptId]);
$savedAnswers = [];
foreach ($saved as $row) $savedAnswers[(int)$row['question_id']] = $row['answer_text'];
$pageTitle = 'Take Examination';
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
  <div class="flex flex-wrap justify-between items-center gap-3 mb-4">
    <h1 class="text-xl font-bold"><?=e($exam['title'])?></h1>
    <div class="rounded-lg bg-red-50 text-red-700 px-4 py-2 font-bold" aria-live="polite">Time left: <span id="exam-timer">--:--</span></div>
  </div>
  <?php if (!$questions): ?><p class="text-red-600">This interactive examination has no valid questions. Contact the administrator.</p><?php else: ?>
  <form method="post" id="exam-form">
    <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
    <input type="hidden" name="exam_id" value="<?=$id?>">
    <input type="hidden" name="attempt_id" value="<?=$attemptId?>">
    <?php foreach ($questions as $i => $q): $current = $savedAnswers[(int)$q['id']] ?? ''; ?>
      <section class="exam-question border-b py-5" data-index="<?=$i?>" <?= $i===0?'':'hidden' ?>>
        <p class="font-semibold"><?=($i+1)?>. <?=e($q['question_text'])?> <small class="text-slate-500">(<?=e((string)$q['marks'])?> marks)</small></p>
        <?php if ($q['question_type'] === 'MCQ'):
          $opts = db()->prepare('SELECT option_key,option_text FROM exam_options WHERE question_id=? ORDER BY option_key');
          $opts->execute([$q['id']]);
          foreach ($opts as $o): ?>
            <label class="block mt-2"><input type="radio" name="answer[<?=$q['id']?>]" value="<?=e($o['option_key'])?>" <?=$current === $o['option_key'] ? 'checked' : ''?>> <?=e($o['option_key'].'. '.$o['option_text'])?></label>
          <?php endforeach; else: ?>
            <div class="mt-2 flex gap-4">
              <label><input type="radio" name="answer[<?=$q['id']?>]" value="TRUE" <?=$current === 'TRUE' ? 'checked' : ''?>> True</label>
              <label><input type="radio" name="answer[<?=$q['id']?>]" value="FALSE" <?=$current === 'FALSE' ? 'checked' : ''?>> False</label>
            </div>
        <?php endif; ?>
      </section>
    <?php endforeach; ?>
    <div class="flex flex-wrap items-center justify-between gap-3 mt-5"><div class="flex gap-2"><button type="button" class="btn-secondary" id="prev-question">Previous</button><button type="button" class="btn" id="next-question">Next</button></div><span class="text-sm text-slate-500" id="question-progress"></span></div>
    <p id="save-status" class="text-xs text-slate-500 mt-2" aria-live="polite">Answers save automatically.</p>
    <button class="btn mt-5" name="submit_attempt" value="1" onclick="return confirm('Submit your examination?')">Submit examination</button>
  </form>
  <?php endif; ?>
</div>
<script>
(() => {
 let remaining = <?= (int)$remaining ?>;
 const display=document.getElementById('exam-timer'),form=document.getElementById('exam-form');
 const questions=[...document.querySelectorAll('.exam-question')];let current=0;
 const prev=document.getElementById('prev-question'),next=document.getElementById('next-question'),progress=document.getElementById('question-progress'),status=document.getElementById('save-status');
 function show(i){current=Math.max(0,Math.min(i,questions.length-1));questions.forEach((q,n)=>q.hidden=n!==current);prev.disabled=current===0;next.disabled=current===questions.length-1;progress.textContent=`Question ${current+1} of ${questions.length}`;}
 prev?.addEventListener('click',()=>show(current-1));next?.addEventListener('click',()=>show(current+1));show(0);
 let saveTimer=null;
 async function saveInput(input){
  const m=input.name.match(/^answer\[(\d+)\]$/);if(!m)return;
  const data=new URLSearchParams({csrf:form.querySelector('[name=csrf]').value,exam_id:form.querySelector('[name=exam_id]').value,attempt_id:form.querySelector('[name=attempt_id]').value,question_id:m[1],answer:input.value});
  try{const r=await fetch('<?=e(url('student/save_answer.php'))?>',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:data.toString(),credentials:'same-origin'});if(!r.ok)throw new Error('save');status.textContent='All changed answers saved.';}catch(e){status.textContent='Could not save an answer. Keep this page open and try again.';}
 }
 form?.addEventListener('change',e=>{if(e.target.matches('input[name^="answer["]')){status.textContent='Saving…';clearTimeout(saveTimer);saveTimer=setTimeout(()=>saveInput(e.target),250);}});
 const tick=()=>{const m=Math.floor(remaining/60),s=remaining%60;display.textContent=String(m).padStart(2,'0')+':'+String(s).padStart(2,'0');if(remaining<=1&&form){const b=document.createElement('input');b.type='hidden';b.name='submit_attempt';b.value='1';form.appendChild(b);form.submit();return;}remaining--;window.setTimeout(tick,1000);};tick();
})();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
