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

if (isset($_POST['gopost']) && isset($_POST['id'])) {
    $pid   = $_POST['id'];
    $title = $_POST['title'];
    $desc  = $_POST['desc'];
    $user  = $_SESSION['username'];
    $ed    = 'y';

    $stm = $con->prepare("UPDATE posts SET name=?, description=?, isedited=? WHERE id=? AND poster=?");
    $stm->bind_param("sssis", $title, $desc, $ed, $pid, $user);

    if ($stm->execute()) {
        header("Location: post.php?id=" . $pid);
        exit();
    } else {
        echo "There was a problem updating the post: " . htmlspecialchars($stm->error, ENT_QUOTES, 'UTF-8');
    }
    $stm->close();
}
$con->close();
?>