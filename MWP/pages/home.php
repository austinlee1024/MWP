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
$_SESSION['last_activity'] = time();
$con = new mysqli("localhost", "root", "", "milestone");
$msg = "";
if ($con->connect_error) {
	die("There was a problem connecting to the database: " . $con->connect_error);
}

$sql = "SELECT id, date, description, name, poster FROM posts";
$result = $con->query($sql);
?>
<html>
<head>
<title>Home</title>
</head>
<body>
<div style='display:flex; justify-content:space-between; align-items:center;'>
    <h1>Welcome, <?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?>!</h1>
    <div>
        <button onclick="location.href='createpost.php'">New Post</button><br>
        <button onclick="location.href='myprofile.php'">My Profile</button>
        <form action="logout.php" method="POST">
            <button type="submit">Log Out</button>
        </form>
    </div>
</div>
<h2>Today's top posts</h2>
<div class="feed-container">
    <?php if ($result->num_rows > 0): ?>
        <?php while($row = $result->fetch_assoc()): ?>
            
            <a href="post.php?id=<?php echo $row['id']; ?>" class="post-card">
                <div class="post-header">
                    <strong><?php echo htmlspecialchars($row['poster']); ?></strong>
                    <span class="date"><?php echo htmlspecialchars($row['date']); ?></span>
                </div>
                <div class="post-content">
                    <p><?php echo htmlspecialchars($row['description']); ?></p>
                </div>
            </a>

        <?php endwhile; ?>
    <?php else: ?>
        <h4>Nothing to see here...</h4>
    <?php endif; ?>
</div>
</body>
</html>