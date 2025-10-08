<?php
include 'config.php';

if(isset($_POST['post_id'])){
    $post_id = intval($_POST['post_id']);
    $user_id = $_SESSION['user_id'];

    // Check if already liked
    $stmt = $pdo->prepare("SELECT * FROM likes WHERE user_id=? AND post_id=?");
    $stmt->execute([$user_id, $post_id]);

    if($stmt->rowCount() == 0){
        $stmt = $pdo->prepare("INSERT INTO likes (user_id, post_id) VALUES (?,?)");
        $stmt->execute([$user_id, $post_id]);
    }

    // Return updated like count
    $stmt = $pdo->prepare("SELECT COUNT(*) as likes FROM likes WHERE post_id=?");
    $stmt->execute([$post_id]);
    $count = $stmt->fetch();
    echo json_encode(['likes'=>$count['likes']]);
}
?>
