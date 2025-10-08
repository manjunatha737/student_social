<?php
include 'config.php';

if(isset($_POST['post_id'], $_POST['comment'])){
    $post_id = intval($_POST['post_id']);
    $comment = trim($_POST['comment']);
    $user_id = $_SESSION['user_id'];

    if($comment != ''){
        $stmt = $pdo->prepare("INSERT INTO comments (user_id, post_id, comment) VALUES (?,?,?)");
        $stmt->execute([$user_id, $post_id, $comment]);

        // Return JSON
        $stmt_u = $pdo->prepare("SELECT username FROM users WHERE id=?");
        $stmt_u->execute([$user_id]);
        $user = $stmt_u->fetch();

        echo json_encode(['username'=>$user['username'], 'comment'=>$comment]);
    }
}
?>
