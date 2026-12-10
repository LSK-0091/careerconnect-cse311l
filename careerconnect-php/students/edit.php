
<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once '../includes/db.php';
require_once '../includes/layout.php';

// Generate security token
if (empty($_SESSION['student_csrf'])) {
    $_SESSION['student_csrf'] = bin2hex(random_bytes(32));
}

// Retrieve student ID
$id = $_GET['id'] ?? '';

if (!is_string($id) ||
    !ctype_digit($id) ||
    $id < 1 ||
    $id > 4294967295) {

    header('Location: index.php');
    exit;
}

// Retrieve existing student
$stmt = $pdo->prepare(
    "SELECT * FROM students
     WHERE student_id = ?"
);

$stmt->execute([$id]);
$student = $stmt->fetch();

if (!$student) {
    header('Location: index.php');
    exit;
}

// Retrieve departments
$departments = $pdo->query(
    "SELECT * FROM departments
     ORDER BY department_name"
)->fetchAll();

// Retrieve all available skills
$skills = $pdo->query(
    "SELECT skill_id, skill_name
     FROM skills
     ORDER BY skill_name"
)->fetchAll();

// Retrieve student's existing skills
$stmt = $pdo->prepare(
    "SELECT skill_id
     FROM student_skills
     WHERE student_id = ?"
);

$stmt->execute([$id]);

$selectedSkills = array_map(
    'intval',
    $stmt->fetchAll(PDO::FETCH_COLUMN)
);

$errors = [];

// UPDATE operation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $department_id = trim($_POST['department_id'] ?? '');
    $academic_year = trim($_POST['academic_year'] ?? '');
    $cgpa = trim($_POST['cgpa'] ?? '');

    // Retrieve submitted skills
    $submittedSkills = $_POST['skills'] ?? [];

    $selectedSkills = [];

    if (is_array($submittedSkills)) {

        foreach ($submittedSkills as $skill) {

            if (!is_string($skill) ||
                !ctype_digit($skill)) {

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

    if (!in_array(
        $department_id,
        $validDepartments,
        true
    )) {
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

    // Validate skill IDs against MySQL
    $validSkillIds = array_map(
        'intval',
        array_column($skills, 'skill_id')
    );

    foreach ($selectedSkills as $skill_id) {

        if (!in_array(
            $skill_id,
            $validSkillIds,
            true
        )) {
            $errors[] = 'Invalid skill selected.';
        }

    }

    // Check duplicate email
    if (!$errors) {

        $dup = $pdo->prepare(
            "SELECT student_id
             FROM students
             WHERE email = ?
             AND student_id != ?"
        );

        $dup->execute([$email, $id]);

        if ($dup->fetch()) {

            $errors[] = 'Another student already uses this email.';

        }
    }

    // Update student information and skills
    if (!$errors) {

        try {

            $pdo->beginTransaction();

            // Lock selected student during update
            $lock = $pdo->prepare(
                "SELECT student_id
                 FROM students
                 WHERE student_id = ?
                 FOR UPDATE"
            );

            $lock->execute([$id]);

            if (!$lock->fetch()) {
                throw new RuntimeException('Student not found.');
            }

            // Update student details
            $stmt = $pdo->prepare(
                "UPDATE students
                 SET department_id = ?,
                     name = ?,
                     email = ?,
                     phone = ?,
                     academic_year = ?,
                     cgpa = ?
                 WHERE student_id = ?"
            );

            $stmt->execute([
                $department_id,
                $name,
                $email,
                $phone ?: null,
                $academic_year,
                $cgpa,
                $id
            ]);

            // Remove previously assigned skills
            $deleteSkills = $pdo->prepare(
                "DELETE FROM student_skills
                 WHERE student_id = ?"
            );

            $deleteSkills->execute([$id]);

            // Insert currently selected skills
            $insertSkill = $pdo->prepare(
                "INSERT INTO student_skills
                 (student_id, skill_id)
                 VALUES (?, ?)"
            );

            foreach ($selectedSkills as $skill_id) {

                $insertSkill->execute([
                    $id,
                    $skill_id
                ]);

            }

            // Save all changes
            $pdo->commit();

            header('Location: index.php?msg=updated');
            exit;

        } catch (Exception $ex) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = 'Unable to update student. Please check the information.';

        }

    }

    // Retain submitted values if validation fails
    $student = array_merge($student, [
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'department_id' => $department_id,
        'academic_year' => $academic_year,
        'cgpa' => $cgpa
    ]);

}

page_header('Edit Student', 'students');
?>

<div style="display:flex;
            align-items:center;
            gap:14px;
            margin-bottom:24px;">

    <a href="index.php" class="btn-ghost">
        &larr; Back
    </a>

    <h1 class="page-title" style="margin-bottom:0">
        Edit Student
    </h1>

</div>

<?php foreach ($errors as $e) flash($e, 'error'); ?>

<div class="form-card">

    <div style="margin-bottom:18px;
                padding:12px 16px;
                background:var(--grey-100);
                border-radius:var(--radius);
                font-size:.85rem;
                color:var(--grey-600)">

        <strong>Student ID:</strong>
        <?= htmlspecialchars($student['student_id']) ?>

        &nbsp;|&nbsp;

        <strong>Registered:</strong>
        <?= date('d M Y', strtotime($student['created_date'])) ?>

    </div>

    <form method="POST">

        <input type="hidden"
               name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['student_csrf']) ?>">

        <div class="form-row">

            <div class="form-group">

                <label>
                    Full Name <span class="required">*</span>
                </label>

                <input type="text"
                       name="name"
                       value="<?= htmlspecialchars($student['name']) ?>"
                       required>

            </div>

            <div class="form-group">

                <label>
                    Email <span class="required">*</span>
                </label>

                <input type="email"
                       name="email"
                       value="<?= htmlspecialchars($student['email']) ?>"
                       required>

            </div>

        </div>

        <div class="form-row">

            <div class="form-group">

                <label>Phone</label>

                <input type="text"
                       name="phone"
                       value="<?= htmlspecialchars($student['phone'] ?? '') ?>">

            </div>

            <div class="form-group">

                <label>
                    Department <span class="required">*</span>
                </label>

                <select name="department_id" required>

                    <?php foreach ($departments as $d): ?>

                    <option
                        value="<?= $d['department_id'] ?>"
                        <?= $student['department_id'] == $d['department_id']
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

                    <?php for ($i=1; $i<=4; $i++): ?>

                    <option
                        value="<?= $i ?>"
                        <?= $student['academic_year'] == $i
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
                       value="<?= htmlspecialchars($student['cgpa']) ?>"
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
                Select skills to add or uncheck skills to remove.
            </div>

        </div>

        <div class="form-actions">

            <button type="submit" class="btn">
                Update Student
            </button>

            <a href="index.php" class="btn-ghost">
                Cancel
            </a>

        </div>

    </form>

</div>

<?php page_footer(); ?>
