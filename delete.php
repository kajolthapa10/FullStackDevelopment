<?php
require 'auth_check.php';
require 'session_config.php';
require __DIR__. '/connect.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if($id === false || $id <1){
	header('Location: index.php');
	exit;
}

$stmt=$pdo->prepare('SELECT CourseID, Title, Image FROM Course WHERE CourseID = ?');
$stmt -> execute([$id]);
$record = $stmt ->fetch();

if(!$record){
	exit('Record not  found.');
}

$error ='';
if($_SERVER ['REQUEST_METHOD']==='POST'){
	try{
		$del = $pdo-> prepare('DELETE FROM Course WHERE CourseID =?');
		$del ->execute([$id]);
		if(!empty($record['Image'])){
			$path =  __DIR__. '/uploads/'.basename($record['Image']);
			if(is_file($path)){
				unlink($path);
			}
		}
		header('Location: index.php');
		exit;
	}
	catch(PDOException $e){
		error_log($e->getMessage());
		$error = 'This recound could not be deleted because it is linked with existing resources.';
	}
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<title> Delete Courses</title>
	<link rel="stylesheet" href ="style.css">
</head>

<body> 
	<h1> Delete course</h1>

	<?php if($error): ?>
	<p style ='color: red;'><?=htmlspecialchars($error) ?></p> 
	<?php endif; ?>
	<p> Are you sure you want to delete? <strong> <?=htmlspecialchars($record['Title']) ?> </strong> ? </p>
	<form method ="post"><button type="submit"> Yes, delete. </button>
		<a href="index.php"> Cancel</a>
	</form>
</body>
</html>