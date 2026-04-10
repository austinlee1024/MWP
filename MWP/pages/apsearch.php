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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['archive_post'])) {
    $pid = $_POST['post_id'];

    $con->begin_transaction();
    try {
        $copyP = $con->prepare("INSERT INTO archivep SELECT * FROM posts WHERE id = ?");
        $copyP->bind_param("i", $pid);
        $copyP->execute();

        $copyC = $con->prepare("INSERT INTO archivec SELECT * FROM comments WHERE postid = ?");
        $copyC->bind_param("i", $pid);
        $copyC->execute();

        $delC = $con->prepare("DELETE FROM comments WHERE postid = ?");
        $delC->bind_param("i", $pid);
        $delC->execute();

        $delP = $con->prepare("DELETE FROM posts WHERE id = ?");
        $delP->bind_param("i", $pid);
        $delP->execute();

        $con->commit();
        echo "<script>alert('Post and associated comments archived');</script>";
    } catch (Exception $e) {
        $con->rollback();
        echo "There was a problem: " . $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['restore_post'])) {
    $pid = $_POST['post_id'];

    $con->begin_transaction();
    try {
        $resP = $con->prepare("INSERT INTO posts SELECT * FROM archivep WHERE id = ?");
        $resP->bind_param("i", $pid);
        $resP->execute();

        $delAP = $con->prepare("DELETE FROM archivep WHERE id = ?");
        $delAP->bind_param("i", $pid);
        $delAP->execute();

        $con->commit();
        echo "<script>alert('Post restored');</script>";
    } catch (Exception $e) {
        $con->rollback();
        echo "There was a problem: " . $e->getMessage();
    }
}
?>
<html>
<head><title>Admin Post Search</title></head>
<body>
<h1>Search & Manage Posts</h1>
<form method="GET">
    <input type="text" name="query" placeholder="Search by name or user" value="<?php echo isset($_GET['query']) ? htmlspecialchars($_GET['query']) : ''; ?>">
    <button type="submit">Search</button>
</form>

<hr>

Posts
<table border="1" width="100%">
    <tr>
        <th>ID</th>
        <th>Post Name</th>
        <th>Poster</th>
        <th>Action</th>
    </tr>
    <?php
    $search = isset($_GET['query']) ? "%".$_GET['query']."%" : "%";
    $stmt = $con->prepare("SELECT id, name, poster FROM posts WHERE name LIKE ? OR poster LIKE ?");
    $stmt->bind_param("ss", $search, $search);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0): ?>
        <tr><td colspan="4" style="text-align:center;">Nothing to see here</td></tr>
    <?php else: 
        while ($post = $result->fetch_assoc()): ?>
            <tr>
                <td><?php echo $post['id']; ?></td>
                <td><?php echo htmlspecialchars($post['name']); ?></td>
                <td><?php echo htmlspecialchars($post['poster']); ?></td>
                <td>
                    <form method="POST" onsubmit="return confirm('Archive this post? This will also archive all comments associated with it.');" style="margin:0;">
                        <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                        <button type="submit" name="archive_post">Archive</button>
                    </form>
                </td>
            </tr>
        <?php endwhile; 
    endif; ?>
</table>

<br>

Archived Posts
<table border="1" width="100%" style="background-color: #f9f9f9;">
    <tr>
        <th>ID</th>
        <th>Post Name</th>
        <th>Poster</th>
        <th>Action</th>
    </tr>
    <?php
    $stmt2 = $con->prepare("SELECT id, name, poster FROM archivep WHERE name LIKE ? OR poster LIKE ?");
    $stmt2->bind_param("ss", $search, $search);
    $stmt2->execute();
    $archived_result = $stmt2->get_result();

    if ($archived_result->num_rows === 0): ?>
        <tr><td colspan="4" style="text-align:center;">Nothing to see here</td></tr>
    <?php else: 
        while ($a_post = $archived_result->fetch_assoc()): ?>
            <tr>
                <td><?php echo $a_post['id']; ?></td>
                <td><?php echo htmlspecialchars($a_post['name']); ?></td>
                <td><?php echo htmlspecialchars($a_post['poster']); ?></td>
                <td>
                    <form method="POST" onsubmit="return confirm('Restore this post');" style="margin:0;">
                        <input type="hidden" name="post_id" value="<?php echo $a_post['id']; ?>">
                        <button type="submit" name="restore_post">Restore</button>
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