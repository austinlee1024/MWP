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
$msg = "";
if ($con->connect_error) {
	die("There was a problem connecting to the database: " . $con->connect_error);
}

$pid = $_GET['id'];
$current_user = $_SESSION['username'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['archive_post'])) {
    $checkPost = $con->prepare("SELECT * FROM posts WHERE id = ? AND poster = ?");
    $checkPost->bind_param("is", $pid, $current_user);
    $checkPost->execute();
    $postData = $checkPost->get_result()->fetch_assoc();

    if ($postData) {
        $arcP = $con->prepare("INSERT INTO archivep (id, name, description, image, poster, date, isedited, timestamp) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $arcP->bind_param("issssssi", $postData['id'], $postData['name'], $postData['description'], $postData['image'], $postData['poster'], $postData['date'], $postData['isedited'], $postData['timestamp']);
        $arcP->execute();

        $arcC = $con->prepare("INSERT INTO archivec (id, postid, comment, poster, date, isedited, timestamp) SELECT id, postid, comment, poster, date, isedited, timestamp FROM comments WHERE postid = ?");
        $arcC->bind_param("i", $pid);
        $arcC->execute();

        $delC = $con->prepare("DELETE FROM comments WHERE postid = ?");
        $delC->bind_param("i", $pid);
        $delC->execute();

        $delP = $con->prepare("DELETE FROM posts WHERE id = ?");
        $delP->bind_param("i", $pid);
        $delP->execute();

        header("Location: home.php");
        exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pcomment'])) {
    $ncom = trim($_POST['comment']);
    $date = date("F j, Y");
	$ts = time();
    if (!empty($ncom)) {
        $ins = $con->prepare("INSERT INTO comments (postid, comment, poster, date, timestamp, isedited) VALUES (?, ?, ?, ?, ?, 'n')");
        $ins->bind_param("isssi", $pid, $ncom, $current_user, $date, $ts);
        $ins->execute();
        header("Location: post.php?id=" . $pid);
        exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_comment'])) {
    $cid = $_POST['comment_id'];
    $updated_text = trim($_POST['comment_text']);
    $upd = $con->prepare("UPDATE comments SET comment = ?, isedited = 'y' WHERE id = ? AND poster = ?");
    $upd->bind_param("sis", $updated_text, $cid, $current_user);
    $upd->execute();
    header("Location: post.php?id=" . $pid);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['archive_comment'])) {
    $cid = $_POST['comment_id'];
    $selC = $con->prepare("SELECT * FROM comments WHERE id = ? AND poster = ?");
    $selC->bind_param("is", $cid, $current_user);
    $selC->execute();
    $resC = $selC->get_result();
    
    if ($row = $resC->fetch_assoc()) {
        $archC = $con->prepare("INSERT INTO archivec (id, postid, comment, poster, date, isedited) VALUES (?, ?, ?, ?, ?, ?)");
        $archC->bind_param("iissss", $row['id'], $row['postid'], $row['comment'], $row['poster'], $row['date'], $row['isedited']);
        $archC->execute();

        $delC = $con->prepare("DELETE FROM comments WHERE id = ?");
        $delC->bind_param("i", $cid);
        $delC->execute();
    }
    header("Location: post.php?id=" . $pid);
    exit();
}

$stm = $con->prepare("SELECT posts.name, posts.description, posts.image, posts.poster, posts.date, posts.isedited, users.photoId FROM posts LEFT JOIN users ON posts.poster = users.username WHERE posts.id = ?");
$stm->bind_param("i", $pid);
$stm->execute();
$post = $stm->get_result()->fetch_assoc();

if (!$post) { die("Post not found."); }

$stc = $con->prepare("SELECT comments.id, comments.comment, comments.poster, comments.date, comments.isedited, users.photoId FROM comments LEFT JOIN users ON comments.poster = users.username WHERE comments.postid = ? ORDER BY id ASC");
$stc->bind_param("i", $pid);
$stc->execute();
$com = $stc->get_result();
?>
<html>
<head>
    <title><?php echo htmlspecialchars($post['name']); ?></title>
    <style>
        .pfp { width: 50px; height: 50px; border-radius: 50%; vertical-align: middle; }
        .meta { font-style: italic; color: #555; }
        .edit-form-container { display: none; margin-top: 10px; }
    </style>
    <script>
        function toggleEdit(id) {
            var form = document.getElementById('edit-container-' + id);
            var text = document.getElementById('comment-body-' + id);
            form.style.display = (form.style.display === 'none' || form.style.display === '') ? 'block' : 'none';
            text.style.display = (text.style.display === 'none') ? 'block' : 'none';
        }
    </script>
</head>
<body>
    <article class="pst">
        <h1><?php echo htmlspecialchars($post['name']); ?></h1>
        
        <p class="meta">
            <?php if (!empty($post['photoId'])): ?>
                <img src="../img/<?php echo $post['photoId']; ?>" class="pfp" alt="PFP">
            <?php endif; ?>
            By <?php echo !empty($post['photoId']) ? htmlspecialchars($post['poster']) : "[deleted_user]"; ?> on <?php echo $post['date']; ?>
        </p>

        <?php if (!empty($post['image'])): ?>
            <img src="../img/<?php echo $post['image']; ?>" alt="Post Image" style="max-width: 500px;">
        <?php endif; ?>

        <div class="desc">
            <?php echo nl2br(htmlspecialchars($post['description'])); ?>
        </div>

        <?php if ($post['poster'] === $current_user): ?>
            <div class="owner-controls" style="margin-top:10px;">
                <button onclick="location.href='editpost.php?id=<?php echo $pid; ?>'">Edit</button>
                <form method="POST" style="display:inline;" onsubmit="return confirm('You are about to delete this post. Are you sure?');">
                    <button type="submit" name="archive_post" style="color: red;">Delete</button>
                </form>
            </div>
        <?php endif; ?>
    </article>

    <hr>
    <button onclick="location.href='home.php'">Back to Home</button> 

    <div class="add-comment-section" style="margin-top: 20px; padding: 15px; background: #f9f9f9; border-radius: 8px;">
        <h3>Make a Comment</h3>
        <form method="POST">
            <textarea name="comment" style="width: 100%; height: 80px;" placeholder="Your Comment Here" required></textarea><br>
            <button type="submit" name="pcomment">Post Comment</button>
        </form>
    </div>
    
    <h2>Comments</h2>
	<div class="comments">
    <?php if ($com->num_rows > 0): ?>
        <?php while ($comment = $com->fetch_assoc()): ?>
            <div style="border-bottom: 1px solid #ccc; margin-bottom: 10px; padding: 10px;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <img src="../img/<?php echo $comment['photoId'] ?: 'default.jpg'; ?>" style="width: 30px; height: 30px; border-radius: 50%;" alt="PFP">
					<strong><?php echo htmlspecialchars($comment['poster'] ?: "[deleted]"); ?></strong>
                    <small style="color: gray;"><?php echo $comment['date']; ?></small>
                </div>

                <div id="comment-body-<?php echo $comment['id']; ?>">
                    <p style="margin-top: 5px;"><?php echo nl2br(htmlspecialchars($comment['comment'])); ?></p>
                    <?php if ($comment['isedited'] === 'y'): ?>
                        <small style="color:gray;">(edited)</small>
                    <?php endif; ?>
                </div>

                <?php if ($comment['poster'] === $current_user): ?>
                    <div id="edit-container-<?php echo $comment['id']; ?>" class="edit-form-container">
                        <form method="POST">
                            <input type="hidden" name="comment_id" value="<?php echo $comment['id']; ?>">
                            <textarea name="comment_text" style="width:100%;"><?php echo htmlspecialchars($comment['comment']); ?></textarea><br>
                            <button type="submit" name="edit_comment">Save Changes</button>
                            <button type="button" onclick="toggleEdit(<?php echo $comment['id']; ?>)">Cancel</button>
                        </form>
                    </div>

                    <div style="margin-top: 5px;">
                        <button onclick="toggleEdit(<?php echo $comment['id']; ?>)">Edit</button>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('You are about to delete this comment. Are you sure?');">
                            <input type="hidden" name="comment_id" value="<?php echo $comment['id']; ?>">
                            <button type="submit" name="archive_comment" style="color: red; background:none; border:none; cursor:pointer; text-decoration:underline;">Delete</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p>Nothing to see here...</p>
    <?php endif; ?>
</div>
</body>
</html>