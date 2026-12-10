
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
$token = $_POST['csrf_token'] ?? '';

if (empty($_SESSION['company_csrf']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['company_csrf'], $token)) {

    http_response_code(403);
    exit('Invalid request.');
}

// Retrieve and validate company ID
$id = $_POST['id'] ?? '';

if (!is_string($id) ||
    !ctype_digit($id) ||
    $id < 1 ||
    $id > 4294967295) {

    header('Location: index.php?msg=invalid');
    exit;
}

try {

    $pdo->beginTransaction();

    // Retrieve and lock the company
    $stmt = $pdo->prepare(
        "SELECT company_id, user_id
         FROM companies
         WHERE company_id = ?
         FOR UPDATE"
    );

    $stmt->execute([$id]);

    $company = $stmt->fetch();

    // Check whether company exists
    if (!$company) {

        $pdo->rollBack();

        header('Location: index.php?msg=invalid');
        exit;
    }

    // Check existing placement records
    $check = $pdo->prepare(
        "SELECT COUNT(*)
         FROM placement_records
         WHERE company_id = ?"
    );

    $check->execute([$id]);

    if ($check->fetchColumn() > 0) {

        $pdo->rollBack();

        header('Location: index.php?msg=has_placements');
        exit;
    }

    // Delete the selected company
    $stmt = $pdo->prepare(
        "DELETE FROM companies
         WHERE company_id = ?"
    );

    $stmt->execute([$id]);

    // Delete the associated user account
    if (!empty($company['user_id'])) {

        $stmt = $pdo->prepare(
            "DELETE FROM users
             WHERE user_id = ?"
        );

        $stmt->execute([
            $company['user_id']
        ]);

    }

    // Save all changes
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
