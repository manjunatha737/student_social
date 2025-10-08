</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
$(document).ready(function(){

    // Like button AJAX
    $('.like-btn').click(function(){
        let postId = $(this).data('id');
        let btn = $(this);
        $.post('like.php', {post_id: postId}, function(data){
            btn.find('.like-count').text(data.likes);
        }, 'json');
    });

    // Comment form AJAX
    $('.comment-form').submit(function(e){
        e.preventDefault();
        let form = $(this);
        let postId = form.data('post');
        let comment = form.find('input[name="comment"]').val();
        if(comment.trim() == '') return;
        $.post('comment.php', {post_id: postId, comment: comment}, function(data){
            let commentsList = form.siblings('.comments-list');
            commentsList.append('<p><strong>'+data.username+':</strong> '+data.comment+'</p>');
            form.find('input[name="comment"]').val('');
        }, 'json');
    });

});
</script>
</body>
</html>
