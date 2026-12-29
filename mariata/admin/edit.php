<?php
/** CRUD – Create (no id) and Update (?id=) a client record, its illnesses and latest application. */
require __DIR__ . '/../includes/bootstrap.php';
require_role('ADMIN');

$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
$isNew = $id === null;
$illnesses = lookup('illness');
$types = lookup('type');
$errors = [];

// Load existing data (Update) or blanks (Create).
$c = ['FullName' => '', 'DOB' => '', 'Email' => '', 'Phone' => '', 'LastResidenceAddress' => '',
      'NextOfKinName' => '', 'NextOfKinPhone' => '', 'PhotoPath' => null];
$chosen = [];
$app = ['ApplicationID' => null, 'ApplicationStatus' => 'PENDING', 'AdminNotes' => '', 'ReferralTypeID' => 0, 'SourceName' => '', 'SourceAddress' => ''];
if (!$isNew) {
    $s = db()->prepare('SELECT * FROM CLIENT WHERE ClientID = ?');
    $s->execute([$id]);
    $c = $s->fetch();
    if (!$c) {
        flash('error', 'Client not found.');
        redirect('admin/index.php');
    }
    $s = db()->prepare('SELECT IllnessID, Notes FROM CLIENT_ILLNESS WHERE ClientID = ?');
    $s->execute([$id]);
    foreach ($s->fetchAll() as $r) $chosen[(int) $r['IllnessID']] = (string) $r['Notes'];
    $s = db()->prepare('SELECT a.ApplicationID, a.ApplicationStatus, a.AdminNotes, rs.ReferralTypeID, rs.SourceName, rs.SourceAddress
                        FROM APPLICATION a JOIN REFERRAL_SOURCE rs ON rs.ReferralSourceID = a.ReferralSourceID
                        WHERE a.ClientID = ? ORDER BY a.ApplicationDate DESC, a.ApplicationID DESC LIMIT 1');
    $s->execute([$id]);
    $app = $s->fetch() ?: $app;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $c = array_merge($c, [
        'FullName' => trim($_POST['fullname'] ?? ''), 'DOB' => trim($_POST['dob'] ?? ''),
        'Email' => trim($_POST['email'] ?? ''), 'Phone' => trim($_POST['phone'] ?? ''),
        'LastResidenceAddress' => trim($_POST['last'] ?? ''),
        'NextOfKinName' => trim($_POST['nok_name'] ?? ''), 'NextOfKinPhone' => trim($_POST['nok_phone'] ?? ''),
    ]);
    $chosen = [];
    foreach ((array) ($_POST['illness'] ?? []) as $iid) {
        if (in_array((int) $iid, array_map('intval', array_column($illnesses, 'IllnessID')), true)) {
            $chosen[(int) $iid] = trim($_POST['illness_notes'][$iid] ?? '');
        }
    }
    $app = array_merge($app, [
        'ApplicationStatus' => $_POST['status'] ?? 'PENDING', 'AdminNotes' => trim($_POST['notes'] ?? ''),
        'ReferralTypeID' => (int) ($_POST['type'] ?? 0), 'SourceName' => trim($_POST['source'] ?? ''),
        'SourceAddress' => trim($_POST['address'] ?? ''),
    ]);

    if ($e = v_name($c['FullName'])) $errors['fullname'] = $e;
    if ($e = v_dob($c['DOB']))       $errors['dob'] = $e;
    if ($e = v_email($c['Email']))   $errors['email'] = $e;
    if ($e = v_phone($c['Phone']))   $errors['phone'] = $e;
    if ($e = v_text($c['LastResidenceAddress'], 255, 'Last residence address')) $errors['last'] = $e;
    if ($c['NextOfKinName'] !== '' && ($e = v_name($c['NextOfKinName'], 'Next of kin name'))) $errors['nok_name'] = $e;
    if ($e = v_phone($c['NextOfKinPhone'], 'Next of kin telephone')) $errors['nok_phone'] = $e;
    if (!in_array($app['ApplicationStatus'], APPLICATION_STATUSES, true)) $errors['status'] = 'Choose a valid status.';
    if (!in_array($app['ReferralTypeID'], array_map('intval', array_column($types, 'ReferralTypeID')), true)) $errors['type'] = 'Choose a referral type.';
    if ($e = v_text($app['SourceName'], 120, 'Referring organisation', true)) $errors['source'] = $e;
    if ($e = v_text($app['SourceAddress'], 255, 'Referrer address')) $errors['address'] = $e;

    [$newPhoto, $photoError] = $errors ? [null, null] : store_photo($_FILES['photo'] ?? [], $CONFIG['photo_dir']);
    if ($photoError) $errors['photo'] = $photoError;

    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $vals = [$c['FullName'], $c['DOB'], $c['Email'] ?: null, $c['Phone'] ?: null, $c['LastResidenceAddress'] ?: null,
                     $c['NextOfKinName'] ?: null, $c['NextOfKinPhone'] ?: null, $newPhoto ?? $c['PhotoPath']];
            if ($isNew) {
                $pdo->prepare('INSERT INTO CLIENT (FullName, DOB, Email, Phone, LastResidenceAddress, NextOfKinName, NextOfKinPhone, PhotoPath)
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?)')->execute($vals);
                $id = (int) $pdo->lastInsertId();
            } else {
                $pdo->prepare('UPDATE CLIENT SET FullName = ?, DOB = ?, Email = ?, Phone = ?, LastResidenceAddress = ?,
                               NextOfKinName = ?, NextOfKinPhone = ?, PhotoPath = ? WHERE ClientID = ?')
                    ->execute([...$vals, $id]);
            }
            // Replace the illness links with the ticked set.
            $pdo->prepare('DELETE FROM CLIENT_ILLNESS WHERE ClientID = ?')->execute([$id]);
            $ins = $pdo->prepare('INSERT INTO CLIENT_ILLNESS (ClientID, IllnessID, Notes) VALUES (?, ?, ?)');
            foreach ($chosen as $iid => $note) $ins->execute([$id, $iid, $note !== '' ? $note : null]);

            $sourceId = find_or_create_source($pdo, $app['ReferralTypeID'], $app['SourceName'], $app['SourceAddress'] ?: null);
            if ($app['ApplicationID']) {
                $pdo->prepare('UPDATE APPLICATION SET ReferralSourceID = ?, ApplicationStatus = ?, AdminNotes = ? WHERE ApplicationID = ?')
                    ->execute([$sourceId, $app['ApplicationStatus'], $app['AdminNotes'] ?: null, $app['ApplicationID']]);
            } else {
                $pdo->prepare('INSERT INTO APPLICATION (ClientID, ReferralSourceID, ApplicationDate, ApplicationStatus, AdminNotes)
                               VALUES (?, ?, CURDATE(), ?, ?)')
                    ->execute([$id, $sourceId, $app['ApplicationStatus'], $app['AdminNotes'] ?: null]);
            }
            $pdo->commit();
            if ($newPhoto && !empty($c['PhotoPath'])) @unlink($CONFIG['photo_dir'] . '/' . basename($c['PhotoPath']));
            flash('success', $isNew ? "Client #$id has been created." : "Client #$id has been updated.");
            redirect('admin/view.php?id=' . $id);
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($newPhoto) @unlink($CONFIG['photo_dir'] . '/' . $newPhoto);
            $errors['form'] = 'The record could not be saved. No changes were made.';
        }
    }
}

$pageTitle = $isNew ? 'New client' : 'Edit client';
$active = $isNew ? 'new' : 'clients';
require __DIR__ . '/../includes/header.php';
$v = fn($k) => h((string) ($c[$k] ?? ''));
?>
<p class="crumbs"><a href="<?= h(url('admin/index.php')) ?>">Clients</a> / <?= $isNew ? 'New client' : '#' . $id . ' / Edit' ?></p>
<div class="page-head">
    <h1><?= $isNew ? 'Create client record' : 'Edit client record – ' . h($c['FullName']) ?></h1>
    <p class="muted">Changes are saved to CLIENT, CLIENT_ILLNESS and APPLICATION in one transaction.</p>
</div>
<?php if ($errors): ?><div class="alert alert-error"><?= h($errors['form'] ?? 'Please correct the highlighted fields.') ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="card form-card" novalidate>
    <?= csrf_field() ?>
    <fieldset>
        <legend>Personal details</legend>
        <div class="grid grid-3">
            <div class="field span-2 <?= isset($errors['fullname']) ? 'has-error' : '' ?>"><label for="fullname">Full name(s) <span class="req">*</span></label>
                <input id="fullname" name="fullname" value="<?= $v('FullName') ?>" required maxlength="100"><?= field_error($errors, 'fullname') ?></div>
            <div class="field <?= isset($errors['dob']) ? 'has-error' : '' ?>"><label for="dob">Date of birth <span class="req">*</span></label>
                <input id="dob" name="dob" type="date" value="<?= $v('DOB') ?>" required max="<?= date('Y-m-d') ?>" data-age-target="age"><?= field_error($errors, 'dob') ?></div>
            <div class="field <?= isset($errors['email']) ? 'has-error' : '' ?>"><label for="email">E-mail <span class="opt">optional</span></label>
                <input id="email" name="email" type="email" value="<?= $v('Email') ?>"><?= field_error($errors, 'email') ?></div>
            <div class="field <?= isset($errors['phone']) ? 'has-error' : '' ?>"><label for="phone">Telephone <span class="opt">optional</span></label>
                <input id="phone" name="phone" value="<?= $v('Phone') ?>"><?= field_error($errors, 'phone') ?></div>
            <div class="field"><label for="age">Age</label><input id="age" class="readonly" readonly tabindex="-1" value="<?= h((string) age_from_dob($c['DOB'] ?: null)) ?>"></div>
            <div class="field span-3 <?= isset($errors['last']) ? 'has-error' : '' ?>"><label for="last">Last residence address <span class="opt">optional</span></label>
                <input id="last" name="last" value="<?= $v('LastResidenceAddress') ?>" maxlength="255"><?= field_error($errors, 'last') ?></div>
            <div class="field <?= isset($errors['nok_name']) ? 'has-error' : '' ?>"><label for="nok_name">Next of kin name <span class="opt">optional</span></label>
                <input id="nok_name" name="nok_name" value="<?= $v('NextOfKinName') ?>"><?= field_error($errors, 'nok_name') ?></div>
            <div class="field <?= isset($errors['nok_phone']) ? 'has-error' : '' ?>"><label for="nok_phone">Next of kin telephone <span class="opt">optional</span></label>
                <input id="nok_phone" name="nok_phone" value="<?= $v('NextOfKinPhone') ?>"><?= field_error($errors, 'nok_phone') ?></div>
        </div>
    </fieldset>
    <fieldset>
        <legend>Photograph and health</legend>
        <div class="photo-row <?= isset($errors['photo']) ? 'has-error' : '' ?>">
            <div class="photo-preview" id="photoPreview">
                <?php if (!$isNew && $c['PhotoPath']): ?><img src="<?= h(url('photo.php?client=' . $id)) ?>" alt=""><?php else: ?><span>No photo</span><?php endif; ?>
            </div>
            <div>
                <label class="btn btn-secondary file-btn"><?= $isNew ? 'Upload photo…' : 'Replace photo…' ?>
                    <input type="file" name="photo" accept="image/jpeg,image/png" data-preview="photoPreview"></label>
                <p class="hint">JPG or PNG, up to 2 MB.</p><?= field_error($errors, 'photo') ?>
            </div>
        </div>
        <div class="illness-grid">
            <?php foreach ($illnesses as $ill): $iid = (int) $ill['IllnessID']; $on = isset($chosen[$iid]); ?>
                <div class="illness <?= $on ? 'is-on' : '' ?>">
                    <label><input type="checkbox" name="illness[]" value="<?= $iid ?>" <?= $on ? 'checked' : '' ?>> <?= h($ill['IllnessName']) ?></label>
                    <input class="illness-note" name="illness_notes[<?= $iid ?>]" placeholder="Notes (optional)" maxlength="255" value="<?= h($chosen[$iid] ?? '') ?>">
                </div>
            <?php endforeach; ?>
        </div>
    </fieldset>
    <fieldset>
        <legend><?= $app['ApplicationID'] ? 'Application A-' . str_pad((string) $app['ApplicationID'], 4, '0', STR_PAD_LEFT) : 'Application' ?></legend>
        <div class="grid grid-3">
            <div class="field <?= isset($errors['type']) ? 'has-error' : '' ?>"><label for="type">Referral type <span class="req">*</span></label>
                <select id="type" name="type"><option value="">Choose…</option>
                    <?php foreach ($types as $t): ?><option value="<?= (int) $t['ReferralTypeID'] ?>" <?= (int) $app['ReferralTypeID'] === (int) $t['ReferralTypeID'] ? 'selected' : '' ?>><?= h($t['TypeName']) ?></option><?php endforeach; ?>
                </select><?= field_error($errors, 'type') ?></div>
            <div class="field span-2 <?= isset($errors['source']) ? 'has-error' : '' ?>"><label for="source">Referring organisation <span class="req">*</span></label>
                <input id="source" name="source" value="<?= h($app['SourceName']) ?>" maxlength="120"><?= field_error($errors, 'source') ?></div>
            <div class="field span-2 <?= isset($errors['address']) ? 'has-error' : '' ?>"><label for="address">Referrer address <span class="opt">optional</span></label>
                <input id="address" name="address" value="<?= h((string) $app['SourceAddress']) ?>" maxlength="255"><?= field_error($errors, 'address') ?></div>
            <div class="field <?= isset($errors['status']) ? 'has-error' : '' ?>"><label for="status">Status <span class="req">*</span></label>
                <select id="status" name="status">
                    <?php foreach (APPLICATION_STATUSES as $s): ?><option value="<?= $s ?>" <?= $app['ApplicationStatus'] === $s ? 'selected' : '' ?>><?= ucwords(strtolower(str_replace('_', ' ', $s))) ?></option><?php endforeach; ?>
                </select><?= field_error($errors, 'status') ?></div>
            <div class="field span-3"><label for="notes">Admin notes <span class="opt">optional</span></label>
                <textarea id="notes" name="notes" rows="3"><?= h((string) $app['AdminNotes']) ?></textarea></div>
        </div>
    </fieldset>
    <div class="form-actions">
        <div class="btn-row">
            <button class="btn btn-primary" type="submit"><?= $isNew ? 'Create client' : 'Save changes' ?></button>
            <a class="btn btn-secondary" href="<?= h(url($isNew ? 'admin/index.php' : 'admin/view.php?id=' . $id)) ?>">Cancel</a>
        </div>
        <?php if (!$isNew): ?><button class="btn btn-danger-ghost" type="button" data-delete data-id="<?= $id ?>" data-kind="client" data-name="<?= h($c['FullName']) ?>">Delete client</button><?php endif; ?>
    </div>
</form>
<?php require __DIR__ . '/../includes/delete_dialog.php'; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
