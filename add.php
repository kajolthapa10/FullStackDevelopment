<?php
require 'auth_check.php';
require __DIR__ . '/connect.php';
$departments = $pdo->query('SELECT DepartmentID, DepartmentName FROM Department ORDER BY DepartmentName')->fetchAll();

$instructors = $pdo->query('SELECT InstructorID, FirstName, LastName FROM Instructor ORDER BY FirstName')->fetchAll();
$errors = [];
$courseCode = '';
$title = '';
$description = '';
$courseLevel = 'Beginner';
$duration = '';
$departmentId = '';
$instructorId = '';

$allowedLevels = ['Beginner', 'Intermediate', 'Advanced'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$courseCode = trim($_POST['course_code'] ?? '');
	$title = trim($_POST['title'] ?? '');
	$description = trim($_POST['description'] ?? '');
	$courseLevel = $_POST['course_level'] ?? '';
	$duration = filter_var($_POST['duration'] ?? '', FILTER_VALIDATE_INT);
	$departmentId = filter_var($_POST['department_id'] ?? '', FILTER_VALIDATE_INT);
	$instructorId = filter_var($_POST['instructor_id'] ?? '', FILTER_VALIDATE_INT);

	if ($courseCode === '' || mb_strlen($courseCode) > 50) {
		$errors[] = 'Course Code is required (max 50 characters).';
	}
	if ($title === '' || mb_strlen($title) > 100) {
		$errors[] = 'Title is required (max 100 characters).';
	}
	if (mb_strlen($description) > 250) {
		$errors[] = 'Description must be 250 chars or less.';
	}
	if (!in_array($courseLevel, $allowedLevels, true)) {
		$errors[] = 'Please select valid course level.';
	}
	if ($duration === false || $duration < 1) {
		$errors[] = 'Duration must be a whole number of weeks (at least 1).';
	}
	if ($departmentId === false || $departmentId < 1) {
		$errors[] = 'Please select a valid Department.';
	}
	if ($instructorId === false || $instructorId < 1) {
		$errors[] = 'Please select a valid Instructor.';
	}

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
			$errors[] = 'The upload failed. Please try again.';
		} elseif ($file['size'] > $maxSize) {
			$errors[] = 'File is too large (max 2MB).';
		} else {
			$finfo = new finfo(FILEINFO_MIME_TYPE);
			$mime = $finfo->file($file['tmp_name']);
			if (!isset($allowed[$mime])) {
				$errors[] = 'Only JPG, PNG, or WEBP images allowed.';
				$mime = null;
			}
		}

		if (!$errors && $mime !== null) {
			$imageFile = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
			$imagePath = __DIR__ . '/uploads/' . $imageFile;
			if (!move_uploaded_file($file['tmp_name'], $imagePath)) {
				$errors[] = 'The image could not be saved.';
				$imageFile = null;
				$imagePath = null;
			}
		}
	}

	if (!$errors) {
		try {
			$stmt = $pdo->prepare(
				'INSERT INTO Course (CourseCode, Title, Description, Image, CourseLevel, Duration, DepartmentID, InstructorID)
				 VALUES (:code, :title, :desc, :image, :level, :duration, :dept, :inst)'
			);

			$stmt->execute([
				'code'     => $courseCode,
				'title'    => $title,
				'desc'     => $description !== '' ? $description : null,
				'image'    => $imageFile,
				'level'    => $courseLevel,
				'duration' => $duration,
				'dept'     => $departmentId,
				'inst'     => $instructorId,
			]);
			header('Location: index.php');
			exit;
		} catch (PDOException $e) {
			if ($imagePath !== null && is_file($imagePath)) {
				unlink($imagePath);
			}
			error_log($e->getMessage());
			$errors[] = 'The record could not be saved. Please try again.';
		}
	}
}
?>
<!DOCTYPE html>
<html lang="en">
<head> 
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="style.css">
</head>
<body>
<header class="site-header">
	<nav>
		<a href="index.php" class="logo">LearninGo</a>
		<li><a href="index.php">Back to Courses</a></li>
	</nav>
</header> 

<main style="max-width: 600px; margin: 2rem auto; padding: 1rem;">
<?php 
if ($errors) {
	echo '<ul class="errors">';
	foreach ($errors as $error) {
		echo '<li>' . htmlspecialchars($error) . '</li>';
	}
	echo '</ul>';
}
?>
<form method="post" enctype="multipart/form-data">
<p>
	<label for="course_code">Course Code</label><br>
	<input type="text" id="course_code" name="course_code" value="<?= htmlspecialchars($courseCode) ?>">
</p>
<p>
	<label for="title">Course Title</label><br>
	<input type="text" id="title" name="title" value="<?= htmlspecialchars($title) ?>">
</p>
<p> 
	<label for="description">Description</label><br>
	<textarea id="description" name="description" rows="3"><?= htmlspecialchars($description) ?></textarea>
</p> 
<p>
	<label for="course_level">Level</label><br>
	<select id="course_level" name="course_level"> 
	<?php 
	foreach ($allowedLevels as $lvl) {
		$selected = ($courseLevel === $lvl) ? 'selected' : '';
		echo '<option value="' . $lvl . '" ' . $selected . '>' . $lvl . '</option>';
	}
	?>
	</select>
</p> 
<p>
	<label for="duration">Duration (Weeks)</label><br>
	<input type="number" id="duration" name="duration" value="<?= htmlspecialchars((string)$duration) ?>">
</p>
<p>
	<label for="department_id">Department</label><br>
	<select id="department_id" name="department_id"> 
		<option value="">Select Department</option>
	<?php 
	foreach ($departments as $dept) {
		$selected = ($departmentId == $dept['DepartmentID']) ? 'selected' : '';
		echo '<option value="' . (int)$dept['DepartmentID'] . '" ' . $selected . '>' . htmlspecialchars($dept['DepartmentName']) . '</option>';
	}
	?>
	</select>
</p> 
<p>
	<label for="instructor_id">Instructor</label><br>
	<select id="instructor_id" name="instructor_id"> 
		<option value="">Select Instructor</option>
	<?php 
	foreach ($instructors as $inst) {
		$selected = ($instructorId == $inst['InstructorID']) ? 'selected' : '';
		echo '<option value="' . (int)$inst['InstructorID'] . '" ' . $selected . '>' . htmlspecialchars($inst['FirstName'] . ' ' . $inst['LastName']) . '</option>';
	}
	?>
	</select>
</p>

<p> 
	<label for="file">Image (JPG, PNG, or WEBP, max 2 MB)</label><br>
	<input type="file" id="file" name="file" accept="image/jpeg, image/png, image/webp">
</p>
<button type="submit">Add Course</button>
</form>
</main> 
</body>
</html>
