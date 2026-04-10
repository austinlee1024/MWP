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

$msg = "";

// ARCHIVE LOGIC
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['archive_comment_action'])) {
    $cid = $_POST['comment_id'];
    $con->begin_transaction();
    try {
        // Columns based on post.php structure: id, postid, comment, poster, date, isedited
        $copy = $con->prepare("INSERT INTO archivec SELECT * FROM comments WHERE id = ?");
        $copy->bind_param("i", $cid);
        $copy->execute();

        $delete = $con->prepare("DELETE FROM comments WHERE id = ?");
        $delete->bind_param("i", $cid);
        $delete->execute();

        $con->commit();
        $status_msg = "Comment archived.";
    } catch (Exception $e) {
        $con->rollback();
        $status_msg = "There was a problem: " . $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['restore_comment_action'])) {
    $cid = $_POST['restore_id'];

    $checkPost = $con->prepare("SELECT postid FROM archivec WHERE id = ?");
    $checkPost->bind_param("i", $cid);
    $checkPost->execute();
    $cData = $checkPost->get_result()->fetch_assoc();

    if ($cData) {
        $pid = $cData['postid'];

        $postExists = $con->prepare("SELECT id FROM posts WHERE id = ?");
        $postExists->bind_param("i", $pid);
        $postExists->execute();
        
        if ($postExists->get_result()->num_rows > 0) {
            $con->begin_transaction();
            try {
                $copy = $con->prepare("INSERT INTO comments SELECT * FROM archivec WHERE id = ?");
                $copy->bind_param("i", $cid);
                $copy->execute();

                $delete = $con->prepare("DELETE FROM archivec WHERE id = ?");
                $delete->bind_param("i", $cid);
                $delete->execute();

                $con->commit();
                $status_msg = "Comment restored.";
            } catch (Exception $e) {
                $con->rollback();
                $msg = "There was a problem: " . $e->getMessage();
            }
        } else {
            $msg = "Could not restore comment as associated post is archived.";
        }
    }
}
?>
<html>
<head>
    <title>Admin Comment Search</title>
    <style>
        .alert { padding: 15px; margin-bottom: 20px; border: 1px solid transparent; border-radius: 4px; }
        .alert-info { color: #31708f; background-color: #d9edf7; border-color: #bce8f1; }
        .alert-danger { color: #a94442; background-color: #f2dede; border-color: #ebccd1; }
    </style>
</head>
<body>
<h1>Search & Manage Comments</h1>

<?php if ($msg): ?>
    <div class="alert <?php echo (strpos($status_msg, 'FAILED') !== false) ? 'alert-danger' : 'alert-info'; ?>">
        <?php echo htmlspecialchars($msg); ?>
    </div>
<?php endif; ?>

<form method="GET">
    <input type="text" name="query" placeholder="Search username or content" style="width:300px;" value="<?php echo isset($_GET['query']) ? htmlspecialchars($_GET['query']) : ''; ?>">
    <button type="submit">Search</button>
</form>

<hr>

<h3>Active Comments</h3>
<table border="1" width="100%">
    <tr>
        <th>ID</th>
        <th>Post ID</th>
        <th>Poster</th>
        <th>Comment</th>
        <th>Action</th>
    </tr>
    <?php
    $search = isset($_GET['query']) ? "%".$_GET['query']."%" : "%";
    // SQL updated to search both comment text and poster username
    $stmt = $con->prepare("SELECT id, postid, poster, comment FROM comments WHERE comment LIKE ? OR poster LIKE ?");
    $stmt->bind_param("ss", $search, $search);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0): ?>
        <tr><td colspan="5" style="text-align:center;">Nothing to see here</td></tr>
    <?php else: 
        while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?php echo $row['id']; ?></td>
                <td><a href="post.php?id=<?php echo $row['postid']; ?>"><?php echo $row['postid']; ?></a></td>
                <td><strong><?php echo htmlspecialchars($row['poster']); ?></strong></td>
                <td><?php echo htmlspecialchars($row['comment']); ?></td>
                <td>
                    <form method="POST" onsubmit="return confirm('Archive this comment?');" style="margin:0;">
                        <input type="hidden" name="comment_id" value="<?php echo $row['id']; ?>">
                        <button type="submit" name="archive_comment_action">Archive</button>
                    </form>
                </td>
            </tr>
        <?php endwhile; 
    endif; ?>
</table>

<br>

<h3>Archived Comments</h3>
<table border="1" width="100%" style="background-color: #f9f9f9;">
    <tr>
        <th>ID</th>
        <th>Post ID</th>
        <th>Poster</th>
        <th>Comment</th>
        <th>Action</th>
    </tr>
    <?php
    // Search applied to archive as well
    $stmt2 = $con->prepare("SELECT id, postid, poster, comment FROM archivec WHERE comment LIKE ? OR poster LIKE ?");
    $stmt2->bind_param("ss", $search, $search);
    $stmt2->execute();
    $archived_result = $stmt2->get_result();

    if ($archived_result->num_rows === 0): ?>
        <tr><td colspan="5" style="text-align:center;">Nothing to see here</td></tr>
    <?php else: 
        while ($a_row = $archived_result->fetch_assoc()): ?>
            <tr>
                <td><?php echo $a_row['id']; ?></td>
                <td><?php echo $a_row['postid']; ?></td>
                <td><strong><?php echo htmlspecialchars($a_row['poster']); ?></strong></td>
                <td><?php echo htmlspecialchars($a_row['comment']); ?></td>
                <td>
                    <form method="POST" style="margin:0;">
                        <input type="hidden" name="restore_id" value="<?php echo $a_row['id']; ?>">
                        <button type="submit" name="restore_comment_action" style="background-color: #e7f3ff;">Restore</button>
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