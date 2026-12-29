<?php
/** CRUD – Read one client record in full. */
require __DIR__ . '/../includes/bootstrap.php';
require_role('ADMIN');
$id = (int) ($_GET['id'] ?? 0);

$s = db()->prepare('SELECT c.*, TIMESTAMPDIFF(YEAR, c.DOB, CURDATE()) AS Age, u.Username, u.CreatedAt AS SignedUp
                    FROM CLIENT c LEFT JOIN USER_ACCOUNT u ON u.ClientID = c.ClientID WHERE c.ClientID = ?');
$s->execute([$id]);
$c = $s->fetch();
if (!$c) {
    flash('error', 'Client not found.');
    redirect('admin/index.php');
}
$i = db()->prepare('SELECT i.IllnessName, ci.Notes FROM CLIENT_ILLNESS ci JOIN ILLNESS i ON i.IllnessID = ci.IllnessID WHERE ci.ClientID = ?');
$i->execute([$id]);
$ills = $i->fetchAll();
$a = db()->prepare('SELECT a.*, rs.SourceName, rs.SourceAddress, rt.TypeName FROM APPLICATION a
                    JOIN REFERRAL_SOURCE rs ON rs.ReferralSourceID = a.ReferralSourceID
                    JOIN REFERRAL_TYPE rt ON rt.ReferralTypeID = rs.ReferralTypeID
                    WHERE a.ClientID = ? ORDER BY a.ApplicationDate DESC, a.ApplicationID DESC');
$a->execute([$id]);
$apps = $a->fetchAll();

$pageTitle = $c['FullName'];
$active = 'clients';
require __DIR__ . '/../includes/header.php';
?>
<p class="crumbs"><a href="<?= h(url('admin/index.php')) ?>">Clients</a> / #<?= $id ?></p>
<div class="page-head row">
    <div class="person big">
        <img class="avatar-lg" src="<?= h(url('photo.php?client=' . $id)) ?>" alt="Photograph of <?= h($c['FullName']) ?>">
        <div><h1><?= h($c['FullName']) ?></h1>
            <p class="muted">Client #<?= $id ?> · <?= $c['Username'] ? 'Account @' . h($c['Username']) : 'Created by staff (no login)' ?></p></div>
    </div>
    <div class="btn-row">
        <a class="btn btn-primary" href="<?= h(url('admin/edit.php?id=' . $id)) ?>">Edit record</a>
        <button class="btn btn-danger-ghost" type="button" data-delete data-id="<?= $id ?>" data-kind="client" data-name="<?= h($c['FullName']) ?>">Delete</button>
    </div>
</div>
<div class="two-col">
    <section class="card">
        <h2>Personal details</h2>
        <dl class="summary">
            <dt>Date of birth</dt><dd><?= h(uk_date($c['DOB'])) ?> (age <?= (int) $c['Age'] ?>)</dd>
            <dt>E-mail</dt><dd><?= h($c['Email'] ?? '–') ?></dd>
            <dt>Telephone</dt><dd><?= h($c['Phone'] ?? '–') ?></dd>
            <dt>Last residence</dt><dd><?= h($c['LastResidenceAddress'] ?? '–') ?></dd>
            <dt>Next of kin</dt><dd><?= h(trim(($c['NextOfKinName'] ?? '') . ' ' . ($c['NextOfKinPhone'] ?? '')) ?: '–') ?></dd>
        </dl>
    </section>
    <section class="card">
        <h2>Health</h2>
        <?php if (!$ills): ?><p class="muted">No illnesses declared.</p><?php endif; ?>
        <ul class="tags">
            <?php foreach ($ills as $x): ?><li><strong><?= h($x['IllnessName']) ?></strong><?= $x['Notes'] ? ' – ' . h($x['Notes']) : '' ?></li><?php endforeach; ?>
        </ul>
    </section>
</div>
<section class="card">
    <h2>Applications</h2>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Reference</th><th>Date</th><th>Referred by</th><th>Status</th><th>Admin notes</th></tr></thead>
            <tbody>
            <?php if (!$apps): ?><tr><td colspan="5" class="empty">No applications yet.</td></tr><?php endif; ?>
            <?php foreach ($apps as $ap): ?>
                <tr>
                    <td class="mono">A-<?= str_pad((string) $ap['ApplicationID'], 4, '0', STR_PAD_LEFT) ?></td>
                    <td><?= h(uk_date($ap['ApplicationDate'])) ?></td>
                    <td><?= h($ap['TypeName']) ?> – <?= h($ap['SourceName']) ?><br><small class="muted"><?= h($ap['SourceAddress'] ?? '') ?></small></td>
                    <td><?= status_badge($ap['ApplicationStatus']) ?></td>
                    <td><?= h($ap['AdminNotes'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/../includes/delete_dialog.php'; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
