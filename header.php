<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SocialHub - <?php echo $page_title ?? 'Home'; ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet">
<link href="https://vjs.zencdn.net/8.5.2/video-js.css" rel="stylesheet">
<script src="https://vjs.zencdn.net/8.5.2/video.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>

<nav class="bottom-nav fixed-bottom bg-light border-top">
    <div class="d-flex justify-content-around py-2">
        <a href="index.php" class="text-center text-decoration-none"><i class="fas fa-home"></i><br>Home</a>
        <a href="reels.php" class="text-center text-decoration-none"><i class="fas fa-video"></i><br>Reels</a>
        <a href="upload.php" class="text-center text-decoration-none"><i class="fas fa-plus-square"></i><br>Upload</a>
        <a href="notes.php" class="text-center text-decoration-none"><i class="fas fa-file-pdf"></i><br>Notes</a>
        <a href="profile.php" class="text-center text-decoration-none"><i class="fas fa-user"></i><br>Profile</a>
    </div>
</nav>
<div class="container mt-4 mb-5">
