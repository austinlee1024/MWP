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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['archive_user'])) {
    $arc = $_POST['archive_val'];
    $adm = $_SESSION['username']; 

    if ($arc !== $adm) {
        $con->begin_transaction();
        try {
            $copy = $con->prepare("INSERT INTO archiveu SELECT * FROM users WHERE username = ?");
            $copy->bind_param("s", $arc);
            $copy->execute();

            $delete = $con->prepare("DELETE FROM users WHERE username = ?");
            $delete->bind_param("s", $arc);
            $delete->execute();

            $con->commit();
            echo "<script>alert('User archived');</script>";
        } catch (Exception $e) {
            $con->rollback();
            echo "There was a problem: " . $e->getMessage();
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['restore_user'])) {
    $res = $_POST['restore'];

    $con->begin_transaction();
    try {
        $copy = $con->prepare("INSERT INTO users SELECT * FROM archiveu WHERE username = ?");
        $copy->bind_param("s", $res);
        $copy->execute();

        $delete = $con->prepare("DELETE FROM archiveu WHERE username = ?");
        $delete->bind_param("s", $res);
        $delete->execute();

        $con->commit();
        echo "<script>alert('User restored');</script>";
    } catch (Exception $e) {
        $con->rollback();
        echo "There was a problem: " . $e->getMessage();
    }
}
?>
<html>
<head><title>Admin User Search</title></head>
<body>
<h1>Search & Manage Users</h1>
<form method="GET">
    <input type="text" name="query" placeholder="Search users" value="<?php echo isset($_GET['query']) ? htmlspecialchars($_GET['query']) : ''; ?>">
    <button type="submit">Search</button>
</form>

<hr>

<h3>Active Users</h3>
<table border="1">
    <tr>
        <th>Username</th>
        <th>Role</th>
        <th>Action</th>
    </tr>
    <?php
    $search = isset($_GET['query']) ? "%".$_GET['query']."%" : "%";
    $stmt = $con->prepare("SELECT username, perms FROM users WHERE username LIKE ?");
    $stmt->bind_param("s", $search);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0): ?>
        <tr><td colspan="3" style="text-align:center;">Nothing to see here</td></tr>
    <?php else: 
        while ($user = $result->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($user['username']); ?></td>
                <td><?php echo htmlspecialchars($user['perms']); ?></td>
                <td>
                    <?php if ($user['username'] !== $_SESSION['username']): ?>
                        <form method="POST" onsubmit="return confirm('Archive this user?');" style="margin:0;">
                            <input type="hidden" name="archive_val" value="<?php echo htmlspecialchars($user['username']); ?>">
                            <button type="submit" name="archive_user">Archive</button>
                        </form>
                    <?php else: ?>
                        <small><i>(Current Admin)</i></small>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endwhile; 
    endif; ?>
</table>

<br>

<h3>Archived Users</h3>
<table border="1" style="background-color: #f9f9f9;">
    <tr>
        <th>Username</th>
        <th>Role</th>
        <th>Action</th>
    </tr>
    <?php
    $stmt2 = $con->prepare("SELECT username, perms FROM archiveu WHERE username LIKE ?");
    $stmt2->bind_param("s", $search);
    $stmt2->execute();
    $archived_result = $stmt2->get_result();

    if ($archived_result->num_rows === 0): ?>
        <tr><td colspan="3" style="text-align:center;">Nothing to see here</td></tr>
    <?php else: 
        while ($a_user = $archived_result->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($a_user['username']); ?></td>
                <td><?php echo htmlspecialchars($a_user['perms']); ?></td>
                <td>
                    <form method="POST" onsubmit="return confirm('Restore this user?');" style="margin:0;">
                        <input type="hidden" name="restore" value="<?php echo htmlspecialchars($a_user['username']); ?>">
                        <button type="submit" name="restore_user">Restore</button>
                    </form>
                </td>
            </tr>
        <?php endwhile; 
    endif; ?>
</table>

<br>
<button onclick="location.href='ahome.php'">Home</button>
</body>
</html>