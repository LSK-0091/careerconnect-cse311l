
<?php
session_start();

require_once '../includes/db.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Verify security token
if (empty($_SESSION['event_csrf']) ||
    !hash_equals(
        $_SESSION['event_csrf'],
        $_POST['csrf_token'] ?? ''
    )) {
    http_response_code(403);
    exit('Invalid request.');
}

// Retrieve selected event ID
$id = filter_var(
    $_POST['id'] ?? '',
    FILTER_VALIDATE_INT
);

if (!$id || $id < 1) {
    header('Location: index.php?msg=invalid');
    exit;
}

try {

    $pdo->beginTransaction();

    // Check and lock the selected event
    $stmt = $pdo->prepare(
        "SELECT event_id FROM events
         WHERE event_id = ? FOR UPDATE"
    );

    $stmt->execute([$id]);

    if (!$stmt->fetch()) {
        $pdo->rollBack();
        header('Location: index.php?msg=invalid');
        exit;
    }

    // Check for related attendance records
    $stmt = $pdo->prepare(
        "SELECT COUNT(*)
         FROM event_attendance
         WHERE event_id = ?"
    );

    $stmt->execute([$id]);

    $attendanceCount = (int)$stmt->fetchColumn();

    if ($attendanceCount > 0) {

        $pdo->rollBack();

        header('Location: index.php?msg=has_attendance');
        exit;
    }

    // SQL DELETE operation
    $stmt = $pdo->prepare(
        "DELETE FROM events
         WHERE event_id = ?"
    );

    $stmt->execute([$id]);

    $pdo->commit();

    header('Location: index.php?msg=deleted');
    exit;

} catch (Exception $ex) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    header('Location: index.php?msg=error');
    exit;
}
