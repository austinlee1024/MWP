<?php
ini_set('session.cookie_lifetime', 60 * 60 * 24 * 30);
ini_set('session.gc_maxlifetime', 60 * 60 * 24 * 30);
session_start();
if (isset($_SESSION['username'])) {
    if ($_SESSION['perms'] == 'adm') {
		header("Location: ahome.php");
	} else {
		header("Location: home.php");
	}
    exit();
}
$con = new mysqli("localhost", "root", "", "milestone");
if ($con->connect_error) {
	die("There was a problem connecting to the database: " . htmlspecialchars($con->connect_error, ENT_QUOTES, 'UTF-8'));
}
if (isset($_POST['sgn'])) {
    $email = $_POST['email'];
	$user = $_POST['username'];
    $pass = password_hash($_POST['password'], PASSWORD_BCRYPT);
	$pho = "default.jpg";
    $perm = "usr";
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
        }
    } else {
        header("Location: signup.php?error=invalidfile");
        exit();
    }
	}
	
    $stm = $con->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
    $stm->bind_param("ss", $user, $email);
    $stm->execute();
    $result = $stm->get_result();

    if ($result->num_rows > 0) {
        header("Location: signup.php?error=taken");
        exit();
    } else {
        $insert = $con->prepare("INSERT INTO users (username, email, password, photoId, perms) VALUES (?, ?, ?, ?, ?)");
        $insert->bind_param("sssss", $user, $email, $pass, $pho, $perm);

        if ($insert->execute()) {
            header("Location: login.php?success=ok");
            exit();
        } else {
            echo "There was a problem: " . htmlspecialchars($con->error, ENT_QUOTES, 'UTF-8');
        }
    }
    $stm->close();
}
$con->close();
?>
<html>
<head>
<title>Sign Up</title>
</head>
<body>
<?php 
if (isset($_GET['error'])) {
    $error = $_GET['error'];
    echo '<p class="error-msg">';
    
    if ($error == 'taken') {
        echo 'Sorry, the username or email has been taken. Please try a different one.';
    } elseif ($error == 'invalidfile') {
        echo 'This file does not seem to be an image. Try another one.';
    }
    echo '</p>';
} 
?>
<form action="" method="POST" enctype="multipart/form-data">
<label for="email">Email:</label>
<input type="text" id="email" name="email"> <br>
<p id = ewarn></p> <br>
<label for="username">Username:</label>
<input type="text" id="username" name="username"> <br>
<p id = uwarn></p> <br>
<label for="password">Password:</label>
<input type="password" id="password" name="password"> <br>
<p id = pwarn></p> <br>
<label for="password">Retype Password:</label>
<input type="password" id="passtwo" name="passtwo"> <br>
<p id = ptarn></p> <br>
<label for="password">Profile Picture (Optional):</label>
<input type="file" id="img" name="image" accept="image/jpeg, image/png"> <br>
<p id = iwarn></p> <br>
<input type="submit" name="sgn" id="sgn" value="Sign Up" disabled>
</form>
<p>Already have an account?</p>
<button onclick="location.href='login.php'">Log In</button>
<script src="../js/signup.js"></script>
</body>
</html>