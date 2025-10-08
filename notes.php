<?php
include 'config.php';
$page_title = 'PDF Notes';
include 'header.php';
?>

<h2 class="text-center mb-4">PDF Notes</h2>

<div class="row">
<?php
$stmt = $pdo->prepare("SELECT n.*, u.username FROM notes n JOIN users u ON n.user_id = u.id ORDER BY n.created_at DESC");
$stmt->execute();
$notes = $stmt->fetchAll();

if(empty($notes)){
    echo '<p class="text-center">No notes uploaded yet.</p>';
} else {
    foreach($notes as $note){
        ?>
        <div class="col-md-4 mb-4" id="note-<?php echo $note['id']; ?>">
            <div class="card h-100 shadow-sm">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <h5 class="card-title"><?php echo htmlspecialchars($note['title']); ?></h5>
                        <p class="card-text"><?php echo htmlspecialchars($note['description']); ?></p>
                        <p class="text-muted small">By <?php echo htmlspecialchars($note['username']); ?> on <?php echo $note['created_at']; ?></p>
                    </div>
                    <a href="<?php echo htmlspecialchars($note['pdf_path']); ?>" class="btn btn-danger mt-2 w-100" target="_blank"><i class="fas fa-file-pdf"></i> Download PDF</a>

                    <?php if($note['user_id'] == $_SESSION['user_id']): ?>
                        <button class="btn btn-sm btn-outline-danger mt-2 w-100 delete-note" data-id="<?php echo $note['id']; ?>"><i class="fas fa-trash-alt"></i> Delete Note</button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
    }
}
?>
</div>

<script>
// Delete note functionality
document.querySelectorAll('.delete-note').forEach(btn=>{
    btn.addEventListener('click', ()=>{
        if(!confirm('Are you sure you want to delete this note?')) return;
        const noteId = btn.dataset.id;
        fetch('', {
            method:'POST',
            headers:{'Content-Type':'application/x-www-form-urlencoded'},
            body:`delete_note=${noteId}`
        }).then(()=> {
            document.getElementById('note-'+noteId).remove();
        });
    });
});
</script>

<?php
// Handle delete note request
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    if(isset($_POST['delete_note'])){
        $nid = intval($_POST['delete_note']);
        $user_id = $_SESSION['user_id'];
        $pdo->prepare("DELETE FROM notes WHERE id=? AND user_id=?")->execute([$nid,$user_id]);
        exit;
    }
}
?>

<?php include 'footer.php'; ?>
