<?php
/** Client home: read-only view of their record and application status. */
require __DIR__ . '/../includes/bootstrap.php';
$user = require_role('CLIENT');
if ($user['client_id'] === null) {
    redirect('client/details.php');
}
$id = $user['client_id'];

$c = db()->prepare('SELECT *, TIMESTAMPDIFF(YEAR, DOB, CURDATE()) AS Age FROM CLIENT WHERE ClientID = ?');
$c->execute([$id]);
$client = $c->fetch();

$a = db()->prepare('SELECT a.ApplicationID, a.ApplicationDate, a.ApplicationStatus, rs.SourceName, rt.TypeName
                    FROM APPLICATION a
                    JOIN REFERRAL_SOURCE rs ON rs.ReferralSourceID = a.ReferralSourceID
                    JOIN REFERRAL_TYPE rt   ON rt.ReferralTypeID = rs.ReferralTypeID
                    WHERE a.ClientID = ? ORDER BY a.ApplicationDate DESC, a.ApplicationID DESC');
$a->execute([$id]);
$apps = $a->fetchAll();

$i = db()->prepare('SELECT i.IllnessName, ci.Notes FROM CLIENT_ILLNESS ci JOIN ILLNESS i ON i.IllnessID = ci.IllnessID WHERE ci.ClientID = ?');
$i->execute([$id]);
$ills = $i->fetchAll();

$canReapply = !array_filter($apps, fn($x) => in_array($x['ApplicationStatus'], ['PENDING', 'UNDER_REVIEW', 'APPROVED'], true));
$first = explode(' ', $client['FullName'])[0];

$pageTitle = 'My application';
$active = 'application';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <h1>Hello, <?= h($first) ?></h1>
    <p class="muted">Here is the latest on your application for accommodation.</p>
</div>

<section class="card">
    <div class="card-head">
        <h2>My applications</h2>
        <?php if ($canReapply): ?><a class="btn btn-accent btn-small" href="<?= h(url('client/referral.php')) ?>">Apply again</a><?php endif; ?>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Reference</th><th>Submitted</th><th>Referred by</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($apps as $app): ?>
                <tr>
                    <td class="mono">A-<?= str_pad((string) $app['ApplicationID'], 4, '0', STR_PAD_LEFT) ?></td>
                    <td><?= h(uk_date($app['ApplicationDate'])) ?></td>
                    <td><?= h($app['SourceName']) ?> <span class="muted">(<?= h($app['TypeName']) ?>)</span></td>
                    <td><?= status_badge($app['ApplicationStatus']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="card">
    <div class="card-head"><h2>My submitted details</h2><span class="badge badge-none">Read-only</span></div>
    <div class="profile">
        <img class="profile-photo" src="<?= h(url('photo.php?client=' . $id)) ?>" alt="Your photograph">
        <dl class="summary">
            <dt>Full name</dt><dd><?= h($client['FullName']) ?></dd>
            <dt>Date of birth</dt><dd><?= h(uk_date($client['DOB'])) ?> (age <?= (int) $client['Age'] ?>)</dd>
            <dt>E-mail</dt><dd><?= h($client['Email'] ?? '–') ?></dd>
            <dt>Telephone</dt><dd><?= h($client['Phone'] ?? '–') ?></dd>
            <dt>Last residence</dt><dd><?= h($client['LastResidenceAddress'] ?? '–') ?></dd>
            <dt>Next of kin</dt><dd><?= h(trim(($client['NextOfKinName'] ?? '') . ' ' . ($client['NextOfKinPhone'] ?? '')) ?: '–') ?></dd>
            <dt>Health</dt><dd><?= h($ills ? implode(', ', array_map(fn($x) => $x['IllnessName'] . ($x['Notes'] ? " ({$x['Notes']})" : ''), $ills)) : 'None declared') ?></dd>
        </dl>
    </div>
    <p class="notice">Your details are read-only. If anything is wrong, please contact Mariata Homes staff, who can correct your record.</p>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
