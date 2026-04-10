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

   if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
    $tmp = $_FILES['image']['tmp_name'];
    $fn = $_FILES['image']['name'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mtype = $finfo->file($tmp);
    $mcheck = ['image/jpeg', 'image/png'];
    $check = getimagesize($tmp);

    if (in_array($mtype, $mcheck) && $check !== false) {
        $fex = ($mtype === 'image/jpeg') ? 'jpg' : 'png';
        $nphon = time() . '_' . bin2hex(random_bytes(4)) . '.' . $fex;
        $dir = '../img/';
        $dest = $dir . $nphon;

        if (move_uploaded_file($tmp, $dest)) {
            $pho = $nphon;
            $username = $_SESSION['username'];
            $stm = $con->prepare("UPDATE users SET photoId = ? WHERE username = ?");
            $stm->bind_param("ss", $pho, $username);
            if ($stm->execute()) {
                header("Location: myprofile.php");
                exit();
            } else {
                echo "There was a problem: " . htmlspecialchars($stm->error, ENT_QUOTES, 'UTF-8');
            }
            $stm->close();
        }
    } else {
        header("Location: changeimage.php?error=invalidfile");
        exit();
    }
}
$con->close();
?>
<html>
<head>
<title>Change Image</title>
</head>
<body>
<?php 
if (isset($_GET['error'])) {
    $error = $_GET['error'];
    echo '<p class="error-msg">';
	if ($error == 'invalidfile') {
        echo 'This file does not seem to be an image. Try another one.';
    }
    echo '</p>';
} 
?>
<form action="" method="POST" enctype="multipart/form-data">
<label for="password">Profile Picture:</label>
<input type="file" id="img" name="image" accept="image/jpeg, image/png"><br>
<p id = iwarn></p> <br>
<input type="submit" name="chge" id="chge" value="Change Image">
</form>
<button onclick="location.href='restoredefaultpfp.php'">Revert to Default</button><br><br>
<button onclick="location.href='myprofile.php'">Back</button>
<script src="../js/changeimage.js"></script>
</body>
</html>