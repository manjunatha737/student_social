<?php
include 'config.php';
$page_title = 'Reels';
include 'header.php';
?>

<div class="container my-5">
    <h2 class="text-center mb-5 display-6">Reels</h2>

    <div class="row justify-content-center g-4">
        <?php
        $stmt = $pdo->prepare("SELECT p.*, u.username,
            (SELECT COUNT(*) FROM likes l WHERE l.post_id = p.id) AS like_count,
            (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id) AS comment_count
            FROM posts p 
            JOIN users u ON p.user_id = u.id
            WHERE p.type='reel'
            ORDER BY p.created_at DESC");
        $stmt->execute();
        $reels = $stmt->fetchAll();

        if (empty($reels)) {
            echo '<p class="text-center">No reels yet. Upload some!</p>';
        } else {
            foreach ($reels as $reel) {
                ?>
                <div class="col-md-5 col-lg-4" id="reel-<?php echo $reel['id']; ?>">
                    <div class="card reel-card shadow-sm">
                        <!-- Header -->
                        <div class="card-header bg-white d-flex justify-content-between align-items-center border-0 py-2">
                            <span class="fw-bold text-dark">@<?php echo htmlspecialchars($reel['username']); ?></span>
                            <div>
                                <small class="text-muted"><?php echo date('d M', strtotime($reel['created_at'])); ?></small>
                                <?php if($reel['user_id'] == $_SESSION['user_id']): ?>
                                    <button class="btn btn-sm btn-danger delete-reel" data-id="<?php echo $reel['id']; ?>">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Reel Video -->
                        <div class="video-container">
                            <video class="reel-video" controls playsinline preload="metadata">
                                <source src="<?php echo htmlspecialchars($reel['media_path']); ?>" type="video/mp4">
                            </video>
                        </div>

                        <!-- Caption & Buttons -->
                        <div class="card-body p-3">
                            <p class="mb-2 small"><?php echo htmlspecialchars($reel['caption']); ?></p>

                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <button class="btn btn-sm btn-outline-primary like-btn" data-id="<?php echo $reel['id']; ?>">
                                    <i class="fas fa-thumbs-up"></i> <span class="like-count"><?php echo $reel['like_count']; ?></span>
                                </button>
                                <span class="text-muted small"><i class="fas fa-comment"></i> <span class="comment-count"><?php echo $reel['comment_count']; ?></span></span>
                            </div>

                            <?php if ($reel['private_note_path']): ?>
                                <a href="<?php echo htmlspecialchars($reel['private_note_path']); ?>" target="_blank" class="btn btn-sm btn-danger w-100 mb-2">
                                    <i class="fas fa-file-pdf"></i> View PDF Note
                                </a>
                            <?php endif; ?>

                            <!-- Comments -->
                            <div class="comments-list mt-2" id="comments-<?php echo $reel['id']; ?>">
                                <?php
                                $stmt_c = $pdo->prepare("SELECT c.comment, u.username FROM comments c JOIN users u ON c.user_id = u.id WHERE c.post_id=? ORDER BY c.created_at ASC LIMIT 3");
                                $stmt_c->execute([$reel['id']]);
                                $comments = $stmt_c->fetchAll();
                                foreach ($comments as $c) {
                                    echo '<p class="mb-1 small"><strong>'.htmlspecialchars($c['username']).':</strong> '.htmlspecialchars($c['comment']).'</p>';
                                }
                                ?>
                            </div>

                            <!-- Comment Input -->
                            <div class="mt-2 d-flex">
                                <input type="text" class="form-control form-control-sm comment-input" placeholder="Write a comment..." data-id="<?php echo $reel['id']; ?>">
                                <button class="btn btn-primary btn-sm ms-2 comment-submit" data-id="<?php echo $reel['id']; ?>"><i class="fas fa-paper-plane"></i></button>
                            </div>

                        </div>
                    </div>
                </div>
                <?php
            }
        }
        ?>
    </div>
</div>

<style>
/* Card Styling */
.reel-card {
    border-radius: 15px;
    overflow: hidden;
    background: #fff;
    transition: transform 0.2s ease, box-shadow 0.3s ease;
}
.reel-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.15);
}

/* Video Container - smaller size */
.video-container {
    position: relative;
    width: 100%;
    padding-top: 150%;
    background: #000;
    overflow: hidden;
}
.reel-video {
    position: absolute;
    top: 50%;
    left: 50%;
    height: 100%;
    transform: translate(-50%, -50%);
    object-fit: cover;
    border-radius: 10px;
}

/* Comments */
.comments-list {
    max-height: 100px;
    overflow-y: auto;
    background: #f8f9fa;
    border-radius: 10px;
    padding: 6px 10px;
}
.comments-list p {
    font-size: 0.8rem;
    color: #333;
}

/* Buttons */
.like-btn {
    border-radius: 50px;
}
.comment-input {
    border-radius: 20px;
}
.comment-submit {
    border-radius: 20px;
}

/* Responsive */
@media (max-width: 768px) {
    .col-md-5 {
        width: 90%;
    }
    .reel-video {
        width: 100%;
        height: auto;
    }
}
</style>

<script>
// Handle comment submit
document.querySelectorAll('.comment-submit').forEach(btn=>{
    btn.addEventListener('click', ()=>{
        const postId = btn.dataset.id;
        const input = document.querySelector('.comment-input[data-id="'+postId+'"]');
        const text = input.value.trim();
        if(!text) return;

        fetch('', {
            method:'POST',
            headers:{'Content-Type':'application/x-www-form-urlencoded'},
            body:`add_comment=${postId}&text=${encodeURIComponent(text)}`
        })
        .then(res=>res.json())
        .then(data=>{
            const list = document.getElementById('comments-'+postId);
            list.innerHTML = '';
            data.comments.forEach(c=>{
                const p = document.createElement('p');
                p.className = 'mb-1 small';
                p.innerHTML = `<strong>${c.username}:</strong> ${c.comment}`;
                list.appendChild(p);
            });
            input.value = '';
        });
    });
});

// Delete reel functionality
document.querySelectorAll('.delete-reel').forEach(btn=>{
    btn.addEventListener('click', ()=>{
        if(!confirm('Are you sure you want to delete this reel?')) return;
        const reelId = btn.dataset.id;
        fetch('', {
            method:'POST',
            headers:{'Content-Type':'application/x-www-form-urlencoded'},
            body:`delete_reel=${reelId}`
        }).then(()=> {
            document.getElementById('reel-'+reelId).remove();
        });
    });
});
</script>

<?php
// Handle delete reel request
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(isset($_POST['delete_reel'])){
        $rid = intval($_POST['delete_reel']);
        $user_id = $_SESSION['user_id'];
        $pdo->prepare("DELETE FROM posts WHERE id=? AND user_id=?")->execute([$rid,$user_id]);
        $pdo->prepare("DELETE FROM likes WHERE post_id=?")->execute([$rid]);
        $pdo->prepare("DELETE FROM comments WHERE post_id=?")->execute([$rid]);
        exit;
    }
}
?>

<?php include 'footer.php'; ?>
