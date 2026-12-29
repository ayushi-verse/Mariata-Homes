<?php
/** Registration step 2: who referred the client. */
require __DIR__ . '/../includes/bootstrap.php';
$user = require_role('CLIENT');
$d = $_SESSION['draft'] ?? [];
$reapply = $user['client_id'] !== null;

if (!$reapply && empty($d['fullname'])) {
    redirect('client/details.php');
}
if ($reapply) {
    $open = db()->prepare("SELECT COUNT(*) FROM APPLICATION WHERE ClientID = ? AND ApplicationStatus IN ('PENDING','UNDER_REVIEW','APPROVED')");
    $open->execute([$user['client_id']]);
    if ($open->fetchColumn() > 0) {
        flash('info', 'You already have an open application.');
        redirect('client/status.php');
    }
}

$types = lookup('type');
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $ref = [
        'type'    => (int) ($_POST['type'] ?? 0),
        'source'  => trim($_POST['source'] ?? ''),
        'address' => trim($_POST['address'] ?? ''),
    ];
    if (!in_array($ref['type'], array_map('intval', array_column($types, 'ReferralTypeID')), true)) {
        $errors['type'] = 'Please choose who referred you.';
    }
    if ($e = v_text($ref['source'], 120, 'Name of referring organisation or person', true)) $errors['source'] = $e;
    if ($e = v_text($ref['address'], 255, 'Address of referrer')) $errors['address'] = $e;

    $d['ref'] = $ref;
    $_SESSION['draft'] = $d;
    if (!$errors) {
        redirect('client/review.php');
    }
}

$r = $d['ref'] ?? ['type' => 0, 'source' => '', 'address' => ''];
$pageTitle = 'Referral';
$active = 'application';
$step = 2;
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <h1><?= $reapply ? 'New application' : 'Your details' ?></h1>
    <p class="muted">Tell us who referred you to Mariata Homes.</p>
</div>
<?php require __DIR__ . '/../includes/steps.php'; ?>
<form method="post" class="card form-card" novalidate>
    <?= csrf_field() ?>
    <fieldset class="<?= isset($errors['type']) ? 'has-error' : '' ?>">
        <legend>Who referred you? <span class="req">*</span></legend>
        <div class="choice-grid">
            <?php
            $help = ['Homeless' => 'Street outreach or self-referral', 'Police' => 'A police station',
                     'Immigration' => 'Released from immigration detention', 'Prison' => 'Released from prison',
                     'Other' => 'Any other organisation or person'];
            foreach ($types as $t): $id = (int) $t['ReferralTypeID']; ?>
                <label class="choice">
                    <input type="radio" name="type" value="<?= $id ?>" <?= $r['type'] === $id ? 'checked' : '' ?> required>
                    <span><strong><?= h($t['TypeName']) ?></strong><small><?= h($help[$t['TypeName']] ?? '') ?></small></span>
                </label>
            <?php endforeach; ?>
        </div>
        <?= field_error($errors, 'type') ?>
    </fieldset>
    <fieldset>
        <legend>Referrer details</legend>
        <div class="grid">
            <div class="field span-2 <?= isset($errors['source']) ? 'has-error' : '' ?>">
                <label for="source">Name of referring organisation or person <span class="req">*</span></label>
                <input id="source" name="source" value="<?= h($r['source']) ?>" maxlength="120" required placeholder="e.g. Bromley Police Station">
                <?= field_error($errors, 'source') ?>
            </div>
            <div class="field span-2 <?= isset($errors['address']) ? 'has-error' : '' ?>">
                <label for="address">Address of referrer <span class="opt">optional</span></label>
                <textarea id="address" name="address" rows="2" maxlength="255"><?= h($r['address']) ?></textarea>
                <p class="hint">Optional if you were referred by street outreach and no address is available.</p>
                <?= field_error($errors, 'address') ?>
            </div>
        </div>
    </fieldset>
    <div class="form-actions">
        <a class="btn btn-secondary" href="<?= h(url($reapply ? 'client/status.php' : 'client/details.php')) ?>">← Back</a>
        <button class="btn btn-primary" type="submit">Continue to review →</button>
    </div>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
