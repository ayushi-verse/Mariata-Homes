<?php
/** Registration step 1: personal details, photograph and health. Saved to the session until step 3. */
require __DIR__ . '/../includes/bootstrap.php';
$user = require_role('CLIENT');
if ($user['client_id'] !== null) {
    flash('info', 'Your details have already been submitted and can no longer be edited online.');
    redirect('client/status.php');
}

$d = $_SESSION['draft'] ?? [];
$illnesses = lookup('illness');
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $in = [
        'fullname' => trim($_POST['fullname'] ?? ''),
        'dob'      => trim($_POST['dob'] ?? ''),
        'email'    => trim($_POST['email'] ?? ''),
        'phone'    => trim($_POST['phone'] ?? ''),
        'last'     => trim($_POST['last'] ?? ''),
        'nok_name' => trim($_POST['nok_name'] ?? ''),
        'nok_phone'=> trim($_POST['nok_phone'] ?? ''),
    ];
    $chosen = [];
    $validIds = array_column($illnesses, 'IllnessID');
    foreach ((array) ($_POST['illness'] ?? []) as $id) {
        if (in_array((int) $id, $validIds, true)) {
            $chosen[(int) $id] = trim($_POST['illness_notes'][$id] ?? '');
        }
    }

    if ($e = v_name($in['fullname']))                  $errors['fullname']  = $e;
    if ($e = v_dob($in['dob']))                        $errors['dob']       = $e;
    if ($e = v_email($in['email']))                    $errors['email']     = $e;
    if ($e = v_phone($in['phone']))                    $errors['phone']     = $e;
    if ($e = v_text($in['last'], 255, 'Last residence address')) $errors['last'] = $e;
    if ($in['nok_name'] !== '' && ($e = v_name($in['nok_name'], 'Next of kin name'))) $errors['nok_name'] = $e;
    if ($e = v_phone($in['nok_phone'], 'Next of kin telephone')) $errors['nok_phone'] = $e;
    foreach ($chosen as $id => $note) {
        if (mb_strlen($note) > 255) $errors['illness'] = 'Each illness note must be 255 characters or fewer.';
    }

    [$photo, $photoError] = store_photo($_FILES['photo'] ?? [], $CONFIG['tmp_dir']);
    if ($photoError) {
        $errors['photo'] = $photoError;
    } elseif ($photo) {
        if (!empty($d['photo_tmp'])) @unlink($CONFIG['tmp_dir'] . '/' . $d['photo_tmp']);
        $d['photo_tmp'] = $photo;
    }
    if (empty($d['photo_tmp']) && !isset($errors['photo'])) {
        $errors['photo'] = 'A recent passport-style photograph is required.';
    }

    $d = array_merge($d, $in, ['illnesses' => $chosen]);
    $_SESSION['draft'] = $d;
    if (!$errors) {
        redirect('client/referral.php');
    }
}

$pageTitle = 'Your details';
$active = 'application';
$step = 1;
require __DIR__ . '/../includes/header.php';
$val = fn($k) => h($d[$k] ?? '');
?>
<div class="page-head">
    <h1>Your details</h1>
    <p class="muted">Fields marked <span class="req">*</span> are required. Everything else is optional.</p>
</div>
<?php require __DIR__ . '/../includes/steps.php'; ?>
<?php if ($errors): ?><div class="alert alert-error">Please correct the highlighted fields.</div><?php endif; ?>

<form method="post" enctype="multipart/form-data" class="card form-card" novalidate>
    <?= csrf_field() ?>
    <fieldset>
        <legend>About you</legend>
        <div class="grid">
            <div class="field span-2 <?= isset($errors['fullname']) ? 'has-error' : '' ?>">
                <label for="fullname">Full name(s) <span class="req">*</span></label>
                <input id="fullname" name="fullname" value="<?= $val('fullname') ?>" required maxlength="100" autocomplete="name">
                <?= field_error($errors, 'fullname') ?>
            </div>
            <div class="field <?= isset($errors['dob']) ? 'has-error' : '' ?>">
                <label for="dob">Date of birth <span class="req">*</span></label>
                <input id="dob" name="dob" type="date" value="<?= $val('dob') ?>" required max="<?= date('Y-m-d') ?>" data-age-target="age">
                <?= field_error($errors, 'dob') ?>
            </div>
            <div class="field">
                <label for="age">Age</label>
                <input id="age" value="<?= h((string) age_from_dob($d['dob'] ?? null)) ?>" readonly tabindex="-1" class="readonly">
                <p class="hint">Calculated from your date of birth.</p>
            </div>
        </div>
    </fieldset>

    <fieldset>
        <legend>Contact details <span class="opt">optional</span></legend>
        <div class="grid">
            <div class="field <?= isset($errors['email']) ? 'has-error' : '' ?>">
                <label for="email">E-mail address</label>
                <input id="email" name="email" type="email" value="<?= $val('email') ?>" maxlength="254" autocomplete="email">
                <?= field_error($errors, 'email') ?>
            </div>
            <div class="field <?= isset($errors['phone']) ? 'has-error' : '' ?>">
                <label for="phone">Telephone</label>
                <input id="phone" name="phone" type="tel" value="<?= $val('phone') ?>" maxlength="25" autocomplete="tel">
                <?= field_error($errors, 'phone') ?>
            </div>
            <div class="field span-2 <?= isset($errors['last']) ? 'has-error' : '' ?>">
                <label for="last">Last residence address</label>
                <textarea id="last" name="last" rows="2" maxlength="255"><?= $val('last') ?></textarea>
                <p class="hint">Leave blank if you have no previous address.</p>
                <?= field_error($errors, 'last') ?>
            </div>
        </div>
    </fieldset>

    <fieldset>
        <legend>Next of kin <span class="opt">optional</span></legend>
        <div class="grid">
            <div class="field <?= isset($errors['nok_name']) ? 'has-error' : '' ?>">
                <label for="nok_name">Name</label>
                <input id="nok_name" name="nok_name" value="<?= $val('nok_name') ?>" maxlength="100">
                <?= field_error($errors, 'nok_name') ?>
            </div>
            <div class="field <?= isset($errors['nok_phone']) ? 'has-error' : '' ?>">
                <label for="nok_phone">Telephone</label>
                <input id="nok_phone" name="nok_phone" type="tel" value="<?= $val('nok_phone') ?>" maxlength="25">
                <?= field_error($errors, 'nok_phone') ?>
            </div>
        </div>
    </fieldset>

    <fieldset>
        <legend>Passport photograph <span class="req">*</span></legend>
        <div class="photo-row <?= isset($errors['photo']) ? 'has-error' : '' ?>">
            <div class="photo-preview" id="photoPreview">
                <?php if (!empty($d['photo_tmp'])): ?>
                    <img src="<?= h(url('photo.php?draft=1&t=' . time())) ?>" alt="Your uploaded photograph">
                <?php else: ?>
                    <span>No photo yet</span>
                <?php endif; ?>
            </div>
            <div>
                <label class="btn btn-secondary file-btn">
                    Choose photo…
                    <input type="file" name="photo" accept="image/jpeg,image/png" data-preview="photoPreview">
                </label>
                <p class="hint">A recent passport-style photo. JPG or PNG, up to 2 MB.</p>
                <?= field_error($errors, 'photo') ?>
            </div>
        </div>
    </fieldset>

    <fieldset>
        <legend>Health <span class="opt">optional</span></legend>
        <p class="muted small">Do you have any illness or condition we should know about? Tick all that apply.</p>
        <div class="illness-grid">
            <?php foreach ($illnesses as $ill):
                $id = (int) $ill['IllnessID'];
                $on = isset($d['illnesses'][$id]); ?>
                <div class="illness <?= $on ? 'is-on' : '' ?>">
                    <label><input type="checkbox" name="illness[]" value="<?= $id ?>" <?= $on ? 'checked' : '' ?>> <?= h($ill['IllnessName']) ?></label>
                    <input class="illness-note" name="illness_notes[<?= $id ?>]" placeholder="Notes (optional)" maxlength="255"
                           value="<?= h($d['illnesses'][$id] ?? '') ?>">
                </div>
            <?php endforeach; ?>
        </div>
        <?= field_error($errors, 'illness') ?>
    </fieldset>

    <div class="form-actions">
        <span></span>
        <button class="btn btn-primary" type="submit">Save and continue →</button>
    </div>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
