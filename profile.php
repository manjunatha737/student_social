<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include 'config.php';
$page_title = 'Profile';
include 'header.php';

$user_id = $_SESSION['user_id'];

// --- Handle AJAX Likes ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['like_post_id'])) {
    $post_id = intval($_POST['like_post_id']);
    $stmt_check = $pdo->prepare("SELECT * FROM likes WHERE user_id=? AND post_id=?");
    $stmt_check->execute([$user_id,$post_id]);
    if ($stmt_check->rowCount() == 0) {
        $stmt_like = $pdo->prepare("INSERT INTO likes (user_id, post_id) VALUES (?,?)");
        $stmt_like->execute([$user_id,$post_id]);
    } else {
        $stmt_unlike = $pdo->prepare("DELETE FROM likes WHERE user_id=? AND post_id=?");
        $stmt_unlike->execute([$user_id,$post_id]);
    }
    exit; // important! do not output anything
}

// --- Handle AJAX Comments ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment_post_id'])) {
    $post_id = intval($_POST['comment_post_id']);
    $comment = trim($_POST['comment']);
    if ($comment !== '') {
        $stmt_comment = $pdo->prepare("INSERT INTO comments (user_id, post_id, comment) VALUES (?,?,?)");
        $stmt_comment->execute([$user_id,$post_id,$comment]);
    }
    exit;
}

// --- Fetch user info ---
$stmt_user = $pdo->prepare("SELECT username, bio, profile_pic, slogan FROM users WHERE id=?");
$stmt_user->execute([$user_id]);
$user = $stmt_user->fetch();

// --- Followers / Following counts ---
$stmt_followers = $pdo->prepare("SELECT COUNT(*) FROM followers WHERE followee_id=?");
$stmt_followers->execute([$user_id]);
$followers_count = $stmt_followers->fetchColumn();

$stmt_following = $pdo->prepare("SELECT COUNT(*) FROM followers WHERE follower_id=?");
$stmt_following->execute([$user_id]);
$following_count = $stmt_following->fetchColumn();

// --- Handle profile update ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $username = trim($_POST['username']);
    $bio = trim($_POST['bio']);
    $slogan = trim($_POST['slogan']);
    $profile_pic = $user['profile_pic'];

    if (!empty($_FILES['profile_pic']['name'])) {
        $target_dir = "uploads/profile_pics/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        $filename = time() . "_" . basename($_FILES["profile_pic"]["name"]);
        $target_file = $target_dir . $filename;
        if (move_uploaded_file($_FILES["profile_pic"]["tmp_name"], $target_file)) $profile_pic = $target_file;
    }

    $update = $pdo->prepare("UPDATE users SET username=?, bio=?, slogan=?, profile_pic=? WHERE id=?");
    $update->execute([$username,$bio,$slogan,$profile_pic,$user_id]);
    header("Location: profile.php");
    exit;
}

// --- Fetch posts & reels ---
$stmt_posts = $pdo->prepare("SELECT * FROM posts WHERE user_id=? AND type='post' ORDER BY posts.created_at DESC");
$stmt_posts->execute([$user_id]);
$posts = $stmt_posts->fetchAll();

$stmt_reels = $pdo->prepare("SELECT * FROM posts WHERE user_id=? AND type='reel' ORDER BY posts.created_at DESC");
$stmt_reels->execute([$user_id]);
$reels = $stmt_reels->fetchAll();
?>

<style>
body{font-family:'Poppins',sans-serif;margin:0;padding:0;background:#fafafa;transition:0.3s;}
body.dark-mode{background:#121212;color:#ddd;}
.container{max-width:900px;margin:30px auto;text-align:center;}
.profile-pic{width:140px;height:140px;border-radius:50%;object-fit:cover;border:3px solid #ff3366;transition:0.3s;}
.profile-username{font-size:1.8rem;font-weight:bold;margin-top:10px;}
.profile-bio{color:#666;margin:5px 0;}
.profile-slogan{font-style:italic;color:#999;}
.follow-bar{margin:10px 0;font-size:0.95rem;}
.edit-btn{background:none;border:none;color:#007bff;cursor:pointer;font-size:0.9rem;}
.grid-container{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:10px;margin-top:25px;}
.grid-container img,.grid-container video{width:100%;height:200px;object-fit:cover;border-radius:10px;transition:0.3s;}
.grid-container img:hover,.grid-container video:hover{transform:scale(1.05);box-shadow:0 4px 15px rgba(0,0,0,0.3);}
.edit-form{background:#fff;border-radius:10px;padding:20px;max-width:500px;margin:20px auto;box-shadow:0 3px 10px rgba(0,0,0,0.1);}
.hidden{display:none;}
.dark-mode .edit-form{background:#1e1e1e;}
.dark-mode input,.dark-mode textarea,.dark-mode select{background:#2a2a2a;color:#ddd;border:1px solid #444;}
.tab-buttons button{margin:5px;}
.like-btn{background:none;border:none;color:#ff3366;cursor:pointer;font-size:0.9rem;}
.like-btn.liked{color:#e60000;}
.comment-list{text-align:left;margin-top:5px;font-size:0.9rem;}
.comment-form input{width:70%;display:inline-block;padding:5px;}
.comment-form button{padding:5px;}
@media(max-width:600px){.profile-pic{width:100px;height:100px;}.grid-container{grid-template-columns:repeat(auto-fill,minmax(140px,1fr));}}
</style>

<div class="container">
    <button onclick="toggleDarkMode()" style="float:right;margin:10px;padding:5px 10px;">🌓 Dark Mode</button>
    <img src="<?php echo htmlspecialchars($user['profile_pic'] ?: 'default-profile.png'); ?>" class="profile-pic">
    <div class="profile-username"><?php echo htmlspecialchars($user['username']); ?></div>
    <div class="follow-bar">
        <span><strong><?php echo $followers_count; ?></strong> Followers</span> | 
        <span><strong><?php echo $following_count; ?></strong> Following</span>
    </div>
    <?php if(!empty($user['bio'])):?><div class="profile-bio"><?php echo htmlspecialchars($user['bio']); ?></div><?php endif;?>
    <?php if(!empty($user['slogan'])):?><div class="profile-slogan">"<?php echo htmlspecialchars($user['slogan']); ?>"</div><?php endif;?>
    <button class="edit-btn" onclick="toggleEdit()">✏ Edit Profile</button>
</div>

<div id="editForm" class="edit-form hidden">
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="update_profile" value="1">
        <div class="mb-3 text-center">
            <img id="preview" src="<?php echo htmlspecialchars($user['profile_pic'] ?: 'default-profile.png'); ?>" style="width:100px;height:100px;border-radius:50%;object-fit:cover;margin-bottom:10px;border:2px solid #ddd;">
            <input type="file" name="profile_pic" accept="image/*" class="form-control mt-2" onchange="previewImage(event)">
        </div>
        <div class="mb-3"><label>Username</label><input type="text" name="username" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" required></div>
        <div class="mb-3"><label>Bio</label><textarea name="bio" class="form-control" rows="3"><?php echo htmlspecialchars($user['bio']); ?></textarea></div>
        <div class="mb-3"><label>Slogan (optional)</label><input type="text" name="slogan" class="form-control" value="<?php echo htmlspecialchars($user['slogan']); ?>"></div>
        <button type="submit" class="btn btn-primary w-100">Save Changes</button>
    </form>
</div>

<hr>

<div class="tab-buttons text-center mt-4">
    <button class="btn btn-outline-primary active" data-tab="posts">Posts</button>
    <button class="btn btn-outline-primary" data-tab="reels">Reels</button>
</div>

<!-- Posts -->
<div id="posts" class="grid-container mt-3">
<?php if(empty($posts)) echo '<p class="text-center">No posts yet.</p>'; 
else foreach($posts as $post): ?>
<div>
    <img src="<?php echo htmlspecialchars($post['media_path']); ?>">
    <?php
        $stmt_likecount = $pdo->prepare("SELECT COUNT(*) FROM likes WHERE post_id=?");
        $stmt_likecount->execute([$post['id']]);
        $like_count = $stmt_likecount->fetchColumn();

        // Check if current user liked this post
        $stmt_user_like = $pdo->prepare("SELECT * FROM likes WHERE post_id=? AND user_id=?");
        $stmt_user_like->execute([$post['id'], $user_id]);
        $liked = $stmt_user_like->rowCount() > 0;

        $stmt_comments = $pdo->prepare("SELECT c.comment,u.username FROM comments c JOIN users u ON c.user_id=u.id WHERE post_id=? ORDER BY c.created_at ASC"); 
        $stmt_comments->execute([$post['id']]); 
        $comments = $stmt_comments->fetchAll();
    ?>
    <button class="like-btn <?php echo $liked?'liked':'';?>" onclick="toggleLike(<?php echo $post['id'];?>,this)">❤ <span class="like-count"><?php echo $like_count;?></span></button>
    <div class="comment-list"><?php foreach($comments as $c) echo '<p><strong>'.htmlspecialchars($c['username']).':</strong> '.htmlspecialchars($c['comment']).'</p>'; ?></div>
    <form class="comment-form" onsubmit="postComment(event,<?php echo $post['id'];?>)">
        <input type="text" name="comment" placeholder="Add a comment" required>
        <button type="submit">Post</button>
    </form>
</div>
<?php endforeach; ?>
</div>

<!-- Reels -->
<div id="reels" class="grid-container mt-3" style="display:none;">
<?php if(empty($reels)) echo '<p class="text-center">No reels yet.</p>'; 
else foreach($reels as $reel): ?>
<div>
    <video src="<?php echo htmlspecialchars($reel['media_path']); ?>" controls></video>
    <?php
        $stmt_likecount = $pdo->prepare("SELECT COUNT(*) FROM likes WHERE post_id=?");
        $stmt_likecount->execute([$reel['id']]);
        $like_count = $stmt_likecount->fetchColumn();

        $stmt_user_like = $pdo->prepare("SELECT * FROM likes WHERE post_id=? AND user_id=?");
        $stmt_user_like->execute([$reel['id'], $user_id]);
        $liked = $stmt_user_like->rowCount() > 0;

        $stmt_comments = $pdo->prepare("SELECT c.comment,u.username FROM comments c JOIN users u ON c.user_id=u.id WHERE post_id=? ORDER BY c.created_at ASC"); 
        $stmt_comments->execute([$reel['id']]); 
        $comments = $stmt_comments->fetchAll();
    ?>
    <button class="like-btn <?php echo $liked?'liked':'';?>" onclick="toggleLike(<?php echo $reel['id'];?>,this)">❤ <span class="like-count"><?php echo $like_count;?></span></button>
    <div class="comment-list"><?php foreach($comments as $c) echo '<p><strong>'.htmlspecialchars($c['username']).':</strong> '.htmlspecialchars($c['comment']).'</p>'; ?></div>
    <form class="comment-form" onsubmit="postComment(event,<?php echo $reel['id'];?>)">
        <input type="text" name="comment" placeholder="Add a comment" required>
        <button type="submit">Post</button>
    </form>
</div>
<?php endforeach; ?>
</div>

<script>
function toggleEdit(){document.getElementById('editForm').classList.toggle('hidden');}
function previewImage(event){const reader=new FileReader();reader.onload=function(){document.getElementById('preview').src=reader.result;};reader.readAsDataURL(event.target.files[0]);}
const buttons=document.querySelectorAll('.tab-buttons button');
buttons.forEach(btn=>btn.addEventListener('click',()=>{buttons.forEach(b=>b.classList.remove('active'));btn.classList.add('active');document.querySelectorAll('.grid-container').forEach(section=>section.style.display=section.id===btn.dataset.tab?'grid':'none');}));
function toggleDarkMode(){document.body.classList.toggle('dark-mode');}

// AJAX Likes
function toggleLike(postId,btn){
    fetch('profile.php',{
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:'like_post_id='+postId
    }).then(()=>{
        let countSpan = btn.querySelector('.like-count');
        let current = parseInt(countSpan.textContent);
        if(btn.classList.contains('liked')){ // unlike
            countSpan.textContent = current - 1;
            btn.classList.remove('liked');
        } else { // like
            countSpan.textContent = current + 1;
            btn.classList.add('liked');
        }
    });
}

// AJAX Comments
function postComment(e,postId){
    e.preventDefault();
    let form=e.target; 
    let comment=form.querySelector('input[name="comment"]').value;
    if(comment==='') return;
    fetch('profile.php',{
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:'comment_post_id='+postId+'&comment='+encodeURIComponent(comment)
    }).then(()=>{
        let list=form.previousElementSibling; 
        let p=document.createElement('p'); 
        p.innerHTML='<strong>You:</strong> '+comment; 
        list.appendChild(p); 
        form.reset(); 
    });
}
</script>

<?php include 'footer.php'; ?>