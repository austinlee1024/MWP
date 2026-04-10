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
if (isset($_SESSION['last_activity'])) {
    $elapsed_time = time() - $_SESSION['last_activity'];

    if ($elapsed_time > 900) {
        session_unset();
        session_destroy();
        header("Location:login.php?error=timeout");
        exit;
    }
}
$con = new mysqli("localhost", "root", "", "milestone");
if ($con->connect_error) {
	die("There was a problem connecting to the database: " . $con->connect_error);
}

if (!isset($_GET['id'])) {
    header("Location:home.php");
    exit();
}

$post_id = $_GET['id'];
$stm = $con->prepare("SELECT poster FROM posts WHERE id = ?");
$stm->bind_param("i", $post_id);
$stm->execute();
$res = $stm->get_result();
if ($res->num_rows === 0) {
    header("Location:home.php");
    exit();
}

$post = $res->fetch_assoc();
if ($post['poster'] !== $_SESSION['username']) {
    header("Location:viewpost.php?id=" . $post_id); 
    exit();
}

$msg = "";
?>
<html>
<head>
<title>Edit Post</title>
</head>
<body>
<form action="editpostprocess.php" method="POST" enctype="multipart/form-data">
<input type="hidden" name="id" value="<?php echo htmlspecialchars($post_id); ?>">
<label for="title">Title:</label>
<input type="text" id="title" name="title"> <br>
<p id = twarn></p> <br>
<label for="desc">Description:</label>
<input type="text" id="desc" name="desc" size="120">
<input type="submit" name="gopost" id ="gopost" value="Post" disabled>
</form>
<button onclick="location.href='home.php'">Back</button> <br>
<script src="../js/editpost.js"></script>
</body>
</html>