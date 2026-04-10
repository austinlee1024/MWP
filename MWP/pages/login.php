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
$msg = "";
if ($con->connect_error) {
	die("There was a problem connecting to the database: " . $con->connect_error);
}
if (isset($_POST['log'])) {
    $email = $_POST['email'];
    $pass = $_POST['password'];
    $ip = $_SERVER['REMOTE_ADDR'];
    $stmp = $con->prepare("SELECT count(*) as total FROM log WHERE ip = ? AND status = 'f' AND timestamp > UTC_TIMESTAMP() - INTERVAL 30 SECOND;");
    $stmp->bind_param("s", $ip);
    $stmp->execute();
    $att = $stmp->get_result()->fetch_assoc()['total'];

    if ($att >= 3) {
        $_SESSION['error'] = "Please wait a while before attempting to log in again";
        header("Location: login.php");
        exit();
    }

    $stm = $con->prepare("SELECT username, email, password, perms FROM users WHERE email = ?");
    $stm->bind_param("s", $email);
    $stm->execute();
    $res = $stm->get_result();
    
    if ($res->num_rows === 1) {
        $row = $res->fetch_assoc();
        if (password_verify($pass, $row['password'])) {
            
            $logs = $con->prepare("INSERT INTO log (ip, timestamp, status) VALUES (?, UTC_TIMESTAMP(3), 's')");
            $logs->bind_param("s", $ip);
            $logs->execute();

            $_SESSION['username'] = $row['username'];
            $_SESSION['email'] = $row['email'];
            $_SESSION['perms'] = $row['perms'];
            $_SESSION['last_activity'] = time();
            
            header("Location: " . ($row['perms'] == 'adm' ? "ahome.php" : "home.php"));
            exit();
        }
    }

    $logf = $con->prepare("INSERT INTO log (ip, timestamp, status) VALUES (?, UTC_TIMESTAMP(3), 'f')");
    $logf->bind_param("s", $ip);
    $logf->execute();

    $_SESSION['error'] = "The username or password is incorrect.";
    header("Location: login.php");
    exit();
}
if (isset($_GET['error']) && $_GET['error'] == 'timeout') {
    echo '<p>You have been logged out due to inactivity. Please log in again.</p>';
}
$con->close();
?>
<html>
<head>
<title>Log In</title>
</head>
<body>
<form method="POST">
<label for="email">Email:</label>
<input type="text" id="email" name="email"> <br>
<label for="password">Password:</label>
<input type="password" id="password" name="password"> <br>
<input type="submit" name="log" id = "log" value="Log In">
</form>
<p>No account?</p>
<button onclick="location.href='signup.php'">Sign Up</button> <br>
<?php 
if (isset($_SESSION['error'])) {
	echo '<p>' . $_SESSION['error'] . '</p>';
	unset($_SESSION['error']);
}
?>
</body>
</html>