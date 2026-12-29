<?php
/** Registration step 3: review, declaration and one atomic submission. */
require __DIR__ . '/../includes/bootstrap.php';
$user = require_role('CLIENT');
$d = $_SESSION['draft'] ?? [];
$reapply = $user['client_id'] !== null;

if (empty($d['ref']) || (!$reapply && empty($d['fullname']))) {
    redirect($reapply ? 'client/status.php' : 'client/details.php');
}

$types = array_column(lookup('type'), 'TypeName', 'ReferralTypeID');
$illNames = array_column(lookup('illness'), 'IllnessName', 'IllnessID');
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (empty($_POST['declaration'])) {
        $error = 'Please tick the declaration to submit your application.';
    } else {
        $pdo = db();
        $movedPhoto = null;
        try {
            $pdo->beginTransaction();
            $clientId = $user['client_id'];

            if (!$reapply) {
                // 1. Move the photo from temporary storage to the protected photo folder.
                $movedPhoto = $d['photo_tmp'];
                if (!rename($CONFIG['tmp_dir'] . '/' . $movedPhoto, $CONFIG['photo_dir'] . '/' . $movedPhoto)) {
                    throw new RuntimeException('Photo could not be stored.');
                }
                // 2. CLIENT row (Age is not stored – it is derived from DOB).
                $pdo->prepare('INSERT INTO CLIENT (FullName, DOB, Email, Phone, LastResidenceAddress,
                               NextOfKinName, NextOfKinPhone, PhotoPath) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$d['fullname'], $d['dob'], $d['email'] ?: null, $d['phone'] ?: null, $d['last'] ?: null,
                               $d['nok_name'] ?: null, $d['nok_phone'] ?: null, $movedPhoto]);
                $clientId = (int) $pdo->lastInsertId();

                // 3. One CLIENT_ILLNESS row per illness (no repeating groups).
                $ins = $pdo->prepare('INSERT INTO CLIENT_ILLNESS (ClientID, IllnessID, Notes) VALUES (?, ?, ?)');
                foreach ($d['illnesses'] ?? [] as $illnessId => $note) {
                    $ins->execute([$clientId, $illnessId, $note !== '' ? $note : null]);
                }

                // 4. Link the login account to the new client record.
                $pdo->prepare('UPDATE USER_ACCOUNT SET ClientID = ? WHERE AccountID = ? AND ClientID IS NULL')
                    ->execute([$clientId, $user['id']]);
            }

            // 5. Referral source (reused if it already exists) and the APPLICATION row.
            $sourceId = find_or_create_source($pdo, $d['ref']['type'], $d['ref']['source'], $d['ref']['address'] ?: null);
            $pdo->prepare('INSERT INTO APPLICATION (ClientID, ReferralSourceID, ApplicationDate) VALUES (?, ?, CURDATE())')
                ->execute([$clientId, $sourceId]);

            $pdo->commit();
            $_SESSION['user']['client_id'] = $clientId;
            unset($_SESSION['draft']);
            flash('success', 'Thank you. Your application has been submitted.');
            redirect('client/status.php');
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($movedPhoto && is_file($CONFIG['photo_dir'] . '/' . $movedPhoto)) {
                rename($CONFIG['photo_dir'] . '/' . $movedPhoto, $CONFIG['tmp_dir'] . '/' . $movedPhoto);
            }
            $error = ($ex instanceof PDOException && $ex->getCode() === '23000')
                ? 'You have already submitted an application today.'
                : 'Sorry, your application could not be saved. Nothing has been stored; please try again.';
        }
    }
}

$pageTitle = 'Review and submit';
$active = 'application';
$step = 3;
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <h1>Review and submit</h1>
    <p class="muted">Please check everything carefully. You can go back and change anything before you submit.</p>
</div>
<?php require __DIR__ . '/../includes/steps.php'; ?>
<?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>
<section class="card form-card">
    <?php if (!$reapply): ?>
    <div class="review-head">
        <img class="review-photo" src="<?= h(url('photo.php?draft=1')) ?>" alt="Your photograph">
        <div>
            <h2><?= h($d['fullname']) ?></h2>
            <p class="muted">Born <?= h(uk_date($d['dob'])) ?> · Age <?= h((string) age_from_dob($d['dob'])) ?></p>
        </div>
        <a class="edit-link" href="<?= h(url('client/details.php')) ?>">Edit</a>
    </div>
    <dl class="summary">
        <dt>E-mail</dt><dd><?= h($d['email'] ?: '–') ?></dd>
        <dt>Telephone</dt><dd><?= h($d['phone'] ?: '–') ?></dd>
        <dt>Last residence</dt><dd><?= h($d['last'] ?: '–') ?></dd>
        <dt>Next of kin</dt><dd><?= h(trim(($d['nok_name'] ?? '') . ' ' . ($d['nok_phone'] ?? '')) ?: '–') ?></dd>
        <dt>Health</dt><dd><?php
            $list = [];
            foreach ($d['illnesses'] ?? [] as $id => $note) $list[] = $illNames[$id] . ($note ? " ($note)" : '');
            echo h($list ? implode(', ', $list) : 'None declared'); ?></dd>
    </dl>
    <?php endif; ?>
    <div class="review-head sub">
        <h3>Referral</h3>
        <a class="edit-link" href="<?= h(url('client/referral.php')) ?>">Edit</a>
    </div>
    <dl class="summary">
        <dt>Referred by</dt><dd><?= h($types[$d['ref']['type']] ?? '') ?> – <?= h($d['ref']['source']) ?></dd>
        <dt>Referrer address</dt><dd><?= h($d['ref']['address'] ?: '–') ?></dd>
        <dt>Application date</dt><dd><?= date('d/m/Y') ?> (set automatically)</dd>
    </dl>
    <form method="post" novalidate>
        <?= csrf_field() ?>
        <div class="declaration">
            <label><input type="checkbox" name="declaration" value="1" required>
                <span>I confirm the information is correct. I understand that after submitting I cannot change it myself
                and must contact Mariata Homes staff to correct it. <span class="req">*</span></span></label>
        </div>
        <div class="form-actions">
            <a class="btn btn-secondary" href="<?= h(url('client/referral.php')) ?>">← Back</a>
            <button class="btn btn-accent" type="submit">Submit application</button>
        </div>
    </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
