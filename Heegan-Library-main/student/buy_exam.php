<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_role(['Student']);

$id = (int)($_GET['id'] ?? 0);
$s = db()->prepare("SELECT * FROM exams WHERE id=? AND status='published'");
$s->execute([$id]);
$exam = $s->fetch();
if (!$exam) exit('Exam not found');

$settings = [];
foreach (db()->query('SELECT setting_key,setting_value FROM system_settings') as $r) {
    $settings[$r['setting_key']] = $r['setting_value'];
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ref = trim((string)($_POST['reference'] ?? ''));

    if ($ref === '') {
        $error = 'Enter your transaction reference.';
    } else {
        $owned = db()->prepare('SELECT id FROM exam_purchases WHERE student_id=? AND exam_id=? LIMIT 1');
        $owned->execute([$_SESSION['user_id'], $id]);

        $pending = db()->prepare("SELECT id FROM payments WHERE student_id=? AND exam_id=? AND status='PENDING_REVIEW' LIMIT 1");
        $pending->execute([$_SESSION['user_id'], $id]);

        if ($owned->fetch()) {
            $error = 'You already have approved access to this examination.';
        } elseif ($pending->fetch()) {
            $error = 'A payment for this examination is already awaiting review.';
        } else {
            try {
                $p = db()->prepare("INSERT INTO payments
                    (student_id,exam_id,amount,currency,payment_provider,transaction_reference,status)
                    VALUES(?,?,?,?,?,?,'PENDING_REVIEW')");
                $p->execute([
                    $_SESSION['user_id'],
                    $id,
                    $exam['price'],
                    $settings['currency'] ?? 'USD',
                    $settings['payment_provider'] ?? 'Mobile Money',
                    $ref
                ]);

                // The payment is saved first. Notification errors are logged, not shown as payment errors.
                try {
                    notify((int)$_SESSION['user_id'], 'Payment submitted',
                        'Your payment for '.$exam['title'].' is awaiting review.');
                    notify_roles(['Admin','Staff'], 'New payment awaiting review',
                        'A student has submitted a payment for the examination: '.$exam['title'].'. Please review it in Payments.');
                } catch (Throwable $notificationError) {
                    error_log('Payment notification error: '.$notificationError->getMessage());
                }

                flash('Payment submitted for review.');
                redirect('student/purchases.php');

            } catch (PDOException $e) {
                error_log('Payment submission SQL error: '.$e->getMessage());
                // SQLSTATE 23000 is an integrity constraint violation; only then report duplicate reference.
                if ($e->getCode() === '23000') {
                    $check = db()->prepare('SELECT id FROM payments WHERE transaction_reference=? LIMIT 1');
                    $check->execute([$ref]);
                    if ($check->fetch()) {
                        $error = 'This transaction reference has already been submitted. Please check the reference or contact the administrator.';
                    } else {
                        $error = 'The payment could not be saved because of a database constraint. Please contact the administrator.';
                    }
                } else {
                    $error = 'The payment could not be submitted because of a database error. Please contact the administrator.';
                }
            } catch (Throwable $e) {
                error_log('Unexpected payment submission error: '.$e->getMessage());
                $error = 'An unexpected error occurred while submitting the payment. Please contact the administrator.';
            }
        }
    }
}

$pageTitle = 'Purchase Examination';
require __DIR__.'/../includes/header.php';
?>
<div class="card max-w-xl">
    <h1 class="text-xl font-bold"><?=e($exam['title'])?></h1>
    <p class="text-2xl font-bold text-brand my-3"><?=e($settings['currency'] ?? 'USD')?> <?=number_format((float)$exam['price'], 2)?></p>
    <div class="bg-blue-50 p-4 rounded-lg text-sm mb-4">
        <p><b>Provider:</b> <?=e($settings['payment_provider'] ?? 'Not configured')?></p>
        <p><b>Send to:</b> <?=e($settings['receiver_phone'] ?? 'Ask administration')?></p>
        <p><b>Account name:</b> <?=e($settings['account_holder'] ?? '')?></p>
        <p class="mt-2"><?=nl2br(e($settings['payment_instructions'] ?? 'Contact the library office for payment instructions.'))?></p>
    </div>
    <?php if ($error !== ''): ?><p class="text-red-600"><?=e($error)?></p><?php endif; ?>
    <form method="post">
        <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
        <label class="label">Mobile-money transaction reference</label>
        <input class="field mb-3" name="reference" required>
        <button class="btn">Submit payment reference</button>
    </form>
</div>
<?php require __DIR__.'/../includes/footer.php'; ?>
