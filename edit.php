<?php
require 'auth_check.php';
require 'session_config.php';
require __DIR__ . '/connect.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM Course WHERE CourseID = ?');
$stmt->execute([$id]);
$course = $stmt->fetch();
if (!$course) {
    exit('Course not found.');
}

$departments = $pdo->query('SELECT DepartmentID, DepartmentName FROM Department ORDER BY DepartmentName')->fetchAll();
$instructors = $pdo->query('SELECT InstructorID, FirstName, LastName FROM Instructor ORDER BY FirstName')->fetchAll();

$code = $course['CourseCode'];
$title = $course['Title'];
$desc = $course['Description'] ?? '';
$level = $course['CourseLevel'];
$duration = $course['Duration'];
$deptId = $course['DepartmentID'];
$instId = $course['InstructorID'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['course_code'] ?? '');
    $title = trim($_POST['title'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $level = $_POST['course_level'] ?? '';
    $duration = filter_var($_POST['duration'] ?? '', FILTER_VALIDATE_INT);
    $deptId = filter_var($_POST['department_id'] ?? '', FILTER_VALIDATE_INT);
    $instId = filter_var($_POST['instructor_id'] ?? '', FILTER_VALIDATE_INT);

    if ($code === '' || mb_strlen($code) > 50) {
        $error = 'Enter a course code of up to 50 characters.';
    } elseif ($title === '' || mb_strlen($title) > 100) {
        $error = 'Enter a title with max 100 characters.';
    } elseif (mb_strlen($desc) > 250) {
        $error = 'Enter the description up to 250 characters.';
    } elseif (!in_array($level, ['Beginner', 'Intermediate', 'Advanced'], true)) {
        $error = 'Choose a valid level.';
    } elseif ($duration === false || $duration < 1) {
        $error = 'Enter a duration of at least a week.';
    } elseif ($deptId === false || $deptId < 1 || $instId === false || $instId < 1) {
        $error = 'Select valid department and instructor.';
    } else {
        $maxSize = 2 * 1024 * 1024;
        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];

        $imageFile = null;
        $imagePath = null;
        $mime = null;
        $file = $_FILES['file'] ?? null;

        if ($file !== null && $file['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $error = 'The upload failed. Please try again.';
            } elseif ($file['size'] > $maxSize) {
                $error = 'File is too large (max 2MB).';
            } else {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($file['tmp_name']);
                if (!isset($allowed[$mime])) {
                    $error = 'Only JPG, PNG, or WEBP images allowed.';
                    $mime = null;
                }
            }

            if ($error === '' && $mime !== null) {
                $imageFile = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
                $imagePath = __DIR__ . '/uploads/' . $imageFile;
                if (!move_uploaded_file($file['tmp_name'], $imagePath)) {
                    $error = 'The image could not be saved.';
                    $imageFile = null;
                    $imagePath = null;
                }
            }
        }

        if ($error === '') {
            try {
                $stmt = $pdo->prepare(
                    'UPDATE Course SET
                        CourseCode = :code,
                        Title = :title,
                        Description = :desc,
                        Image = COALESCE(:image, Image),
                        CourseLevel = :level,
                        Duration = :duration,
                        DepartmentID = :dept,
                        InstructorID = :inst
                     WHERE CourseID = :id'
                );
                $stmt->execute([
                    'code'     => $code,
                    'title'    => $title,
                    'desc'     => $desc !== '' ? $desc : null,
                    'image'    => $imageFile,
                    'level'    => $level,
                    'duration' => $duration,
                    'dept'     => $deptId,
                    'inst'     => $instId,
                    'id'       => $id,
                ]);

                if ($imageFile !== null && !empty($course['Image'])) {
                    $oldPath = __DIR__ . '/uploads/' . basename($course['Image']);
                    if (is_file($oldPath)) {
                        unlink($oldPath);
                    }
                }

                header('Location: index.php');
                exit;
            } catch (PDOException $e) {
                if ($imagePath !== null && is_file($imagePath)) {
                    unlink($imagePath);
                }
                error_log($e->getMessage());
                $error = 'The record could not be saved. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head> 
    <meta charset="UTF-8">
    <title>Edit Course</title>
    <link rel="stylesheet" href="style.css">
</head>
<body> 
    <h1>Edit Course</h1>
    <?php if ($error): ?>
        <p style="color: red;"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data">
        <p>Code: <input type="text" name="course_code" value="<?= htmlspecialchars($code) ?>"></p>
        <p>Title: <input type="text" name="title" value="<?= htmlspecialchars($title) ?>"></p>
        <p>Description: <textarea name="description" rows="3"><?= htmlspecialchars($desc) ?></textarea></p>
        <p>Level: 
            <select name="course_level">
                <?php foreach (['Beginner', 'Intermediate', 'Advanced'] as $lvl): ?>
                    <option value="<?= $lvl ?>" <?= $level === $lvl ? 'selected' : '' ?>><?= $lvl ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <p>Duration (Weeks): <input type="number" name="duration" value="<?= htmlspecialchars((string) $duration) ?>"></p>
        <p>Department:
            <select name="department_id">
                <?php foreach ($departments as $d): ?>
                    <option value="<?= (int) $d['DepartmentID'] ?>" <?= $deptId == $d['DepartmentID'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($d['DepartmentName']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        <p>Instructor:
            <select name="instructor_id">
                <?php foreach ($instructors as $i): ?>
                    <option value="<?= (int) $i['InstructorID'] ?>" <?= $instId == $i['InstructorID'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($i['FirstName'] . ' ' . $i['LastName']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        <p>
            <label for="file">Image (JPG, PNG or WEBP, maximum 2 MB)</label><br>
            <input type="file" id="file" name="file" accept="image/jpeg,image/png,image/webp">
        </p>
        <button type="submit">Save changes</button>
    </form>
</body>
</html>
