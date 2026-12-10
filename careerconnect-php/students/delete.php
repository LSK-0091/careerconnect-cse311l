
<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once '../includes/db.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Verify security token
if (empty($_SESSION['student_csrf']) ||
    !hash_equals(
        $_SESSION['student_csrf'],
        $_POST['csrf_token'] ?? ''
    )) {

    http_response_code(403);
    exit('Invalid request.');
}

// Retrieve student ID
$id = $_POST['id'] ?? '';

// Validate student ID
if (!is_string($id) ||
    !ctype_digit($id) ||
    $id < 1 ||
    $id > 4294967295) {

    header('Location: index.php?msg=invalid');
    exit;
}

try {

    $pdo->beginTransaction();

    // Check whether the student exists
    $stmt = $pdo->prepare(
        "SELECT student_id
         FROM students
         WHERE student_id = ?
         FOR UPDATE"
    );

    $stmt->execute([$id]);

    if (!$stmt->fetch()) {

        $pdo->rollBack();

        header('Location: index.php?msg=invalid');
        exit;
    }

    // Delete selected student
    $stmt = $pdo->prepare(
        "DELETE FROM students
         WHERE student_id = ?"
    );

    $stmt->execute([$id]);

    // Save database changes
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
