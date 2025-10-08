<?php
session_start();
include 'config.php';
$page_title = 'Home';

// --- LOGIN & REGISTER HANDLING ---
$login_error = '';
$reg_error = '';

if (isset($_POST['login'])) {
    $username_or_email = trim($_POST['username_or_email']);
    $password = trim($_POST['password']);
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username=? OR email=?");
    $stmt->execute([$username_or_email,$username_or_email]);
    $user = $stmt->fetch();
    if ($user && password_verify($password,$user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        header("Location: index.php");
        exit;
    } else {
        $login_error = "Invalid credentials!";
    }
}

if (isset($_POST['register'])) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $confirm = trim($_POST['confirm_password']);

    if ($password !== $confirm) {
        $reg_error = "Passwords do not match!";
    } else {
        $stmt_check = $pdo->prepare("SELECT * FROM users WHERE username=? OR email=?");
        $stmt_check->execute([$username,$email]);
        if ($stmt_check->rowCount() > 0) {
            $reg_error = "Username or Email already exists!";
        } else {
            $hash = password_hash($password,PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username,email,password) VALUES (?,?,?)");
            $stmt->execute([$username,$email,$hash]);
            $_SESSION['user_id'] = $pdo->lastInsertId();
            header("Location: index.php");
            exit;
        }
    }
}

// --- SHOW LOGIN/REGISTER IF NOT LOGGED IN ---
if (!isset($_SESSION['user_id'])):
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login / Register</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
    <div class="row">
        <div class="col-md-6">
            <h3>Login</h3>
            <?php if($login_error) echo '<div class="alert alert-danger">'.$login_error.'</div>'; ?>
            <form method="POST">
                <div class="mb-3">
                    <label>Username or Email</label>
                    <input type="text" name="username_or_email" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <button name="login" class="btn btn-primary w-100">Login</button>
            </form>
        </div>
        <div class="col-md-6">
            <h3>Register</h3>
            <?php if($reg_error) echo '<div class="alert alert-danger">'.$reg_error.'</div>'; ?>
            <form method="POST">
                <div class="mb-3">
                    <label>Username</label>
                    <input type="text" name="username" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password" class="form-control" required>
                </div>
                <button name="register" class="btn btn-success w-100">Register</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
<?php
exit;
endif;

// --- INCLUDE HEADER AFTER LOGIN ---
include 'header.php';

// --- Handle delete post ---
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_post'])){
    $pid = intval($_POST['delete_post']);
    $pdo->prepare("DELETE FROM posts WHERE id=? AND user_id=?")->execute([$pid, $_SESSION['user_id']]);
    $pdo->prepare("DELETE FROM likes WHERE post_id=?")->execute([$pid]);
    $pdo->prepare("DELETE FROM comments WHERE post_id=?")->execute([$pid]);
    exit;
}
?>

<h2 class="text-center mb-4">Posts Feed</h2>

<?php
$stmt = $pdo->prepare("SELECT p.*, u.username, 
    (SELECT COUNT(*) FROM likes l WHERE l.post_id = p.id) AS like_count,
    (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id) AS comment_count
    FROM posts p 
    JOIN users u ON p.user_id = u.id
    WHERE p.type='post'
    ORDER BY p.created_at DESC");
$stmt->execute();
$posts = $stmt->fetchAll();

if(empty($posts)){
    echo '<p class="text-center">No posts yet. Upload some!</p>';
} else {
    foreach($posts as $post){
        ?>
        <div class="card mb-4 p-3 shadow-sm">
            <div><strong><?php echo htmlspecialchars($post['username']); ?></strong> <small><?php echo $post['created_at']; ?></small></div>

            <!-- Fully responsive image -->
            <img src="<?php echo htmlspecialchars($post['media_path']); ?>" class="img-fluid post-img my-2">

            <p><?php echo htmlspecialchars($post['caption']); ?></p>

            <button class="btn btn-sm btn-outline-primary like-btn" data-id="<?php echo $post['id']; ?>">
                <i class="fas fa-thumbs-up"></i> Likes: <span class="like-count"><?php echo $post['like_count']; ?></span>
            </button>
            <span class="ms-3">Comments: <?php echo $post['comment_count']; ?></span>

            <?php if($_SESSION['user_id'] == $post['user_id']): ?>
                <button class="btn btn-sm btn-danger ms-3 delete-post" data-id="<?php echo $post['id']; ?>">
                    <i class="fas fa-trash"></i> Delete
                </button>
            <?php endif; ?>

            <!-- Comments list -->
            <div class="comments-list mt-2">
                <?php
                $stmt_c = $pdo->prepare("SELECT c.comment, u.username FROM comments c JOIN users u ON c.user_id = u.id WHERE c.post_id=? ORDER BY c.created_at ASC");
                $stmt_c->execute([$post['id']]);
                $comments = $stmt_c->fetchAll();
                foreach($comments as $c){
                    echo '<p><strong>'.htmlspecialchars($c['username']).':</strong> '.htmlspecialchars($c['comment']).'</p>';
                }
                ?>
            </div>

            <!-- Comment form -->
            <form class="comment-form mt-2" data-post="<?php echo $post['id']; ?>">
                <div class="input-group">
                    <input type="text" name="comment" class="form-control" placeholder="Add a comment" required>
                    <button class="btn btn-primary" type="submit">Post</button>
                </div>
            </form>

        </div>




        <?php
    }
}
?>

<script>
document.querySelectorAll('.delete-post').forEach(btn => {
    btn.addEventListener('click', () => {
        if(!confirm('Are you sure you want to delete this post?')) return;
        const postId = btn.dataset.id;

        fetch('', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `delete_post=${postId}`
        }).then(() => {
            btn.closest('.card').remove();
        });
    });
});
</script>

<?php include 'footer.php'; ?>
