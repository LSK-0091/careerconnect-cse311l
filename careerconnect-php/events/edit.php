
<?php
session_start();

require_once '../includes/db.php';
require_once '../includes/layout.php';

$errors = [];

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Generate security token
if (empty($_SESSION['event_csrf'])) {
    $_SESSION['event_csrf'] = bin2hex(random_bytes(32));
}

// Retrieve event ID
$id = filter_var(
    $_GET['id'] ?? '',
    FILTER_VALIDATE_INT
);

if (!$id || $id < 1) {
    header('Location: index.php');
    exit;
}

// Retrieve existing event from MySQL
$stmt = $pdo->prepare(
    "SELECT * FROM events WHERE event_id = ?"
);

$stmt->execute([$id]);

$event = $stmt->fetch();

if (!$event) {
    http_response_code(404);
    exit('Event not found.');
}

// Retrieve event types from database schema
$typeColumn = $pdo->query(
    "SHOW COLUMNS FROM events LIKE 'event_type'"
)->fetch();

preg_match_all(
    "/'([^']*)'/",
    $typeColumn['Type'],
    $matches
);

$eventTypes = $matches[1];

// Format existing date for HTML form
$event['event_date'] = date(
    'Y-m-d\TH:i',
    strtotime($event['event_date'])
);

// UPDATE operation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['event_csrf'],
        $_POST['csrf_token'] ?? ''
    )) {
        exit('Invalid request.');
    }

    $company_id = (int)($_POST['company_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $event_type = $_POST['event_type'] ?? '';
    $event_date = $_POST['event_date'] ?? '';
    $location = trim($_POST['location'] ?? '');

    $max_attendees = filter_var(
        $_POST['max_attendees'] ?? '',
        FILTER_VALIDATE_INT
    );

    // Retain submitted values if validation fails
    $event = array_merge($event, [
        'company_id' => $company_id,
        'title' => $title,
        'description' => $description,
        'event_type' => $event_type,
        'event_date' => $event_date,
        'location' => $location,
        'max_attendees' => $max_attendees
    ]);

    // Validate company
    $check = $pdo->prepare(
        "SELECT company_id
         FROM companies
         WHERE company_id = ?"
    );

    $check->execute([$company_id]);

    if (!$check->fetch()) {
        $errors[] = 'Please select a valid company.';
    }

    // Validate event title
    if ($title === '' || mb_strlen($title) > 150) {
        $errors[] = 'Enter a valid event title.';
    }

    // Validate event type
    if (!in_array($event_type, $eventTypes, true)) {
        $errors[] = 'Invalid event type.';
    }

    // Validate event date
    $date = DateTime::createFromFormat(
        'Y-m-d\TH:i',
        $event_date
    );

    if (!$date ||
        $date->format('Y-m-d\TH:i') !== $event_date) {

        $errors[] = 'Enter a valid event date.';
    }

    // Validate location
    if (mb_strlen($location) > 100) {
        $errors[] = 'Location is too long.';
    }

    // Validate capacity
    if ($max_attendees === false ||
        $max_attendees < 1 ||
        $max_attendees > 65535) {

        $errors[] = 'Enter a valid capacity.';
    }

    if (!$errors) {

        try {

            $pdo->beginTransaction();

            // Lock the event during update
            $lock = $pdo->prepare(
                "SELECT event_id FROM events
                 WHERE event_id = ? FOR UPDATE"
            );

            $lock->execute([$id]);

            if (!$lock->fetch()) {
                throw new RuntimeException('Event not found.');
            }

            // Count existing registrations
            $countStmt = $pdo->prepare(
                "SELECT COUNT(*)
                 FROM event_attendance
                 WHERE event_id = ?
                 AND attended_status != 'Cancelled'"
            );

            $countStmt->execute([$id]);

            $registered = (int)$countStmt->fetchColumn();

            // Prevent capacity below existing registrations
            if ($max_attendees < $registered) {

                $errors[] = 'Capacity cannot be lower than the number of registered students.';

                $pdo->rollBack();

            } else {

                // SQL UPDATE query
                $sql = "UPDATE events
                        SET company_id = ?,
                            title = ?,
                            description = ?,
                            event_type = ?,
                            event_date = ?,
                            location = ?,
                            max_attendees = ?
                        WHERE event_id = ?";

                $stmt = $pdo->prepare($sql);

                $stmt->execute([
                    $company_id,
                    $title,
                    $description ?: null,
                    $event_type,
                    $date->format('Y-m-d H:i:s'),
                    $location ?: null,
                    $max_attendees,
                    $id
                ]);

                $pdo->commit();

                header('Location: index.php?msg=updated');
                exit;
            }

        } catch (Exception $ex) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = 'Unable to update event.';
        }
    }
}

// Retrieve company options from MySQL
$companies = $pdo->query(
    "SELECT company_id, company_name
     FROM companies
     ORDER BY company_name"
)->fetchAll();

page_header('Edit Event', 'events');
?>

<div style="display:flex;
            align-items:center;
            gap:14px;
            margin-bottom:24px;">

    <a href="index.php" class="btn-ghost">
        &larr; Back
    </a>

    <h1 class="page-title" style="margin-bottom:0">
        Edit Event
    </h1>

</div>

<?php foreach ($errors as $error): ?>
    <?php flash($error, 'error'); ?>
<?php endforeach; ?>

<div class="form-card">

    <form method="POST">

        <input type="hidden"
               name="csrf_token"
               value="<?= e($_SESSION['event_csrf']) ?>">

        <div class="form-row">

            <div class="form-group">

                <label>Event Title *</label>

                <input type="text"
                       name="title"
                       maxlength="150"
                       value="<?= e($event['title']) ?>"
                       required>

            </div>

            <div class="form-group">

                <label>Organizing Company *</label>

                <select name="company_id" required>

                    <?php foreach ($companies as $c): ?>

                        <option
                            value="<?= e($c['company_id']) ?>"
                            <?= $event['company_id'] == $c['company_id']
                                ? 'selected' : '' ?>>

                            <?= e($c['company_name']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

        </div>

        <div class="form-row">

            <div class="form-group">

                <label>Event Type *</label>

                <select name="event_type" required>

                    <?php foreach ($eventTypes as $type): ?>

                        <option
                            value="<?= e($type) ?>"
                            <?= $event['event_type'] === $type
                                ? 'selected' : '' ?>>

                            <?= e($type) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="form-group">

                <label>Event Date and Time *</label>

                <input type="datetime-local"
                       name="event_date"
                       value="<?= e($event['event_date']) ?>"
                       required>

            </div>

        </div>

        <div class="form-row">

            <div class="form-group">

                <label>Location</label>

                <input type="text"
                       name="location"
                       maxlength="100"
                       value="<?= e($event['location']) ?>">

            </div>

            <div class="form-group">

                <label>Maximum Attendees *</label>

                <input type="number"
                       name="max_attendees"
                       min="1"
                       max="65535"
                       value="<?= e($event['max_attendees']) ?>"
                       required>

            </div>

        </div>

        <div class="form-group">

            <label>Description</label>

            <textarea name="description"><?= e($event['description']) ?></textarea>

        </div>

        <div class="form-actions">

            <button type="submit" class="btn btn-success">
                Save Changes
            </button>

            <a href="index.php" class="btn-ghost">
                Cancel
            </a>

        </div>

    </form>

</div>

<?php page_footer(); ?>
