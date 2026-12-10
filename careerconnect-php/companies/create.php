
<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once '../includes/db.php';
require_once '../includes/layout.php';

$errors = [];
$old = [];

// Generate security token
if (empty($_SESSION['company_csrf'])) {
    $_SESSION['company_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $old = $_POST;

    $company_name = trim($_POST['company_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $industry = trim($_POST['industry'] ?? '');
    $website = trim($_POST['website'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Verify security token
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) ||
        !hash_equals($_SESSION['company_csrf'], $token)) {

        $errors[] = 'Invalid request.';
    }

    // Validate company information
    if (!$company_name) {
        $errors[] = 'Company name is required.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }

    if (!$username) {
        $errors[] = 'Username is required.';
    }

    // Validate password
    if (strlen($password) < 8 ||
        strlen($password) > 72) {

        $errors[] = 'Password must be between 8 and 72 bytes.';
    }

    if ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match.';
    }

    // Check duplicate company
    if (!$errors) {

        $dup = $pdo->prepare(
            "SELECT company_id
             FROM companies
             WHERE company_name = ?
             OR email = ?"
        );

        $dup->execute([
            $company_name,
            $email
        ]);

        if ($dup->fetch()) {

            $errors[] = 'A company with this name or email already exists.';

        }

    }

    // Check duplicate user account
    if (!$errors) {

        $dupU = $pdo->prepare(
            "SELECT user_id
             FROM users
             WHERE username = ?
             OR email = ?"
        );

        $dupU->execute([
            $username,
            $email
        ]);

        if ($dupU->fetch()) {

            $errors[] = 'Username or email already taken for user account.';

        }

    }

    // CREATE company and user account
    if (!$errors) {

        try {

            $pdo->beginTransaction();

            // Hash user-provided password
            $hash = password_hash(
                $password,
                PASSWORD_BCRYPT
            );

            // Insert user account
            $stmt = $pdo->prepare(
                "INSERT INTO users
                 (username, email, password)
                 VALUES (?, ?, ?)"
            );

            $stmt->execute([
                $username,
                $email,
                $hash
            ]);

            // Retrieve newly generated user ID
            $userId = $pdo->lastInsertId();

            // Insert company information
            $stmt = $pdo->prepare(
                "INSERT INTO companies
                 (user_id, company_name, email,
                  phone, industry, website, description)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );

            $stmt->execute([
                $userId,
                $company_name,
                $email,
                $phone ?: null,
                $industry ?: null,
                $website ?: null,
                $description ?: null
            ]);

            // Save both operations
            $pdo->commit();

            header('Location: index.php?msg=created');
            exit;

        } catch (Throwable $ex) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = 'Unable to create company. Please check the information.';

        }

    }

}

page_header('Add Company', 'companies');
?>

<div style="display:flex;
            align-items:center;
            gap:14px;
            margin-bottom:24px;">

    <a href="index.php" class="btn-ghost">
        &larr; Back
    </a>

    <h1 class="page-title" style="margin-bottom:0">
        Add New Company
    </h1>

</div>

<?php foreach ($errors as $e) flash($e, 'error'); ?>

<div class="form-card">

    <form method="POST">

        <input type="hidden"
               name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['company_csrf']) ?>">

        <div class="form-row">

            <div class="form-group">

                <label>
                    Company Name <span class="required">*</span>
                </label>

                <input type="text"
                       name="company_name"
                       value="<?= htmlspecialchars($old['company_name'] ?? '') ?>"
                       required>

            </div>

            <div class="form-group">

                <label>Industry</label>

                <input type="text"
                       name="industry"
                       value="<?= htmlspecialchars($old['industry'] ?? '') ?>">

            </div>

        </div>

        <div class="form-row">

            <div class="form-group">

                <label>
                    Email <span class="required">*</span>
                </label>

                <input type="email"
                       name="email"
                       value="<?= htmlspecialchars($old['email'] ?? '') ?>"
                       required>

            </div>

            <div class="form-group">

                <label>Phone</label>

                <input type="text"
                       name="phone"
                       value="<?= htmlspecialchars($old['phone'] ?? '') ?>">

            </div>

        </div>

        <div class="form-row">

            <div class="form-group">

                <label>Website</label>

                <input type="text"
                       name="website"
                       value="<?= htmlspecialchars($old['website'] ?? '') ?>">

            </div>

            <div class="form-group">

                <label>
                    Username <span class="required">*</span>
                </label>

                <input type="text"
                       name="username"
                       value="<?= htmlspecialchars($old['username'] ?? '') ?>"
                       required>

            </div>

        </div>

        <!-- Password fields -->

        <div class="form-row">

            <div class="form-group">

                <label>
                    Password <span class="required">*</span>
                </label>

                <input type="password"
                       name="password"
                       minlength="8"
                       maxlength="72"
                       autocomplete="new-password"
                       required>

                <div class="field-hint">
                    Minimum 8 characters.
                </div>

            </div>

            <div class="form-group">

                <label>
                    Confirm Password <span class="required">*</span>
                </label>

                <input type="password"
                       name="confirm_password"
                       minlength="8"
                       maxlength="72"
                       autocomplete="new-password"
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

                Save Company

            </button>

            <a href="index.php" class="btn-ghost">
                Cancel
            </a>

        </div>

    </form>

</div>

<?php page_footer(); ?>
