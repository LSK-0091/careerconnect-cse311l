<?php
require_once 'includes/db.php';
require_once 'includes/layout.php';

// Dashboard counts
$counts = $pdo->query("
    SELECT
        (SELECT COUNT(*) FROM students)     AS students,
        (SELECT COUNT(*) FROM companies)    AS companies,
        (SELECT COUNT(*) FROM jobs WHERE status='Open') AS open_jobs,
        (SELECT COUNT(*) FROM applications) AS applications,
        (SELECT COUNT(*) FROM applications WHERE status='Hired') AS hired,
        (SELECT COUNT(*) FROM placement_records) AS placements,
        (SELECT COUNT(*) FROM events)       AS events
")->fetch();

// Applications by status
$statusRows = $pdo->query("
    SELECT status, COUNT(*) AS total
    FROM applications
    GROUP BY status
    ORDER BY FIELD(status,'Applied','Shortlisted','Interviewed','Hired','Rejected')
")->fetchAll();

$totalApps = array_sum(array_column($statusRows, 'total'));

// Recent applications (last 8)
$recent = $pdo->query("
    SELECT a.application_id, s.name AS student, j.title AS job,
           c.company_name, a.status, a.applied_date
    FROM applications a
    JOIN students  s ON s.student_id = a.student_id
    JOIN jobs      j ON j.job_id     = a.job_id
    JOIN companies c ON c.company_id = j.company_id
    ORDER BY a.applied_date DESC, a.application_id DESC
    LIMIT 8
")->fetchAll();

// Placement report
$placements = $pdo->query("
    SELECT p.*, s.name AS student_name, c.company_name
    FROM placement_records p
    JOIN students  s ON s.student_id = p.student_id
    JOIN companies c ON c.company_id = p.company_id
    ORDER BY p.join_date DESC
")->fetchAll();


// Companies by Applications
$companyApps = $pdo->query("
    SELECT c.company_id,
           c.company_name,
           COUNT(a.application_id) AS total_applications
    FROM companies c
    LEFT JOIN jobs j
        ON j.company_id = c.company_id
    LEFT JOIN applications a
        ON a.job_id = j.job_id
    GROUP BY c.company_id, c.company_name
    ORDER BY total_applications DESC,
             c.company_name ASC
")->fetchAll();

$totalCompanyApps = array_sum(
    array_column($companyApps, 'total_applications')
);

page_header('Dashboard', 'index');
?>

<h1 class="page-title">Dashboard</h1>

<!-- Stat Cards -->
<div class="stats-grid">
    <div class="stat-card c-blue"><div class="stat-label">Students</div><div class="stat-value"><?= $counts['students'] ?></div></div>
    <div class="stat-card c-green"><div class="stat-label">Companies</div><div class="stat-value"><?= $counts['companies'] ?></div></div>
    <div class="stat-card c-purple"><div class="stat-label">Open Jobs</div><div class="stat-value"><?= $counts['open_jobs'] ?></div></div>
    <div class="stat-card c-orange"><div class="stat-label">Applications</div><div class="stat-value"><?= $counts['applications'] ?></div></div>
    <div class="stat-card c-green"><div class="stat-label">Hired</div><div class="stat-value"><?= $counts['hired'] ?></div></div>
    <div class="stat-card c-teal"><div class="stat-label">Placements</div><div class="stat-value"><?= $counts['placements'] ?></div></div>
    <div class="stat-card c-blue"><div class="stat-label">Events</div><div class="stat-value"><?= $counts['events'] ?></div></div>
</div>

<div class="two-col">
    <!-- Applications by Status -->
    <div class="card">
        <div class="card-header"><h2>Applications by Status</h2></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Status</th><th>Count</th><th style="width:38%">Share</th></tr></thead>
                <tbody>
                <?php foreach ($statusRows as $row):
                    $pct = $totalApps > 0 ? round($row['total'] / $totalApps * 100) : 0;
                    $fill = $pct > 75 ? 'full' : ($pct > 45 ? 'warn' : '');
                ?>
                <tr>
                    <td><?= badge($row['status']) ?></td>
                    <td class="td-bold"><?= $row['total'] ?></td>
                    <td>
                        <div class="bar-wrap">
                            <div class="bar-track"><div class="bar-fill <?= $fill ?>" style="width:<?= $pct ?>%"></div></div>
                            <span class="bar-label"><?= $pct ?>%</span>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Quick Links -->
    <div class="card">
        <div class="card-header"><h2>Quick Actions</h2></div>
        <div style="padding:20px;display:flex;flex-direction:column;gap:10px;">
            <a href="students/create.php" class="btn">➕ Add New Student</a>
            <a href="companies/create.php" class="btn btn-success">➕ Add New Company</a>
            <a href="jobs/create.php" class="btn" style="background:var(--purple)">➕ Post New Job</a>
            <a href="events/create.php" class="btn">
    ➕ Add New Event
</a>
            <a href="applications/create.php" class="btn" style="background:var(--info)">➕ New Application</a>
        </div>
    </div>
</div>

<!-- Companies by Applications -->

<div class="card">

    <div class="card-header">

        <h2>Companies by Applications</h2>

        <span class="cnt">
            <?= count($companyApps) ?> companies
        </span>

    </div>

    <div class="table-wrap">

        <table>

            <thead>

                <tr>
                    <th>Company</th>
                    <th>Total Applications</th>
                    <th style="width:38%">Share</th>
                </tr>

            </thead>

            <tbody>

                <?php if (empty($companyApps)): ?>

                <tr>
                    <td colspan="3" class="empty-state">
                        No companies found.
                    </td>
                </tr>

                <?php else: ?>

                <?php foreach ($companyApps as $c):

                    $pct = $totalCompanyApps > 0
                        ? round(
                            $c['total_applications']
                            / $totalCompanyApps * 100
                        )
                        : 0;

                ?>

                <tr>

                    <td class="td-bold">

                        <?= htmlspecialchars($c['company_name']) ?>

                    </td>

                    <td class="td-center">

                        <?= $c['total_applications'] ?>

                    </td>

                    <td>

                        <div class="bar-wrap">

                            <div class="bar-track">

                                <div class="bar-fill"
                                     style="width:<?= $pct ?>%">
                                </div>

                            </div>

                            <span class="bar-label">
                                <?= $pct ?>%
                            </span>

                        </div>

                    </td>

                </tr>

                <?php endforeach; ?>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

<!-- Recent Applications -->
<div class="card">
    <div class="card-header">
        <h2>Recent Applications</h2>
        <a href="applications/index.php" style="font-size:.84rem">View all &rarr;</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>#</th><th>Student</th><th>Job</th><th>Company</th><th>Status</th><th>Applied Date</th></tr>
            </thead>
            <tbody>
            <?php foreach ($recent as $r): ?>
            <tr>
                <td class="td-muted"><?= $r['application_id'] ?></td>
                <td class="td-bold"><?= htmlspecialchars($r['student']) ?></td>
                <td><?= htmlspecialchars($r['job']) ?></td>
                <td><?= htmlspecialchars($r['company_name']) ?></td>
                <td><?= badge($r['status']) ?></td>
                <td class="td-muted"><?= date('d M Y', strtotime($r['applied_date'])) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Placement Report -->
<div class="card">
    <div class="card-header">
        <h2>Placement Report</h2>
        <span class="cnt"><?= count($placements) ?> placed</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Student</th><th>Company</th><th>Job Title</th><th>Type</th><th>Monthly Package</th><th>Join Date</th></tr>
            </thead>
            <tbody>
            <?php foreach ($placements as $p): ?>
            <tr>
                <td class="td-bold"><?= htmlspecialchars($p['student_name']) ?></td>
                <td><?= htmlspecialchars($p['company_name']) ?></td>
                <td><?= htmlspecialchars($p['job_title']) ?></td>
                <td><?= badge($p['employment_type']) ?></td>
                <td class="td-bold" style="color:var(--success)"><?= bdt($p['salary_package']) ?>/mo</td>
                <td class="td-muted"><?= date('d M Y', strtotime($p['join_date'])) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php page_footer(); ?>
