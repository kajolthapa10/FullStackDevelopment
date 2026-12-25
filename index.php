<?php 
require 'session_config.php';
require __DIR__ . '/connect.php';
$search = trim($_GET['q'] ?? '');
$filter = trim($_GET['filter'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 3;

$where = [];
$params = [];

if ($search !== '') {
	$where[] = 'm.Title LIKE :search';
	$params['search'] = '%' . $search . '%';
}

if ($filter !== '') {
	$where[] = 'm.CourseLevel = :filter';
	$params['filter'] = $filter;
}

$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$fromSql = ' FROM Course m';

$count = $pdo->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
$count->execute($params);
$totalRecords = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($totalRecords / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql = 'SELECT m.CourseID, m.CourseCode, m.Title, m.Description, m.Image, m.CourseLevel, m.Duration'
     . $fromSql . $whereSql
     . ' ORDER BY m.CourseID DESC LIMIT :limit OFFSET :offset';

$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) {
	$stmt->bindValue(':' . $key, $value);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$courses = $stmt->fetchAll();

$beginnerCourses = array_filter(
	$courses, 
	fn($course) => ($course['CourseLevel'] ?? '') === 'Beginner'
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
	<header class="site-header">
	 <nav> 
	 	<a href="#" class="logo"> LearninGo </a>
	 	<ul class="navlinks"> 
	 		<li> <a href="#courses"> Courses </a> </li>
	 		<li> <a href="add.php"> Add Courses </a> </li>
	 		<li> <a href="#materials"> Materials </a> </li>
	 		<li> <a href="#multimedia"> Multimedia </a> </li>
	 		<li> <a href="#announcement"> Announcements </a> </li>
	 		<li> <a href="#contact"> Contact </a> </li>
	 		<li> <a href="logout.php"> Logout </a> </li>

	 	</ul>
	 </nav>
	</header>

	<main>
		<div> 
			<section class="hero">
				<figure> 
					<img src="images/Studying.jpg" alt="Students studying in collaborative form." height="800">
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
				if (!$beginnerCourses) {
					echo '<p> No records found. </p>';
				}
				foreach ($beginnerCourses as $course) {
					$imgSrc = !empty($course['Image'])
						? (str_starts_with($course['Image'], 'images/') ? htmlspecialchars($course['Image']) : 'uploads/' . rawurlencode($course['Image']))
						: '';
					echo '<article class="course-card">';
					echo '<img src="' . $imgSrc . '" alt="' . htmlspecialchars($course['Title']) . '">';
					echo '<h3>' . htmlspecialchars($course['Title']) . '</h3>';
					echo '<p>' . htmlspecialchars($course['Description'] ?? '') . '</p>';
					echo '<span>' . htmlspecialchars($course['CourseLevel']) . ' | ' . (int) $course['Duration'] . ' weeks</span>';
					echo '</article>';
				} 
				?>
			</section>

			<form method="get" action="index.php" style="margin-bottom: 1rem;">
				<input type="search" name="q" placeholder="Search" value="<?= htmlspecialchars($search) ?>">
				<select name="filter">
					<option value="">All Levels</option>
					<?php
					foreach (['Beginner', 'Intermediate', 'Advanced'] as $lvl) {
						$selected = ($filter === $lvl) ? 'selected' : '';
						echo '<option value="' . $lvl . '" ' . $selected . '>' . $lvl . '</option>';
					}
					?>
				</select>
				<button type="submit">Search</button>
				<a href="index.php">Reset</a>
			</form>

			<section class="gallery" id="courses">
				<?php 
				if (!$courses) {
					echo '<p> No records found.</p>';
				}
				foreach ($courses as $course) {
					$imgSrc = !empty($course['Image'])
						? (str_starts_with($course['Image'], 'images/') ? htmlspecialchars($course['Image']) : 'uploads/' . rawurlencode($course['Image']))
						: '';
					echo '<article class="course-card">';
					echo '<img src="' . $imgSrc . '" alt="' . htmlspecialchars($course['Title']) . '">';
					echo '<h3>' . htmlspecialchars($course['Title']) . '</h3>';
					echo '<p>' . htmlspecialchars($course['Description'] ?? '') . '</p>';
					echo '<span>' . htmlspecialchars($course['CourseLevel']) . ' | ' . (int) $course['Duration'] . ' weeks </span>';
					echo '<div>';
					echo '<a href="edit.php?id=' . (int) $course['CourseID'] . '">Edit</a> | ';
					echo '<a href="delete.php?id=' . (int) $course['CourseID'] . '">Delete</a>';
					echo '</div>';
					echo '</article>';
				}
				?>
			</section> 

			<div class="pagination" style="margin-top: 1rem;">
				<?php
				for ($i = 1; $i <= $totalPages; $i++) {
					$linkParams = ['page' => $i];
					if ($search !== '') {
						$linkParams['q'] = $search;
					}
					if ($filter !== '') {
						$linkParams['filter'] = $filter;
					}
					$url = 'index.php?' . http_build_query($linkParams);
					echo '<a href="' . htmlspecialchars($url) . '">' . $i . '</a> ';
				}
				?>
			</div>

			<section class="materials-sec" id="materials">
				<h2> Quick Study Materials</h2>
				<p> Download weekly workshops and tutorials as well as the guides prepared from the lecturers:</p>
				<ul class="materials-list"> 
					<?php 
					foreach ($courses as $course) {
						echo '<li>' . htmlspecialchars($course['CourseCode'] . ' ' . $course['Title'] . ' (' . (int) $course['Duration'] . ' weeks)') . '</li>';
					}
					?>    
				</ul> 
				<p>Total study time: <?= $totalWeeks ?> weeks</p> 
			</section>

			<section class="multimedia-sec" id="multimedia">
				<h2> Recorded Lectures and Audios </h2>

				<article class="media-card">
					<h3> Video Tutorial: Responsive Web Layouts</h3>
					<p> Watch this short video to understand basics of responsive web layouting. </p>
					<video controls width="100%"> 
						<source src="media/video/vid.mp4" type="video/mp4">
						Your browser does not support this video. 
					</video>
				</article>

				<article class="media-card">
					<h3> Audio Podcasts: A constructive roadmap</h3>
					<p> Listen to this exclusive road map guide to get clarity for your upcoming semester.</p> 
					<audio controls> 
						<source src="media/audio/podcast.mp3" type="audio/mpeg">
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

	<footer class="footer" id="contact">
		<p> Contact: learninGo@edu.np | 9800000000 </p>
		<p> &copy; 2026 LearninGo. All rights reserved. </p>
	</footer>
</body>
</html>
