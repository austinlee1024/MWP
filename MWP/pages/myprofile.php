<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location:login.php");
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
$_SESSION['last_activity'] = time();
$con = new mysqli("localhost", "root", "", "milestone");
if ($con->connect_error) {
	die("There was a problem connecting to the database: " . htmlspecialchars($con->connect_error, ENT_QUOTES, 'UTF-8'));
}

$stm = $con->prepare("SELECT photoId FROM users WHERE username = ?");
$stm->execute([$_SESSION['username']]);
$res = $stm->get_result();
$user = $res->fetch_assoc();
$pid = "../img/" . $user['photoId'];
?>
<html>
<head>
<title>My Profile</title>
</head>
<body>
<h1><?php echo $_SESSION['username']; ?></h1>
<img src="<?php echo htmlspecialchars($pid); ?>" alt="PFP" style="width:100px; border-radius:50%;"><br>
<button onclick="location.href='changeimage.php'">Change Image</button><br>
<button onclick="location.href='<?php echo ($_SESSION['perms'] === 'admin') ? 'ahome.php' : 'home.php'; ?>'">Back to Home</button>
</body>
</html>