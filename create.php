<?php
session_start();
require 'config.php';

// CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
}
$csrf = $_SESSION['csrf_token'];

// ensure uploads dir exists
$uploadDir = __DIR__ . '/uploads';
if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0755, true);
}

$errors = [];
$old = [
    'title' => '',
    'studio' => '',
    'release_year' => '',
    'genre' => '',
    'episodes_total' => '',
    'deskripsi' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF check
    if (!isset($_POST['csrf']) || $_POST['csrf'] !== $_SESSION['csrf_token']) {
        $errors[] = "Token CSRF tidak valid. Coba refresh halaman.";
    }

    // gather & sanitize inputs
    $title = trim($_POST['title'] ?? '');
    $studio = trim($_POST['studio'] ?? '');
    $release_year = trim($_POST['release_year'] ?? '');
    $genre = trim($_POST['genre'] ?? '');
    $episodes_total = trim($_POST['episodes_total'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    $old = compact('title','studio','release_year','genre','episodes_total', 'deskripsi');

    // server-side validation
    if ($title === '') $errors[] = "Judul wajib diisi";
    if ($studio === '') $errors[] = "Studio wajib diisi";
    if ($release_year === '' || !ctype_digit($release_year)) $errors[] = "Tahun rilis wajib berupa angka (contoh: 2023)";
    if ($genre === '') $errors[] = "Genre wajib diisi (pisah koma jika lebih dari 1)";
    if ($episodes_total === '' || !ctype_digit($episodes_total)) $errors[] = "Jumlah episode wajib berupa angka";
    if ($deskripsi === '') $errors[] = "Deskripsi wajib diisi";

    // handle cover upload (optional)
    $coverFileName = null;
    if (isset($_FILES['cover']) && $_FILES['cover']['error'] !== UPLOAD_ERR_NO_FILE) {
        $f = $_FILES['cover'];
        if ($f['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "Error saat upload cover (kode: {$f['error']})";
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($f['tmp_name']);
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif'];
            if (!isset($allowed[$mime])) {
                $errors[] = "Cover harus berupa JPG / PNG / GIF";
            } else {
                $ext = $allowed[$mime];
                $coverFileName = time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
                $dest = $uploadDir . '/' . $coverFileName;
                if (!move_uploaded_file($f['tmp_name'], $dest)) {
                    $errors[] = "Gagal menyimpan file cover. Pastikan folder uploads/ writable.";
                }
            }
        }
    }

    // if no errors, insert to DB
    if (empty($errors)) {
        $sql = "INSERT INTO anime (title, studio, release_year, genre, episodes_total, deskripsi, cover)
                VALUES (:title, :studio, :year, :genre, :episodes, :deskripsi, :cover)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':title' => $title,
            ':studio' => $studio,
            ':year' => (int)$release_year,
            ':genre' => $genre,
            ':episodes' => (int)$episodes_total,
            ':deskripsi' => $deskripsi,
            ':cover' => $coverFileName
        ]);

        // set flash message for index.php (optional)
        $_SESSION['flash_success'] = "Anime <strong>" . htmlspecialchars($title) . "</strong> berhasil ditambahkan.";

        // regenerate CSRF after successful post
        $_SESSION['csrf_token'] = bin2hex(random_bytes(24));

        // REDIRECT to index.php (important)
        header('Location: index.php');
        exit;
    } else {
        // keep error flash (optional)
        $_SESSION['flash_error'] = "Terdapat kesalahan pada form. Periksa kembali.";
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Tambah Anime — Animelist</title>

  <!-- CDN bootstrap (satu saja) -->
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

  <!-- breadcrumb -->
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="index.php">Home</a></li>
      <li class="breadcrumb-item active">Tambah Anime</li>
    </ol>
  </nav>

  <!-- flash messages -->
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
        <h4 class="mb-3">Tambah Anime Baru</h4>

        <?php if (!empty($errors)): ?>
          <div class="alert alert-danger">
            <ul class="mb-0">
              <?php foreach ($errors as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" id="createForm" novalidate>
          <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">

          <div class="mb-3">
            <label class="form-label required">Judul</label>
            <input type="text" name="title" class="form-control" required maxlength="255"
                   value="<?= htmlspecialchars($old['title'] ?? '') ?>">
          </div>

          <div class="mb-3">
            <label class="form-label required">Studio</label>
            <input type="text" name="studio" class="form-control" required maxlength="255"
                   value="<?= htmlspecialchars($old['studio'] ?? '') ?>">
          </div>

          <div class="row">
            <div class="col-md-4 mb-3">
              <label class="form-label required">Tahun Rilis</label>
              <input type="number" name="release_year" class="form-control" min="1900" max="<?= date('Y')+1 ?>"
                     value="<?= htmlspecialchars($old['release_year'] ?? '') ?>" required>
              <div class="small-muted">Contoh: 2023</div>
            </div>

            <div class="col-md-4 mb-3">
              <label class="form-label required">Jumlah Episode</label>
              <input type="number" name="episodes_total" class="form-control" min="1"
                     value="<?= htmlspecialchars($old['episodes_total'] ?? '') ?>" required>
            </div>

            <div class="col-md-4 mb-3">
              <label class="form-label required">Genre</label>
              <input type="text" name="genre" class="form-control" placeholder="Action, Fantasy, Isekai"
                     value="<?= htmlspecialchars($old['genre'] ?? '') ?>" required>
              <div class="small-muted">Pisah dengan koma jika lebih dari satu</div>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label required">Deskripsi</label>
            <textarea type="text" name="deskripsi" class="form-control" placeholder="Deskripsi cerita Animenya"
                   value="<?= htmlspecialchars($old['deskripsi'] ?? '') ?>" required></textarea>
          </div>

          <div class="mb-3">
            <label class="form-label">Cover (opsional)</label>
            <input type="file" name="cover" id="coverInput" class="form-control" accept="image/*">
            <div class="small-muted mt-1">Maks 5MB. JPG / PNG / GIF.</div>
          </div>

          <div class="d-flex gap-2 mt-3">
            <button type="submit" class="btn btn-primary">Simpan Anime</button>
            <a href="index.php" class="btn btn-outline-secondary">Batal</a>
          </div>
        </form>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card p-3 text-center">
        <h6 class="mb-3">Preview Cover</h6>
        <img id="coverPreview" class="cover-preview mb-3"
             src="/mnt/data/0903e2f1-ee21-45a5-972e-ffad0d853029.png" alt="cover preview">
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

  coverInput?.addEventListener('change', function(e){
    const f = this.files && this.files[0];
    if (!f) {
      coverPreview.src = '/mnt/data/0903e2f1-ee21-45a5-972e-ffad0d853029.png';
      return;
    }
    if (!f.type.startsWith('image/')) {
      alert('File bukan gambar.');
      this.value = '';
      return;
    }
    const reader = new FileReader();
    reader.onload = function(ev){ coverPreview.src = ev.target.result; };
    reader.readAsDataURL(f);
  });

  (function(){
    const form = document.getElementById('createForm');
    form?.addEventListener('submit', function(e){
      if (!form.checkValidity()) {
        e.preventDefault();
        e.stopPropagation();
        form.classList.add('was-validated');
        window.scrollTo({top: 0, behavior:'smooth'});
      }
    });
  })();
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
