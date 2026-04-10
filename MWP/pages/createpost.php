<?php
session_start();
if (!isset($_SESSION['username'])) {
	header("Location:login.php");
	exit();
}
if ($_SESSION['perms'] === 'adm') {
	header("Location:ahome.php");
	exit();
}
$con = new mysqli("localhost", "root", "", "milestone");
$msg = "";
if ($con->connect_error) {
	die("There was a problem connecting to the database: " . $con->connect_error);
}
?>
<html>
<head>
<title>Create Post</title>
</head>
<body>
<form action="postprocess.php" method="POST" enctype="multipart/form-data">
<label for="title">Title:</label>
<input type="text" id="title" name="title"> <br>
<p id = twarn></p> <br>
<label for="desc">Description:</label>
<input type="text" id="desc" name="desc" size="120"> <br> <br>
<label for="password">Picture (Optional):</label>
<input type="file" id="img" name="image" accept="image/jpeg, image/png"> <br>
<p id = iwarn></p> <br>
<input type="submit" name="gopost" id ="gopost" value="Post" disabled>
</form>
<button onclick="location.href='home.php'">Back</button> <br>
<script src="../js/createpost.js"></script>
</body>
</html>