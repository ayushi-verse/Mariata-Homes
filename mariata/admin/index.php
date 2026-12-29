<?php
/** Admin dashboard: READ all registered users, search, filter, and start Create / Update / Delete. */
require __DIR__ . '/../includes/bootstrap.php';
require_role('ADMIN');

$q = trim($_GET['q'] ?? '');
$status = in_array($_GET['status'] ?? '', APPLICATION_STATUSES, true) ? $_GET['status'] : '';

$stats = db()->query("SELECT
        (SELECT COUNT(*) FROM CLIENT) AS clients,
        (SELECT COUNT(*) FROM APPLICATION WHERE ApplicationStatus = 'PENDING') AS pending,
        (SELECT COUNT(*) FROM APPLICATION WHERE ApplicationStatus = 'UNDER_REVIEW') AS review,
        (SELECT COUNT(*) FROM APPLICATION WHERE ApplicationStatus = 'APPROVED') AS approved")->fetch();

$sql = "SELECT c.ClientID, c.FullName, c.DOB, TIMESTAMPDIFF(YEAR, c.DOB, CURDATE()) AS Age, c.Email,
               a.ApplicationStatus, a.ApplicationDate, rt.TypeName, u.Username
        FROM CLIENT c
        LEFT JOIN APPLICATION a ON a.ApplicationID = (
              SELECT a2.ApplicationID FROM APPLICATION a2 WHERE a2.ClientID = c.ClientID
              ORDER BY a2.ApplicationDate DESC, a2.ApplicationID DESC LIMIT 1)
        LEFT JOIN REFERRAL_SOURCE rs ON rs.ReferralSourceID = a.ReferralSourceID
        LEFT JOIN REFERRAL_TYPE rt   ON rt.ReferralTypeID = rs.ReferralTypeID
        LEFT JOIN USER_ACCOUNT u     ON u.ClientID = c.ClientID
        WHERE 1 = 1";
$params = [];
if ($q !== '') {
    $sql .= ' AND (c.FullName LIKE ? OR c.Email LIKE ? OR c.ClientID = ?)';
    array_push($params, "%$q%", "%$q%", ctype_digit($q) ? (int) $q : 0);
}
if ($status !== '') {
    $sql .= ' AND a.ApplicationStatus = ?';
    $params[] = $status;
}
$sql .= ' ORDER BY c.ClientID';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$clients = $stmt->fetchAll();

// Users who have signed up but not yet completed their details (no CLIENT row yet).
$pendingAccounts = db()->query("SELECT AccountID, Username, CreatedAt FROM USER_ACCOUNT
                                WHERE Role = 'CLIENT' AND ClientID IS NULL ORDER BY CreatedAt")->fetchAll();

$pageTitle = 'Clients';
$active = 'clients';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head row">
    <div>
        <h1>Registered clients</h1>
        <p class="muted">Everyone who has registered for assistance. Click a name to see the full record.</p>
    </div>
    <a class="btn btn-accent" href="<?= h(url('admin/edit.php')) ?>">+ New client</a>
</div>

<div class="stats">
    <div class="stat"><span class="stat-num"><?= (int) $stats['clients'] ?></span><span class="stat-label">Clients</span></div>
    <div class="stat stat-pending"><span class="stat-num"><?= (int) $stats['pending'] ?></span><span class="stat-label">Pending</span></div>
    <div class="stat stat-review"><span class="stat-num"><?= (int) $stats['review'] ?></span><span class="stat-label">Under review</span></div>
    <div class="stat stat-approved"><span class="stat-num"><?= (int) $stats['approved'] ?></span><span class="stat-label">Approved</span></div>
</div>

<section class="card">
    <form class="toolbar" method="get">
        <input type="search" name="q" value="<?= h($q) ?>" placeholder="Search by name, e-mail or client ID" aria-label="Search">
        <select name="status" aria-label="Filter by status">
            <option value="">All statuses</option>
            <?php foreach (APPLICATION_STATUSES as $s): ?>
                <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= ucwords(strtolower(str_replace('_', ' ', $s))) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-secondary" type="submit">Search</button>
        <?php if ($q !== '' || $status !== ''): ?><a class="btn btn-link" href="<?= h(url('admin/index.php')) ?>">Clear</a><?php endif; ?>
    </form>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>ID</th><th>Client</th><th>Date of birth</th><th>Referral</th><th>Latest status</th><th class="right">Actions</th></tr></thead>
            <tbody>
            <?php if (!$clients): ?>
                <tr><td colspan="6" class="empty">No clients match your search.</td></tr>
            <?php endif; ?>
            <?php foreach ($clients as $c): ?>
                <tr>
                    <td class="mono">#<?= (int) $c['ClientID'] ?></td>
                    <td>
                        <div class="person">
                            <img class="avatar" src="<?= h(url('photo.php?client=' . $c['ClientID'])) ?>" alt="" loading="lazy">
                            <div><a href="<?= h(url('admin/view.php?id=' . $c['ClientID'])) ?>" class="strong"><?= h($c['FullName']) ?></a>
                                <small class="muted"><?= h($c['Email'] ?? ($c['Username'] ? '@' . $c['Username'] : 'Created by staff')) ?></small></div>
                        </div>
                    </td>
                    <td><?= h(uk_date($c['DOB'])) ?> <span class="muted">(<?= (int) $c['Age'] ?>)</span></td>
                    <td><?= h($c['TypeName'] ?? '–') ?></td>
                    <td><?= status_badge($c['ApplicationStatus']) ?></td>
                    <td class="right actions">
                        <a class="btn btn-small btn-secondary" href="<?= h(url('admin/view.php?id=' . $c['ClientID'])) ?>">View</a>
                        <a class="btn btn-small btn-secondary" href="<?= h(url('admin/edit.php?id=' . $c['ClientID'])) ?>">Edit</a>
                        <button class="btn btn-small btn-danger-ghost" type="button" data-delete
                                data-id="<?= (int) $c['ClientID'] ?>" data-kind="client" data-name="<?= h($c['FullName']) ?>">Delete</button>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php if ($pendingAccounts): ?>
<section class="card">
    <div class="card-head"><h2>Signed up – details not yet submitted</h2><span class="badge badge-none"><?= count($pendingAccounts) ?></span></div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Account</th><th>Username</th><th>Signed up</th><th class="right">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($pendingAccounts as $p): ?>
                <tr>
                    <td class="mono">U-<?= (int) $p['AccountID'] ?></td>
                    <td><?= h($p['Username']) ?></td>
                    <td><?= h(date('d/m/Y H:i', strtotime($p['CreatedAt']))) ?></td>
                    <td class="right"><button class="btn btn-small btn-danger-ghost" type="button" data-delete
                            data-id="<?= (int) $p['AccountID'] ?>" data-kind="account" data-name="<?= h($p['Username']) ?>">Delete</button></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/../includes/delete_dialog.php'; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
