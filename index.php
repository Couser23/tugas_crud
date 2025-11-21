<?php
require 'config.php';

$search = $_GET['q'] ?? '';

// Search query
$sql = "SELECT * FROM anime";
$params = [];
if ($search !== '') {
    $sql .= " WHERE title LIKE :q OR studio LIKE :q";
    $params[':q'] = "%$search%";
}
$sql .= " ORDER BY created_at ASC";  
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$animes = $stmt->fetchAll();

// Shorten description function
function shortText($text, $limit = 100) {
    return strlen($text) > $limit ? substr($text, 0, $limit) . "..." : $text;
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Animelist</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .cover-thumb { 
      height: 65px; 
      border-radius: 6px; 
      cursor: pointer; 
      transition: .2s; 
    }
    .cover-thumb:hover { 
      transform: scale(1.05); 
    }
  </style>
</head>

<body class="p-4">

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg shadow-sm" style="background: linear-gradient(90deg, #6a11cb, #2575fc);"> 
  <div class="container"> 
    <a class="navbar-brand fw-bold text-white d-flex align-items-center" href="index.php" style="font-size:1.4rem;"> 
      <img src="https://cdn-icons-png.flaticon.com/512/4712/4712100.png" alt="logo" style="width:32px; margin-right:10px;"> 
      Animelist 
    </a> 
    <button class="navbar-toggler text-white" type="button" data-bs-toggle="collapse" data-bs-target="#navbarAnime"> 
      <span class="navbar-toggler-icon"></span> 
    </button> 
    <div class="collapse navbar-collapse" id="navbarAnime"> 
      <ul class="navbar-nav ms-auto mb-2 mb-lg-0"> 
        <li class="nav-item"> 
          <a class="nav-link text-white fw-semibold px-3" href="index.php">Daftar Anime</a> 
        </li> 
        <li class="nav-item"> 
          <a href="create.php" class="btn btn-light text-primary fw-bold ms-lg-3 px-4 py-2 rounded-pill shadow-sm"> 
            + Tambah Anime 
          </a> 
        </li> 
      </ul> 
    </div> 
  </div> 
</nav>

<div class="container mt-3">

  <h1 class="mb-3">Daftar Anime</h1>
  <form class="mb-3" method="get">
    <div class="input-group">
      <!-- Input text field -->
      <input type="text" name="q" class="form-control" placeholder="Cari judul atau studio..." value="<?= htmlspecialchars($search) ?>">
      
      <!-- Tombol dengan gambar ikon pencarian -->
      <button class="btn btn-outline-secondary" type="submit">
        <!-- Gambar ikon search -->
        <img src="./assets/pngwing.com.png" style="width:20px; height:20px;" alt="search">
      </button>
    </div>
  </form>

<?php if (count($animes) === 0): ?>
  <div class="text-center py-5">
      <img src="/mnt/data/0903e2f1-ee21-45a5-972e-ffad0d853029.png" style="width:150px;opacity:.7;">
      <h4 class="mt-3">Tidak ada anime ditemukan</h4>
  </div>
<?php else: ?>

<table class="table table-bordered align-middle">
  <thead class="table-light">
    <tr>
      <th>No</th>
      <th>Cover</th>
      <th>Judul</th>
      <th>Studio</th>
      <th>Tahun</th>
      <th>Genre</th>
      <th class="w-25">Deskripsi</th>
      <th>Episode</th>
      <th>Aksi</th>
    </tr>
  </thead>
  <tbody>
<?php 
  $no = 1; // Start numbering from 1
  foreach ($animes as $a): ?>
    <tr>
        <td><?= $no++ ?></td> <!-- Display the row number starting from 1 -->

        <td>
          <?php if ($a['cover']): ?>
            <img src="uploads/<?= htmlspecialchars($a['cover']) ?>" 
                 class="cover-thumb"
                 onclick="showCover('uploads/<?= htmlspecialchars($a['cover']) ?>')">
          <?php else: ?>
            <span class="text-muted">No cover</span>
          <?php endif; ?>
        </td>

        <td><?= htmlspecialchars($a['title']) ?></td>
        <td><?= htmlspecialchars($a['studio']) ?></td>
        <td><?= htmlspecialchars($a['release_year']) ?></td>
        <td><?= htmlspecialchars($a['genre']) ?></td>

        <!-- Shortened description -->
        <td><?= htmlspecialchars(shortText($a['deskripsi'], 100)) ?></td>

        <td><?= htmlspecialchars($a['episodes_total']) ?></td>

        <td>
          <a href="edit.php?id=<?= $a['id'] ?>" class="btn btn-sm btn-warning mb-1">Edit</a>
          <a href="delete.php?id=<?= $a['id'] ?>" 
             onclick="return confirm('Yakin hapus?')"
             class="btn btn-sm btn-danger">Delete</a>
        </td>
    </tr>
<?php endforeach; ?>
  </tbody>
</table>

<?php endif; ?>

</div>

<!-- Modal Preview Cover -->
<div class="modal fade" id="coverModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content p-0">
      <img id="coverModalImg" src="" class="img-fluid rounded">
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
function showCover(src) {
    document.getElementById("coverModalImg").src = src;
    let modal = new bootstrap.Modal(document.getElementById("coverModal"));
    modal.show();
}
</script>

</body>
</html>
