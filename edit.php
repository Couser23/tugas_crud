<?php
session_start();
require 'config.php';

// Get anime id from URL
$id = $_GET['id'] ?? null;
if (!$id || !ctype_digit($id)) {
    header('Location: index.php');
    exit;
}

// Fetch anime details
$stmt = $pdo->prepare("SELECT * FROM anime WHERE id = :id");
$stmt->execute([':id' => $id]);
$anime = $stmt->fetch();

if (!$anime) {
    header('Location: index.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $studio = trim($_POST['studio'] ?? '');
    $release_year = trim($_POST['release_year'] ?? '');
    $genre = trim($_POST['genre'] ?? '');
    $episodes_total = trim($_POST['episodes_total'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    if ($title === '') $errors[] = "Judul wajib diisi";
    if ($studio === '') $errors[] = "Studio wajib diisi";
    if ($release_year === '' || !ctype_digit($release_year)) $errors[] = "Tahun rilis wajib berupa angka";
    if ($genre === '') $errors[] = "Genre wajib diisi";
    if ($episodes_total === '' || !ctype_digit($episodes_total)) $errors[] = "Jumlah episode wajib berupa angka";
    if ($deskripsi === '') $errors[] = "Deskripsi wajib diisi";

    $coverFileName = $anime['cover'];

    // Handle cover upload (if any)
    if (isset($_FILES['cover']) && $_FILES['cover']['error'] !== UPLOAD_ERR_NO_FILE) {
        $f = $_FILES['cover'];

        if ($f['error'] === UPLOAD_ERR_OK) {
            $allowed = ['image/jpeg', 'image/png', 'image/gif'];

            // Safe MIME type detection
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($f['tmp_name']);
            if (!in_array($mime, $allowed)) {
                $errors[] = "Cover harus berupa JPG / PNG / GIF";
            } else {
                $ext = pathinfo($f['name'], PATHINFO_EXTENSION);
                $coverFileName = time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
                $dest = __DIR__ . '/uploads/' . $coverFileName;

                if (!move_uploaded_file($f['tmp_name'], $dest)) {
                    $errors[] = "Gagal menyimpan file cover. Pastikan folder uploads/ writable.";
                } else {
                    // Remove old cover if exists
                    if ($anime['cover'] && file_exists(__DIR__ . '/uploads/' . $anime['cover'])) {
                        @unlink(__DIR__ . '/uploads/' . $anime['cover']);
                    }
                }
            }
        } else {
            $errors[] = "Error saat upload cover";
        }
    }

    // If no errors, update the anime data in the database
    if (empty($errors)) {
        $sql = "UPDATE anime 
                SET title=:title, studio=:studio, release_year=:year, genre=:genre, 
                    episodes_total=:episodes, deskripsi=:deskripsi, cover=:cover 
                WHERE id=:id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':title' => $title,
            ':studio' => $studio,
            ':year' => (int)$release_year,
            ':genre' => $genre,
            ':episodes' => (int)$episodes_total,
            ':deskripsi' => $deskripsi,
            ':cover' => $coverFileName,
            ':id' => $id
        ]);

        $_SESSION['flash_success'] = "Anime berhasil diperbarui!";
        header('Location: index.php');
        exit;
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Edit Anime — Animelist</title>
  
  <!-- Bootstrap CSS (CDN) -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

  <style>
    body { background: linear-gradient(180deg,#f7f9ff,#eef5ff); }
    .card { border-radius:12px; box-shadow: 0 6px 20px rgba(0,0,0,0.08); }
    .cover-preview { width:160px; height:230px; object-fit:cover; border-radius:10px; border:1px solid #d5ddea; }
    .form-label.required:after { content:" *"; color:#d33; }
    .small-muted { font-size:.9rem; color:#6c757d; }
  </style>
</head>

<body class="py-4">

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg shadow-sm" style="background: linear-gradient(90deg,#6a11cb,#2575fc);">
  <div class="container">
    <a class="navbar-brand text-white fw-bold d-flex align-items-center" href="index.php">
      <img src="https://cdn-icons-png.flaticon.com/512/4712/4712100.png" width="28" class="me-2">
      Animelist
    </a>
  </div>
</nav>

<div class="container mt-4">

  <!-- Breadcrumb -->
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="index.php">Home</a></li>
      <li class="breadcrumb-item active">Edit Anime</li>
    </ol>
  </nav>

  <!-- Flash messages -->
  <?php if (!empty($_SESSION['flash_success'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <?= $_SESSION['flash_success']; unset($_SESSION['flash_success']); ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>
  <?php if (!empty($_SESSION['flash_error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      <?= $_SESSION['flash_error']; unset($_SESSION['flash_error']); ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <div class="row g-4">
    <div class="col-lg-8">
      <div class="card p-4">

        <h4 class="mb-3">Edit Anime</h4>

        <?php if (!empty($errors)): ?>
          <div class="alert alert-danger">
            <ul class="mb-0">
              <?php foreach ($errors as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" id="editForm" novalidate>
          <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

          <div class="mb-3">
            <label class="form-label required">Judul</label>
            <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($anime['title']) ?>" required>
          </div>

          <div class="mb-3">
            <label class="form-label required">Studio</label>
            <input type="text" name="studio" class="form-control" value="<?= htmlspecialchars($anime['studio']) ?>" required>
          </div>

          <div class="row">
            <div class="col-md-4 mb-3">
              <label class="form-label required">Tahun Rilis</label>
              <input type="number" name="release_year" class="form-control" min="1900" max="<?= date('Y')+1 ?>"
                     value="<?= htmlspecialchars($anime['release_year']) ?>" required>
            </div>

            <div class="col-md-4 mb-3">
              <label class="form-label required">Jumlah Episode</label>
              <input type="number" name="episodes_total" class="form-control" min="1"
                     value="<?= htmlspecialchars($anime['episodes_total']) ?>" required>
            </div>

            <div class="col-md-4 mb-3">
              <label class="form-label required">Genre</label>
              <input type="text" name="genre" class="form-control" value="<?= htmlspecialchars($anime['genre']) ?>" required>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label required">Deskripsi</label>
            <textarea name="deskripsi" class="form-control" rows="3" required><?= htmlspecialchars($anime['deskripsi']) ?></textarea>
          </div>

          <div class="mb-3">
            <label class="form-label">Cover (upload jika ingin mengganti)</label>
            <?php if ($anime['cover']): ?>
              <div class="mb-2"><img src="uploads/<?= htmlspecialchars($anime['cover']) ?>" style="height:80px;"></div>
            <?php endif; ?>
            <input type="file" name="cover" class="form-control" accept="image/*">
          </div>

          <button type="submit" class="btn btn-primary mt-2">Simpan Perubahan</button>
          <a href="index.php" class="btn btn-secondary mt-2">Batal</a>

        </form>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card p-3 text-center">
        <h6 class="mb-3">Preview Cover</h6>
        <img id="coverPreview" class="cover-preview mb-3"
             src="<?= $anime['cover'] ? 'uploads/'.$anime['cover'] : '/mnt/data/0903e2f1-ee21-45a5-972e-ffad0d853029.png' ?>"
             alt="cover preview">
        <div class="text-muted small mb-3">Tampilan cover akan berubah saat kamu memilih file.</div>

        <div class="text-start">
          <strong>Tips upload:</strong>
          <ul class="small-muted mb-0" style="padding-left:18px;">
            <li>Gunakan gambar berukuran mendekati rasio 2:3 untuk hasil terbaik.</li>
            <li>Compress gambar bila besar agar upload cepat.</li>
          </ul>
        </div>
      </div>
      
      <div class="card mt-3 p-3">
        <h6>Shortcut</h6>
        <a class="btn btn-sm btn-outline-primary w-100 mb-2" href="index.php">Kembali ke Daftar</a>
      </div>
    </div>
  </div>
</div>

<script>
  const coverInput = document.getElementById('coverInput');
  const coverPreview = document.getElementById('coverPreview');

  coverInput?.addEventListener('change', function() {
    const file = this.files?.[0];
    if (!file) return;
    if (!file.type.startsWith('image/')) { alert("File bukan gambar"); return; }

    const reader = new FileReader();
    reader.onload = e => coverPreview.src = e.target.result;
    reader.readAsDataURL(file);
  });
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
