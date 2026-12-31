<?php
require_once __DIR__.'/includes/bootstrap.php';
require_role(['Admin','Staff']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');

$id = (int)($_POST['payment_id'] ?? 0);
$decision = $_POST['decision'] ?? '';
if (!in_array($decision, ['APPROVED', 'REJECTED'], true)) exit('Invalid decision');

$pdo = db();
try {
    $pdo->beginTransaction();

    $s = $pdo->prepare("SELECT * FROM payments WHERE id=? AND status='PENDING_REVIEW' FOR UPDATE");
    $s->execute([$id]);
    $payment = $s->fetch();

    if (!$payment) {
        $pdo->rollBack();
        flash('Payment is no longer pending. It may already have been reviewed.');
        redirect(strtolower(current_user()['role']).'/payments.php');
    }

    $reason = $decision === 'REJECTED'
        ? trim((string)($_POST['reason'] ?? 'Rejected by reviewer'))
        : null;

    $u = $pdo->prepare('UPDATE payments SET status=?,reviewed_by=?,reviewed_at=NOW(),rejection_reason=? WHERE id=?');
    $u->execute([$decision, $_SESSION['user_id'], $reason, $id]);

    if ($decision === 'APPROVED') {
        $i = $pdo->prepare('INSERT IGNORE INTO exam_purchases(student_id,exam_id,payment_id,amount,currency) VALUES(?,?,?,?,?)');
        $i->execute([$payment['student_id'], $payment['exam_id'], $id, $payment['amount'], $payment['currency']]);
    }

    $pdo->commit();

} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Payment review database error: '.$e->getMessage());
    flash('Payment review could not be saved. Check the database error log.');
    redirect(strtolower(current_user()['role']).'/payments.php');
}

// Notifications and activity logging happen after the transaction and cannot undo the review.
try {
    notify((int)$payment['student_id'], 'Payment '.$decision,
        'Your examination payment was '.$decision.'.'.($decision === 'REJECTED' && $reason ? ' Reason: '.$reason : ''));
    notify_roles(['Admin','Staff'], 'Payment '.$decision,
        'Payment #'.$id.' was '.$decision.' by '.(current_user()['full_name'] ?? 'a reviewer').'.',
        (int)$_SESSION['user_id']);
} catch (Throwable $notificationError) {
    error_log('Payment review notification error: '.$notificationError->getMessage());
}

log_activity('PAYMENT_'.$decision, 'Payment #'.$id);
flash('Payment review saved.');
redirect(strtolower(current_user()['role']).'/payments.php');
