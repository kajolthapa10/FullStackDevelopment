<?php
require __DIR__.'/connect.php';
$departments = $pdo->query('SELECT DepartmentID, DepartmentName FROM Department ORDER BY DepartmentName')-> fetchAll();

$instructors = $pdo->query('SELECT InstructorID, FirstName, LastName FROM Instructor ORDER BY FirstName')-> fetchAll();
$errors =[];
$courseCode ='';
$title ='';
$description ='';
$courseLevel ='Beginner';
$duration ='';
$departmentId='';
$instructorId='';

$allowedLevels =['Beginner' , 'Intermediate', 'Advanced'];

if($_SERVER['REQUEST_METHOD']==='POST'){
	$courseCode= trim($_POST['course_code'] ??'');
	$title = trim($_POST['title']?? '');
	$description =trim($_POST['description']?? '');
	$courseLevel = $_POST['course_level']?? '';
	$duration = filter_var($_POST['duration']?? '', FILTER_VALIDATE_INT);
	$departmentId = filter_var($_POST['department_id']?? '', FILTER_VALIDATE_INT);
	$instructorId = filter_var($_POST['instructor_id'] ?? '', FILTER_VALIDATE_INT);

	if($courseCode ===''|| mb_strlen($courseCode)>50){
		$errors[] ='Course Code is required (max 50 characters).';
	}
	if($title ==='' || mb_strlen($title) >100){
		$errors[] = 'Title is required (max 100 characters).';
	}
	if(mb_strlen($description) > 250){
		$errors[] = 'Description must be 250 chars or less.';
	}
	if(!in_array($courseLevel, $allowedLevels, true)){
		$errors[] = 'Please select valid coirse level.';
	}
	if($duration === false || $duration < 1){
		$errors[] = 'Duration must be a whole number of weeks(atleast 1).';
	}
	if($departmentId===false|| $departmentId <1){
		$errors [] = 'Please select a valid Department.';
}
	if($instructorId===false|| $instructorId <1){
		$errors [] = 'Please select a valid Instructor.';
}
if(!$errors){
$stmt = $pdo->prepare(
			'INSERT INTO Course (CourseCode, Title, Description, CourseLevel, Duration, DepartmentID, InstructorID)
			 VALUES (:code, :title, :desc, :level, :duration, :dept, :inst)'
		);
$stmt->execute([
	'code' => $courseCode,
	'title' => $title,
	'desc' => $description !== '' ? $description : null,
	'level' => $courseLevel,
	'duration' => $duration,
	'dept' => $departmentId, 
	'inst' => $instructorId,
]);
header('Location: index.php');
exit;
}
}
?>
<!DOCTYPE html>
<html lang ="en">
<head> 
<meta charset ="UTF-8">
<meta name  ="viewport" content="width=device-width, initial-scale=1.0">
<link rel ="stylesheet" href="style.css">
</head>
<body>
<header class = "site-header">
	<nav>
		<a href ="index.php" class="logo">LearninGo </a>
		<li> <a href ="index.php"> Back to Courses </a> </li>
	</nav>
</header> 

<main style ="max-width: 600px; margin:2rem auto; padding: 1rem;">
<?php 
if($errors){
	echo'<ul class= "errors">';
	foreach($errors as $error){
		echo '<li>'.htmlspecialchars($error).'</li>';
	}
	echo '</ul>';
}
?>
<form method ="post">
<p>
<label for ="course_code">Course Code</label> 
<br>
<input type ="text" id ="course_code" name ="course_code" value ="<?= htmlspecialchars($courseCode) ?>">
</p>
<p>
	<label for="title">Course Title</label><br>
	<input type="text" id="title" name="title" value="<?= htmlspecialchars($title) ?>">
</p>
<p> 
<label for ="description"> Description </label> 
<br>
<textarea id="description" name ="description" rows ="3"> <?=htmlspecialchars($description) ?> </textarea>
</p> 
<p>
	<label for ="course_level"> Level </label> 
	<br>
	<select id ="course_level" name ="course_level"> 
	<?php 
	foreach($allowedLevels as $lvl){
		$selected = ($courseLevel ===$lvl) ? 'selected': '';
		echo '<option value ="'.$lvl.'" '. $selected. '>'. $lvl. '</option>';
	}
	?>
</select>
</p> 
<p>
<label for ="duration">Duration (Weeks)</label> 
<br>
<input type ="number" id ="duration" name ="duration" value ="<?= htmlspecialchars((string)$duration) ?>">
</p>
<p>
	<label for ="department_id"> Department  </label> 
	<br>
	<select id ="department_id" name ="department_id"> 
		<option value=""> Select Department</option>
	<?php 
	foreach($departments as $dept){
		$selected = ($departmentId ==$dept['DepartmentID']) ? 'selected': '';
		echo '<option value ="'.(int)$dept['DepartmentID'].'" '. $selected. '>'.htmlspecialchars($dept['DepartmentName']).'</option>';
	}
	?>
</select>
</p> 
<p>
	<label for ="instructor_id"> Instructor </label> 
	<br>
	<select id ="instructor_id" name ="instructor_id"> 
		<option value=""> Select Instructor</option>
	<?php 
	foreach($instructors as $inst){
		$selected = ($instructorId ==$inst['InstructorID']) ? 'selected': '';
		echo '<option value ="'.(int)$inst['InstructorID'].'" '. $selected. '>'.htmlspecialchars($inst['FirstName'].''. $inst['LastName']).'</option>';
	}
	?>
</select>
</p>

<button type ="submit"> Add Course </button>
</form>
</main> 
</body>
</html>