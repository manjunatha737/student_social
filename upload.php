<?php
include 'config.php';
$page_title = 'Upload';
include 'header.php';

$upload_message = '';

if ($_SERVER['REQUEST_METHOD']=='POST') {
    $user_id = $_SESSION['user_id'];

    if(isset($_POST['upload_type']) && $_POST['upload_type']=='media'){
        $type = $_POST['type'];
        $caption = $_POST['caption'] ?? '';
        $media_path = '';
        $private_note_path = '';

        // Handle media
        if(isset($_FILES['media']) && $_FILES['media']['error']==0){
            $target_dir = "uploads/";
            $ext = strtolower(pathinfo($_FILES['media']['name'], PATHINFO_EXTENSION));
            $media_path = $target_dir . uniqid() . '.' . $ext;

            if(($type=='post' && in_array($ext,['jpg','jpeg','png','gif'])) || ($type=='reel' && in_array($ext,['mp4','mov']))){
                move_uploaded_file($_FILES['media']['tmp_name'],$media_path);
            } else {
                $upload_message = '<div class="alert alert-danger">Invalid media type.</div>';
            }
        }

        // Handle optional PDF
        if(isset($_FILES['private_note']) && $_FILES['private_note']['error']==0){
            $pdf_ext = strtolower(pathinfo($_FILES['private_note']['name'], PATHINFO_EXTENSION));
            if($pdf_ext=='pdf'){
                $private_note_path = "uploads/".uniqid().".pdf";
                move_uploaded_file($_FILES['private_note']['tmp_name'],$private_note_path);
            } else {
                $upload_message = '<div class="alert alert-danger">Invalid PDF file.</div>';
            }
        }

        if($media_path){
            $stmt = $pdo->prepare("INSERT INTO posts (user_id,type,media_path,caption,private_note_path) VALUES (?,?,?,?,?)");
            $stmt->execute([$user_id,$type,$media_path,$caption,$private_note_path]);
            $upload_message = '<div class="alert alert-success">Media uploaded successfully!</div>';
        }
    }

    if(isset($_POST['upload_type']) && $_POST['upload_type']=='note'){
        $title = $_POST['title'] ?? '';
        $description = $_POST['description'] ?? '';
        if(isset($_FILES['pdf']) && $_FILES['pdf']['error']==0){
            $pdf_ext = strtolower(pathinfo($_FILES['pdf']['name'], PATHINFO_EXTENSION));
            if($pdf_ext=='pdf'){
                $pdf_path = "uploads/".uniqid().".pdf";
                move_uploaded_file($_FILES['pdf']['tmp_name'],$pdf_path);
                $stmt = $pdo->prepare("INSERT INTO notes (user_id,pdf_path,title,description) VALUES (?,?,?,?)");
                $stmt->execute([$user_id,$pdf_path,$title,$description]);
                $upload_message = '<div class="alert alert-success">PDF note uploaded!</div>';
            } else {
                $upload_message = '<div class="alert alert-danger">Invalid PDF file.</div>';
            }
        }
    }
}
?>

<h2 class="text-center mb-4">Upload Content</h2>
<?php echo $upload_message; ?>

<!-- Media Upload Form -->
<div class="card p-3 mb-5 shadow-sm">
<form method="POST" enctype="multipart/form-data">
    <input type="hidden" name="upload_type" value="media">
    <div class="mb-3">
        <label class="form-label">Type:</label>
        <select name="type" class="form-select" required>
            <option value="post">Post (Image)</option>
            <option value="reel">Reel (Video)</option>
        </select>
    </div>
    <div class="mb-3">
        <label class="form-label">Media File:</label>
        <input type="file" name="media" class="form-control" accept="image/*,video/*" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Caption:</label>
        <textarea name="caption" class="form-control" rows="3"></textarea>
    </div>
    <div class="mb-3">
        <label class="form-label">Private Note (PDF):</label>
        <input type="file" name="private_note" class="form-control" accept=".pdf">
    </div>
    <button class="btn btn-primary w-100" type="submit">Upload Media</button>
</form>
</div>

<!-- Note Upload Form -->
<div class="card p-3 shadow-sm">
<form method="POST" enctype="multipart/form-data">
    <input type="hidden" name="upload_type" value="note">
    <div class="mb-3">
        <label class="form-label">PDF File:</label>
        <input type="file" name="pdf" class="form-control" accept=".pdf" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Title:</label>
        <input type="text" name="title" class="form-control" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Description:</label>
        <textarea name="description" class="form-control" rows="3"></textarea>
    </div>
    <button class="btn btn-secondary w-100" type="submit">Upload Note</button>
</form>
</div>

<?php include 'footer.php'; ?>
