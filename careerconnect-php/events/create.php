
<?php
require_once '../includes/db.php';
require_once '../includes/layout.php';

$errors = [];
$old = [];

// Valid event types defined in the database schema
$eventTypes = [
    'Workshop',
    'Seminar',
    'Info Session',
    'Recruitment Drive',
    'Career Fair',
    'Competition'
];

// CREATE operation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $old = $_POST;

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

    // Validate input
    if (!$company_id) {
        $errors[] = 'Please select a company.';
    }

    if (!$title || mb_strlen($title) > 150) {
        $errors[] = 'Enter a valid event title.';
    }

    if (!in_array($event_type, $eventTypes, true)) {
        $errors[] = 'Please select a valid event type.';
    }

    $date = DateTime::createFromFormat(
        'Y-m-d\TH:i', $event_date
    );

    if (!$date ||
        $date->format('Y-m-d\TH:i') !== $event_date) {

        $errors[] = 'Please enter a valid event date.';
    }

    if (mb_strlen($location) > 100) {
        $errors[] = 'Location is too long.';
    }

    if ($max_attendees === false ||
        $max_attendees < 1 ||
        $max_attendees > 65535) {

        $errors[] = 'Capacity must be between 1 and 65535.';
    }

    // Check that the company exists
    if (!$errors) {

        $check = $pdo->prepare(
            "SELECT company_id
             FROM companies
             WHERE company_id = ?"
        );

        $check->execute([$company_id]);

        if (!$check->fetch()) {
            $errors[] = 'Selected company does not exist.';
        }
    }

    // Insert the event into MySQL
    if (!$errors) {

        try {

            $sql = "INSERT INTO events
                    (company_id, title, description,
                     event_type, event_date, location,
                     max_attendees)
                    VALUES (?, ?, ?, ?, ?, ?, ?)";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                $company_id,
                $title,
                $description ?: null,
                $event_type,
                $date->format('Y-m-d H:i:s'),
                $location ?: null,
                $max_attendees
            ]);

            header('Location: index.php?msg=created');
            exit;

        } catch (PDOException $ex) {

            $errors[] = 'Unable to create event. Check the information.';

        }
    }
}

// Retrieve company options directly from MySQL
$companies = $pdo->query(
    "SELECT company_id, company_name
     FROM companies
     ORDER BY company_name"
)->fetchAll();

page_header('Add Event', 'events');
?>

<div style="display:flex;
            align-items:center;
            gap:14px;
            margin-bottom:24px;">

    <a href="index.php" class="btn-ghost">
        &larr; Back
    </a>

    <h1 class="page-title" style="margin-bottom:0">
        Add New Event
    </h1>

</div>

<?php foreach ($errors as $error): ?>

    <?php flash($error, 'error'); ?>

<?php endforeach; ?>

<div class="form-card">

    <form method="POST">

        <div class="form-row">

            <div class="form-group">

                <label>Event Title *</label>

                <input type="text"
                       name="title"
                       maxlength="150"
                       value="<?= htmlspecialchars($old['title'] ?? '') ?>"
                       required>

            </div>

            <div class="form-group">

                <label>Organizing Company *</label>

                <select name="company_id" required>

                    <option value="">
                        Select Company
                    </option>

                    <?php foreach ($companies as $c): ?>

                        <option
                            value="<?= $c['company_id'] ?>"
                            <?= ($old['company_id'] ?? '') == $c['company_id']
                                ? 'selected' : '' ?>>

                            <?= htmlspecialchars($c['company_name']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

        </div>

        <div class="form-row">

            <div class="form-group">

                <label>Event Type *</label>

                <select name="event_type" required>

                    <option value="">
                        Select Event Type
                    </option>

                    <?php foreach ($eventTypes as $type): ?>

                        <option
                            value="<?= htmlspecialchars($type) ?>"
                            <?= ($old['event_type'] ?? '') === $type
                                ? 'selected' : '' ?>>

                            <?= htmlspecialchars($type) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="form-group">

                <label>Event Date and Time *</label>

                <input type="datetime-local"
                       name="event_date"
                       value="<?= htmlspecialchars($old['event_date'] ?? '') ?>"
                       required>

            </div>

        </div>

        <div class="form-row">

            <div class="form-group">

                <label>Location</label>

                <input type="text"
                       name="location"
                       maxlength="100"
                       value="<?= htmlspecialchars($old['location'] ?? '') ?>">

            </div>

            <div class="form-group">

                <label>Maximum Attendees *</label>

                <input type="number"
                       name="max_attendees"
                       min="1"
                       max="65535"
                       value="<?= htmlspecialchars($old['max_attendees'] ?? '') ?>"
                       required>

            </div>

        </div>

        <div class="form-group">

            <label>Description</label>

            <textarea name="description"><?= htmlspecialchars($old['description'] ?? '') ?></textarea>

        </div>

        <div class="form-actions">

            <button type="submit"
                    class="btn btn-success">

                Save Event

            </button>

            <a href="index.php" class="btn-ghost">
                Cancel
            </a>

        </div>

    </form>

</div>

<?php page_footer(); ?>
