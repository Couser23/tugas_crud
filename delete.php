<?php
// delete.php
require 'config.php';
$id = $_GET['id'] ?? null;
if (!$id || !ctype_digit($id)) {
    header('Location: index.php');
    exit;
}

// ambil dulu untuk tahu nama file cover
$stmt = $pdo->prepare("SELECT cover FROM anime WHERE id = :id");
$stmt->execute([':id' => $id]);
$row = $stmt->fetch();
if ($row) {
    // hapus record
    $stmt = $pdo->prepare("DELETE FROM anime WHERE id = :id");
    $stmt->execute([':id' => $id]);

    // hapus file cover jika ada
    if ($row['cover'] && file_exists(__DIR__.'/uploads/'.$row['cover'])) {
        @unlink(__DIR__.'/uploads/'.$row['cover']);
    }
}

header('Location: index.php');
exit;
