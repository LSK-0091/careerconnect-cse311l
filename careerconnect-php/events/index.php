
<?php
session_start();

require_once '../includes/db.php';
require_once '../includes/layout.php';

if (empty($_SESSION['event_csrf'])) {
    $_SESSION['event_csrf'] = bin2hex(random_bytes(32));
}

// Retrieve search input
$search = $_GET['search'] ?? '';
$type = $_GET['type'] ?? '';

// Retrieve actual events from MySQL
$sql = "SELECT e.*, c.company_name,

        (SELECT COUNT(*)
         FROM event_attendance ea
         WHERE ea.event_id = e.event_id
         AND ea.attended_status != 'Cancelled')
         AS registered,

        (SELECT COUNT(*)
         FROM event_attendance ea
         WHERE ea.event_id = e.event_id
         AND ea.attended_status = 'Attended')
         AS attended

        FROM events e

        JOIN companies c
        ON e.company_id = c.company_id

        WHERE 1=1";

$params = [];

// Search by event title, company or location
if ($search !== '') {

    $sql .= " AND (e.title LIKE ?
                   OR c.company_name LIKE ?
                   OR e.location LIKE ?)";

    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Filter by event type
if ($type !== '') {

    $sql .= " AND e.event_type = ?";
    $params[] = $type;

}

$sql .= " ORDER BY e.event_date DESC";

// Execute SQL using PDO
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$events = $stmt->fetchAll();

// Retrieve event types from MySQL
$types = $pdo->query(
    "SELECT DISTINCT event_type
     FROM events
     ORDER BY event_type"
)->fetchAll();

page_header('Events', 'events');
?>

<div style="display:flex;
            align-items:center;
            justify-content:space-between;
            margin-bottom:24px;
            flex-wrap:wrap;
            gap:12px;">

    <h1 class="page-title" style="margin-bottom:0">
        Event Management
        <span class="sub">
            <?= count($events) ?> events
        </span>
    </h1>

    <a href="create.php" class="btn">
        + Add Event
    </a>

</div>

<?php
$msg = $_GET['msg'] ?? '';

$messages = [
    'created' => 'Event created successfully!',
    'updated' => 'Event updated successfully!',
    'deleted' => 'Event deleted successfully!',
    'has_attendance' => 'Cannot delete an event with existing attendance records.',
    'invalid' => 'Event not found.',
    'error' => 'Unable to delete event.'
];

if (isset($messages[$msg])):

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


<!-- Search and filter -->

<form method="GET" class="filter-bar">

    <input type="text"
           name="search"
           placeholder="Search event, company or location"
           value="<?= htmlspecialchars($search) ?>">

    <select name="type">

        <option value="">All Event Types</option>

        <?php foreach ($types as $t): ?>

        <option
            value="<?= htmlspecialchars($t['event_type']) ?>"
            <?= $type === $t['event_type'] ? 'selected' : '' ?>>

            <?= htmlspecialchars($t['event_type']) ?>

        </option>

        <?php endforeach; ?>

    </select>

    <button type="submit" class="btn">
        Filter
    </button>

    <a href="index.php" class="btn-ghost">
        Clear
    </a>

</form>

<!-- Events table -->

<div class="card">

    <div class="table-wrap">

        <table>

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Event Title</th>
                    <th>Company</th>
                    <th>Type</th>
                    <th>Date</th>
                    <th>Location</th>
                    <th>Capacity</th>
                    <th>Registered</th>
                    <th>Attended</th>
                    <th>Seats Left</th>
                    <th>Fill Rate</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

            <?php if (empty($events)): ?>

                <tr>
                    <td colspan="12" class="empty-state">
                        No events found.
                    </td>
                </tr>

            <?php else: ?>

                <?php foreach ($events as $event): ?>

                <?php

                $capacity = (int)$event['max_attendees'];
                $registered = (int)$event['registered'];

                $seatsLeft = max(
                    0, $capacity - $registered
                );

                $fillRate = $capacity > 0
                    ? round($registered / $capacity * 100)
                    : 0;

                ?>

                <tr>

                    <td class="td-muted">
                        <?= $event['event_id'] ?>
                    </td>

                    <td class="td-bold">
                        <?= htmlspecialchars($event['title']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($event['company_name']) ?>
                    </td>

                    <td>
                        <?= badge($event['event_type']) ?>
                    </td>

                    <td class="td-muted">

                        <?= date(
                            'd M Y, H:i',
                            strtotime($event['event_date'])
                        ) ?>

                    </td>

                    <td>
                        <?= htmlspecialchars($event['location'] ?? '') ?>
                    </td>

                    <td class="td-center">
                        <?= $capacity ?>
                    </td>

                    <td class="td-center">
                        <?= $registered ?>
                    </td>

                    <td class="td-center">
                        <?= $event['attended'] ?>
                    </td>

                    <td class="td-center">
                        <?= $seatsLeft ?>
                    </td>

                    <td>

                        <div class="bar-wrap">

                            <div class="bar-track">

                                <div class="bar-fill"
                                     style="width:<?= min($fillRate, 100) ?>%">
                                </div>

                            </div>

                            <span class="bar-label">
                                <?= $fillRate ?>%
                            </span>

                        </div>

                    </td>

                    <td>

                        <div class="action-btns">

                            <a href="edit.php?id=<?= $event['event_id'] ?>"
                               class="btn-warning btn-sm">

                                Edit

                            </a>

<form method="POST"
      action="delete.php"
      style="display:inline;"
      onsubmit="return confirm('Are you sure you want to delete this event?');">

    <input type="hidden"
           name="id"
           value="<?= $event['event_id'] ?>">

    <input type="hidden"
           name="csrf_token"
           value="<?= htmlspecialchars($_SESSION['event_csrf']) ?>">

    <button type="submit"
            class="btn-danger btn-sm">
        Delete
    </button>

</form>


                        </div>

                    </td>

                </tr>

                <?php endforeach; ?>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

<?php page_footer(); ?>
