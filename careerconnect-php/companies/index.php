
<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once '../includes/db.php';
require_once '../includes/layout.php';

if (empty($_SESSION['company_csrf'])) {
    $_SESSION['company_csrf'] = bin2hex(random_bytes(32));
}

$search = $_GET['search'] ?? '';
$sql = "SELECT c.*,
               (SELECT COUNT(*) FROM jobs j WHERE j.company_id = c.company_id) AS total_jobs,
               (SELECT COUNT(*) FROM jobs j WHERE j.company_id = c.company_id AND j.status='Open') AS open_jobs,
               (SELECT COUNT(*) FROM jobs j JOIN applications a ON a.job_id=j.job_id WHERE j.company_id=c.company_id) AS total_apps,
               (SELECT COUNT(*) FROM placement_records p WHERE p.company_id = c.company_id) AS placements
        FROM companies c WHERE 1=1";
$params = [];
if ($search) {
    $sql .= " AND (c.company_name LIKE ? OR c.industry LIKE ? OR c.email LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
}
$sql .= " ORDER BY c.company_name";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$companies = $stmt->fetchAll();

page_header('Companies', 'companies');
?>

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;flex-wrap:wrap;gap:12px;">
    <h1 class="page-title" style="margin-bottom:0">Company Management <span class="sub"><?= count($companies) ?> companies</span></h1>
    <a href="create.php" class="btn btn-success">➕ Add Company</a>
</div>

<?php

$msg = $_GET['msg'] ?? '';


$messages = [
    'created' => 'Company created successfully!',
    'updated' => 'Company updated successfully!',
    'deleted' => 'Company deleted successfully!',
    'invalid' => 'Company not found.',
    'has_placements' => 'Cannot delete a company with existing placement records.',
    'error' => 'Unable to delete company. Related records may prevent deletion.'
];


if (is_string($msg) && isset($messages[$msg])):

    $success = in_array(
        $msg,
        ['created', 'updated', 'deleted'],
        true
    );

?>

<div style="padding:12px;
            margin-bottom:16px;
            border-radius:6px;
            background:<?= $success ? '#dcfce7' : '#fee2e2' ?>;
            color:<?= $success ? '#166534' : '#991b1b' ?>;">

    <?= htmlspecialchars($messages[$msg]) ?>

</div>

<?php endif; ?>

<form method="GET" class="filter-bar">
    <input type="text" name="search" placeholder="Search company, industry or email…" value="<?= htmlspecialchars($search) ?>">
    <button type="submit" class="btn">Search</button>
    <a href="index.php" class="btn-ghost">Clear</a>
</form>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>#</th><th>Company</th><th>Industry</th><th>Email</th><th>Phone</th><th>Jobs</th><th>Open</th><th>Apps</th><th>Placed</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php if (empty($companies)): ?>
            <tr><td colspan="10" class="empty-state">No companies found.</td></tr>
            <?php else: foreach ($companies as $c): ?>
            <tr>
                <td class="td-muted"><?= $c['company_id'] ?></td>
                <td>
                    <div class="td-bold"><?= htmlspecialchars($c['company_name']) ?></div>
                    <div class="td-muted" style="font-size:.78rem"><?= htmlspecialchars($c['website'] ?? '') ?></div>
                </td>
                <td style="font-size:.82rem"><?= htmlspecialchars($c['industry'] ?? '—') ?></td>
                <td class="td-muted" style="font-size:.8rem"><?= htmlspecialchars($c['email']) ?></td>
                <td class="td-muted"><?= htmlspecialchars($c['phone'] ?? '—') ?></td>
                <td class="td-center"><?= $c['total_jobs'] ?></td>
                <td class="td-center"><?= $c['open_jobs'] > 0 ? '<span class="badge b-open">'.$c['open_jobs'].'</span>' : '0' ?></td>
                <td class="td-center"><?= $c['total_apps'] ?></td>
                <td class="td-center"><?= $c['placements'] > 0 ? '<span class="badge b-placed">'.$c['placements'].'</span>' : '0' ?></td>
                <td>
                    <div class="action-btns">
                        <a href="edit.php?id=<?= $c['company_id'] ?>" class="btn-warning btn-sm">Edit</a>
                        
<form method="POST"
      action="delete.php"
      style="display:inline;margin:0;"
      onsubmit="return confirm('Delete this company? Related jobs, applications and other records may also be deleted.');">

    <input type="hidden"
           name="id"
           value="<?= htmlspecialchars($c['company_id']) ?>">

    <input type="hidden"
           name="csrf_token"
           value="<?= htmlspecialchars($_SESSION['company_csrf']) ?>">

    <button type="submit"
            class="btn-danger btn-sm">
        Delete
    </button>

</form>

                    </div>
                </td>
            </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php page_footer(); ?>
