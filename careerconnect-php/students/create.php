
<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once '../includes/db.php';
require_once '../includes/layout.php';

// Retrieve departments from MySQL
$departments = $pdo->query(
    "SELECT * FROM departments
     ORDER BY department_name"
)->fetchAll();

// Retrieve skills from MySQL
$skills = $pdo->query(
    "SELECT skill_id, skill_name
     FROM skills
     ORDER BY skill_name"
)->fetchAll();

$errors = [];
$old = [];
$selectedSkills = [];

// Security token
if (empty($_SESSION['student_csrf'])) {
    $_SESSION['student_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $old = $_POST;

    $student_id = trim($_POST['student_id'] ?? '');
    $department_id = trim($_POST['department_id'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $academic_year = trim($_POST['academic_year'] ?? '');
    $cgpa = trim($_POST['cgpa'] ?? '');

    $submittedSkills = $_POST['skills'] ?? [];

    if (is_array($submittedSkills)) {
        foreach ($submittedSkills as $skill) {
            if (!is_string($skill) || !ctype_digit($skill)) {
                $errors[] = 'Invalid skill selected.';
                continue;
            }
            $selectedSkills[] = (int)$skill;
        }

        $selectedSkills = array_unique($selectedSkills);
    } else {
        $errors[] = 'Invalid skill selection.';
    }

    // Verify security token
    if (!hash_equals(
        $_SESSION['student_csrf'],
        $_POST['csrf_token'] ?? ''
    )) {
        $errors[] = 'Invalid request.';
    }

    // Validate student information
    if (!ctype_digit($student_id) ||
        $student_id < 1 ||
        $student_id > 4294967295) {

        $errors[] = 'Enter a valid student ID.';
    }

    if (!$name) {
        $errors[] = 'Name is required.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }

    $validDepartments = array_map(
        'strval',
        array_column($departments, 'department_id')
    );

    if (!in_array($department_id, $validDepartments, true)) {
        $errors[] = 'Select a valid department.';
    }

    if (!in_array(
        $academic_year,
        ['1', '2', '3', '4'],
        true
    )) {
        $errors[] = 'Academic year must be 1–4.';
    }

    if (!is_numeric($cgpa) ||
        $cgpa < 0 ||
        $cgpa > 4) {

        $errors[] = 'CGPA must be between 0.00 and 4.00.';
    }

    // Validate selected skills against MySQL records
    $validSkillIds = array_map(
        'intval',
        array_column($skills, 'skill_id')
    );

    foreach ($selectedSkills as $skill_id) {

        if (!in_array($skill_id, $validSkillIds, true)) {
            $errors[] = 'Invalid skill selected.';
        }

    }

    // Check duplicate student ID or email
    if (!$errors) {

        $dup = $pdo->prepare(
            "SELECT student_id
             FROM students
             WHERE student_id = ? OR email = ?"
        );

        $dup->execute([$student_id, $email]);

        if ($dup->fetch()) {
            $errors[] = 'A student with this ID or email already exists.';
        }

    }

    // CREATE student and associated skills
    if (!$errors) {

        try {

            $pdo->beginTransaction();

            // Insert student information
            $stmt = $pdo->prepare(
                "INSERT INTO students
                (student_id, department_id, name,
                 email, phone, academic_year, cgpa)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );

            $stmt->execute([
                $student_id,
                $department_id,
                $name,
                $email,
                $phone ?: null,
                $academic_year,
                $cgpa
            ]);

            // Insert selected skills
            $skillStmt = $pdo->prepare(
                "INSERT INTO student_skills
                 (student_id, skill_id)
                 VALUES (?, ?)"
            );

            foreach ($selectedSkills as $skill_id) {

                $skillStmt->execute([
                    $student_id,
                    $skill_id
                ]);

            }

            // Save both operations
            $pdo->commit();

            header('Location: index.php?msg=created');
            exit;

        } catch (Exception $ex) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = 'Unable to create student. Please check the information.';

        }

    }

}

page_header('Add Student', 'students');
?>

<div style="display:flex;
            align-items:center;
            gap:14px;
            margin-bottom:24px;">

    <a href="index.php" class="btn-ghost">
        &larr; Back
    </a>

    <h1 class="page-title" style="margin-bottom:0">
        Add New Student
    </h1>

</div>

<?php foreach ($errors as $e) flash($e, 'error'); ?>

<div class="form-card">

    <form method="POST">

        <input type="hidden"
               name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['student_csrf']) ?>">

        <div class="form-row">

            <div class="form-group">

                <label>
                    Student ID <span class="required">*</span>
                </label>

                <input type="number"
                       name="student_id"
                       min="1"
                       max="4294967295"
                       value="<?= htmlspecialchars($old['student_id'] ?? '') ?>"
                       required>

                <div class="field-hint">
                    University ID number
                </div>

            </div>

            <div class="form-group">

                <label>
                    Full Name <span class="required">*</span>
                </label>

                <input type="text"
                       name="name"
                       value="<?= htmlspecialchars($old['name'] ?? '') ?>"
                       required>

            </div>

        </div>

        <div class="form-group">

            <label>
                Email <span class="required">*</span>
            </label>

            <input type="email"
                   name="email"
                   value="<?= htmlspecialchars($old['email'] ?? '') ?>"
                   required>

        </div>

        <div class="form-row">

            <div class="form-group">

                <label>Phone</label>

                <input type="text"
                       name="phone"
                       value="<?= htmlspecialchars($old['phone'] ?? '') ?>">

            </div>

            <div class="form-group">

                <label>
                    Department <span class="required">*</span>
                </label>

                <select name="department_id" required>

                    <option value="">
                        — Select Department —
                    </option>

                    <?php foreach ($departments as $d): ?>

                    <option
                        value="<?= $d['department_id'] ?>"
                        <?= ($old['department_id'] ?? '') == $d['department_id']
                            ? 'selected' : '' ?>>

                        <?= htmlspecialchars($d['department_name']) ?>

                    </option>

                    <?php endforeach; ?>

                </select>

            </div>

        </div>

        <div class="form-row">

            <div class="form-group">

                <label>
                    Academic Year <span class="required">*</span>
                </label>

                <select name="academic_year" required>

                    <option value="">
                        — Select Year —
                    </option>

                    <?php for ($i=1; $i<=4; $i++): ?>

                    <option
                        value="<?= $i ?>"
                        <?= ($old['academic_year'] ?? '') == $i
                            ? 'selected' : '' ?>>

                        Year <?= $i ?>

                    </option>

                    <?php endfor; ?>

                </select>

            </div>

            <div class="form-group">

                <label>
                    CGPA <span class="required">*</span>
                </label>

                <input type="number"
                       name="cgpa"
                       step="0.01"
                       min="0"
                       max="4"
                       value="<?= htmlspecialchars($old['cgpa'] ?? '') ?>"
                       required>

                <div class="field-hint">
                    Between 0.00 and 4.00
                </div>

            </div>

        </div>

        <!-- Student Skills -->

        <div class="form-group">

            <label>Student Skills</label>

            <div style="display:grid;
                        grid-template-columns:repeat(auto-fit,minmax(160px,1fr));
                        gap:10px;
                        padding:14px;
                        border:1px solid #e2e8f0;
                        border-radius:8px;">

                <?php foreach ($skills as $skill): ?>

                <label style="display:flex;
                              align-items:center;
                              gap:8px;
                              font-weight:normal;">

                    <input type="checkbox"
                           name="skills[]"
                           style="width:auto;"
                           value="<?= $skill['skill_id'] ?>"
                           <?= in_array(
                               (int)$skill['skill_id'],
                               $selectedSkills,
                               true
                           ) ? 'checked' : '' ?>>

                    <?= htmlspecialchars($skill['skill_name']) ?>

                </label>

                <?php endforeach; ?>

            </div>

            <div class="field-hint">
                Select all applicable skills.
            </div>

        </div>

        <div class="form-actions">

            <button type="submit" class="btn">
                Save Student
            </button>

            <a href="index.php" class="btn-ghost">
                Cancel
            </a>

        </div>

    </form>

</div>

<?php page_footer(); ?>
