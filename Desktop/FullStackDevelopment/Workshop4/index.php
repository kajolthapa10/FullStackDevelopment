<?php 
require __DIR__ . '/connect.php';
$stmt = $pdo->prepare(
	'SELECT CourseID, CourseCode, Title, Description, Image, CourseLevel,Duration
	FROM Course
	ORDER BY CourseID DESC'
);
$stmt->execute();
$courses =$stmt->fetchAll();

$beginnerCourses =array_filter(
	$courses, 
	fn($course)=>($course['CourseLevel'] ?? '') === 'Beginner'
);
$totalWeeks = array_reduce(
	$courses, 
	fn($total, $course) => $total + (int) ($course['Duration'] ?? 0),
	0
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title> LearninGo </title>
	<link rel="stylesheet" href="style.css">
</head>
<body> 
	<?php

	// require_once 'function.php';
	// require_once 'function.php';
	// $featuredCourses =[
	// 	[ 
	// 		"number" => "01",
	// 		"title" => "5CS045 WebDev",
	// 		"description" => "Build responsive web applicattions using HTML, CSS, JavaScript, and PHP.",
	// 		"image" =>"images/webdev.jpg",
	// 		"alt" => "Web Development Diagram",
	// 		"category" => [
	// 			"Level" => "Beginner",
	// 			"Length"=> "6 weeks"]
	// 	],
	// [
	// 	"number" => "02",
	// 	"title" => "5CS021 Database Management",
	// 	"description" => "Design relational schemas, ER diagrams, and SQL queries.",
	// 	"image"=> "images/database.jpg",
	// 	"alt" => "Database Management Diagram",
	// 	"category"=> [
	// 		"Level" => "Beginner",
	// 		"Length" => "5 weeks"
	// 	]
	// ],
	// [
	// 	"number" => "03",
	// 	"title" => "5CS022 Object Oriented Programming",
	// 	"description" => "Master classes, and four pillars of OOP.",
	// 	"image"=> "images/OOP.jpg",
	// 	"alt" => "OOP Diagram",
	// 	"category"=> [
	// 		"Level" => "Intermediate",
	// 		"Length" => "8 weeks"
	// 	]
	// ],
	// 	[
	// 	"number" => "04",
	// 	"title" => "5CS023 Matheatics",
	// 	"description" => "Learn tto  master the logic using diffrernt libraries.",
	// 	"image"=> "images/Math.jpg",
	// 	"alt" => "Mathematics Diagram",
	// 	"category"=> [
	// 		"Level" => "Beginner",
	// 		"Length" => "4 weeks"
	// 	]
	// ],
	// ];

	//task 3.1
	// $beginnerCourses = array_filter(
	// 	$featuredCourses, 
	// 	fn($course) => $course["category"]["Level"] === "Beginner");

	//$beginnerCourses = getCoursesByLevel($featuredCourses, "Beginner");

	//task3.2
// 	$courseSummaries = array_map(
// 		fn($course) => $course["title"] . " (" . $course["category"]["Length"] . ")",
//     $featuredCourses
// );
	//$courseSummaries = getCourseSummaries($featuredCourses);

	//task3.3
	// $totalWeeks = array_reduce(
	// 	$featuredCourses, fn($total, $course) => $total +(int)$course["category"]["Length"],0
	// );

		//$totalWeeks = getTotalWeeks($featuredCourses);
	//echo"<p> Total study time:".$totalWeeks."weeks</p>";
	?>

	<header class="site-header">
	 <nav> 
	 	<a href="#" class="logo"> LearninGo </a>
	 	<ul class ="navlinks"> 
	 		<li> <a href ="#courses"> Courses </a> </li>
	 		<li> <a href= "add.php"> Add Courses </a> </li>
	 		<li> <a href= "#materials"> Materials </a> </li>
	 		<li> <a href= "#multimedia"> Multimedia </a> </li>
	 		<li> <a href= "#announcement"> Announcements </a> </li>
	 		<li> <a href= "#contact"> Contact </a> </li>
	 	</ul>
	 </nav>
	</header>

	<main>
		<div> 
			<section class="hero">
				<figure> 
					<img src="images/Studying.jpg" alt="Students studying in collaborative form." height= "800">
					<figcaption> Students collaborating on academic resources at LearninGo.</figcaption>
				</figure>


				<div class="hero-text"> 
					<p class="eyebrow"> Academic Portal</p> 
					<h1> Welcome to the student learning platform. ||LearninGo </h1>
					<p> Access curated lectures, notes, recorded workshops and tutorials in an organized space. </p>
					<a href="#courses" class="button"> Browse Courses </a>
				</div>
			</section>
			<h2>Beginner Courses</h2>
			<section class="gallery" id="beginner-courses">
				
				<?php 
				if(!$beginnerCourses){
					echo'<p> No records found. </p>';
				}
				foreach($beginnerCourses as $course){
					echo '<article class ="course-card">';
					echo '<img src ="'.htmlspecialchars($course['Image'] ??'').'"alt="'.htmlspecialchars($course['Title']).'">';
					echo '<h3>' .htmlspecialchars($course['Title']). '</h3>';
					echo '<p>'.htmlspecialchars($course['Description'] ?? ''). '</p>';
					echo '<span>'.htmlspecialchars($course['CourseLevel']). '|'. (int) $course['Duration'].'weeks' .'</span>';
					echo '</article>';
				} 
				?>
			</section>
			<!-- Section ONE-->
			<section class ="gallery" id="courses">
			    <?php 
			    if(!$courses){
			    	echo '<p> No records found.</p>' ;
			    }
			    foreach ($courses as $course) {
        echo '<article class="course-card">';
        echo '<img src="' .htmlspecialchars($course['Image'] ?? ''). '"alt="' .htmlspecialchars($course['Title']). '">';
        echo '<h3>'.htmlspecialchars($course['Title']).'</h3>';
        echo '<p>'.htmlspecialchars($course['Description'] ?? ''). '</p>';
       	echo '<span>'.htmlspecialchars($course['CourseLevel']). '|'. (int) $course['Duration'].'weeks </span>';
       	echo '<div>';
       	echo '<a href="edit.php?id='.(int) $course['CourseID'].'">Edit</a>|';
       	echo '<a href="delete.php?id='.(int)$course['CourseID'].'">Delete</a>';
       	echo'</div>';

        echo '</article>';
    	}
    ?>

			</section> 
		

		<!-- Section TWO  -->
      <section class ="materials-sec" id="materials">
      	<h2> Quick Study Materials</h2>
      	<p> Download weekly workshops and tutorials as well as the guides prepared from the  lecturers:</p>
      	<ul class="materials-list"> 
      		<?php 
      		foreach($courses as $course){
      			echo '<li>' . htmlspecialchars($course['CourseCode'] . ''.$course['Title'].'('.(int) $course['Duration'].'weeks)').'</li>';
      		}
      		?>    
      	</ul> 
      	<p>Total study time: <?=$totalWeeks?> weeks </p> 
       </section>

       <!--Section3 -->
       <section class="multimedia-sec" id  ="multimedia">
       	<h2> Recorded Lectures and Audios </h2>

       	<article class ="media-card">
       		<h3> Video Tutorial: Responsive Web Layouts</h3>
       		<p> Watch this short video to understand basics of responsive web  layouting. </p>
       		<video controls width ="100%"> 
       			<source src = "media/video/vid.mp4" type ="video/mp4">
       			Your browser does not support this video. 
       		</video>
       	</article>

       	<article class="media-card">
       		<h3> Audio Podcasts: A constructive roadmap</h3>
       		<p> Listen to this exclusive road map guide to get clarity for your upcoming semester.</p> 
       		<audio controls> 
       			<source src ="media/audio/podcast.mp3" type="audio/mpeg">
       				Your browser doesnot support this audio.
       		</audio> 
       	</article>
       </section>
       </div>

       <aside class="sidebar" id="announcement"> 
       	<h2> Announcements </h2>
       	<article>  
       		<h3> Week 1 workshop submission </h3>
       		<p> Deploy your work to Herald server.</p>
       	</article>
       </aside>
	</main>

	<!--Footer -->
	<footer class ="footer" id ="contact">
		<p> Contact: learninGo@edu.np | 9800000000 </p>
		<p> &copy; 2026 LearninGo. All rights reserved. </p>
	</footer>
</body>
</html>