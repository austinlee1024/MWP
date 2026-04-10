<?php
session_start();
if (!isset($_SESSION['username'])) {
	header("Location:login.php");
	exit();
}
if ($_SESSION['perms'] !== 'adm') {
	header("Location:home.php");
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
$lm = "";
if (isset($_POST['log']) && !empty($_POST['table'])) {
    $table = mysqli_real_escape_string($con, $_POST['table']);
    $dir = "../log/";
    
    if (!is_dir($dir)) mkdir($dir, 0777, true);

    $fname = $dir . "log_" . $table . "_" . date("Y-m-d_H-i-s") . ".txt";
    
    $query = mysqli_query($con, "SELECT * FROM `$table` ");
    
    if ($query) {
        $content = "Log of: $table\nAs of: " . date("Y-m-d H:i:s") . "\n";
        $content .= str_repeat("=", 50) . "\n\n";

        $fields = mysqli_fetch_fields($query);
        foreach ($fields as $field) {
            $content .= $field->name . "\t| ";
        }
        $content .= "\n" . str_repeat("-", 50) . "\n";

        while ($row = mysqli_fetch_assoc($query)) {
            foreach ($row as $value) {
                $content .= ($value ?? 'NULL') . "\t| ";
            }
            $content .= "\n";
        }

        if (file_put_contents($fname, $content)) {
			chmod($fname, 0444);
            $lm = "Log of '$table' was saved at: " . $fname;
        } else {
            $lm = "There was a problem, and the log could not be saved.";
        }
    } else {
        $lm = "There was a problem trying to query '$table'.";
    }
}
$tq = mysqli_query($con, "SHOW TABLES");
?>
<html>
<head><title>Admin Home</title></head>
<body>
    <h1>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h1>
    
    <h3>Admin Tools</h3>
    <button onclick="location.href='ausearch.php'">Search Users</button>
	<button onclick="location.href='apsearch.php'">Search Posts</button>
	<button onclick="location.href='acsearch.php'">Search Comments</button>
    <hr>

    <h3>Generate logs</h3>
    <form method="POST">
        <label for="selected_table">Table:</label>
        <select name="table" id="table" required>
            <option value="">Choose Table...</option>
            <?php 
            while ($row = mysqli_fetch_array($tq)) {
                echo "<option value='{$row[0]}'>{$row[0]}</option>";
            }
            ?>
        </select>
        <button type="submit" name="log">Generate</button>
    </form>

    <?php if ($lm): ?>
        <p><?php echo $lm; ?></p>
    <?php endif; ?>

    <hr>
    <form action="logout.php" method="POST">
        <button type="submit">Log Out</button>
    </form>
</body>
</html>