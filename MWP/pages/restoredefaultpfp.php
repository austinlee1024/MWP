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
$pho = 'default.jpg';
$username = $_SESSION['username'];
$stm = $con->prepare("UPDATE users SET photoId = ? WHERE username = ?");
$stm->bind_param("ss", $pho, $username);
$stm->execute();
header("Location: myprofile.php");
exit();
?>