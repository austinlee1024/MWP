<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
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

if (isset($_POST['gopost'])) {
    $title = $_POST['title'];
    $desc = $_POST['desc'];
    $user = $_SESSION['username'];
    $img = null;
	$us = time();
    $ds = date("F j, Y");
	$ed = 'n';

    if (!empty($_FILES['image']['name'])) {
        $img = time() . '_' . $_FILES['image']['name'];
        $target = "../img/" . $img;
        move_uploaded_file($_FILES['image']['tmp_name'], $target);
    }
	
    $stm = $con->prepare("INSERT INTO posts (name, description, image, poster, date, timestamp, isedited) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stm->bind_param("sssssis", $title, $desc, $img, $user, $ds, $us, $ed);

    if ($stm->execute()) {
        $pid = $con->insert_id;
        header("Location: post.php?id=" . $pid);
        exit();
    } else {
        echo "There was a problem: " . htmlspecialchars($stm->error, ENT_QUOTES, 'UTF-8');
    }
    $stm->close();
}
$con->close();
?>