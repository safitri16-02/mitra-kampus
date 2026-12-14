<?php
require_once __DIR__ . '/site.php';

$pageTitle = isset($pageTitle) && is_string($pageTitle) ? $pageTitle : 'MITRA KAMPUS';
$pageDescription = isset($pageDescription) && is_string($pageDescription) ? $pageDescription : '';
$pageCss = isset($pageCss) && is_string($pageCss) ? $pageCss : '';
$activePage = isset($activePage) && is_string($activePage) ? $activePage : '';
$jurusanIsActive = in_array($activePage, ['jurusan', 'jurusan-detail'], true);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= site_h($pageTitle) ?></title>
  <?php if ($pageDescription !== ''): ?>
    <meta name="description" content="<?= site_h($pageDescription) ?>">
  <?php endif; ?>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <?php if ($pageCss !== ''): ?>
    <link rel="stylesheet" href="<?= site_h($pageCss) ?>">
  <?php endif; ?>
</head>
<body>
<nav class="navbar navbar-expand-xl navbar-light bg-white border-bottom sticky-top shadow-sm py-2">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center gap-2" href="./#beranda">
      <img class="brand-logo" src="./logo.jpeg" alt="Mitra Kampus">
    </a>
    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain" aria-controls="navbarMain" aria-expanded="false" aria-label="Buka navigasi">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarMain">
      <ul class="navbar-nav mx-auto mb-2 mb-lg-0 fw-bold">
        <li class="nav-item"><a class="nav-link px-3<?= $activePage === 'home' ? ' active text-navy' : ' text-secondary' ?>" href="./#beranda"<?= $activePage === 'home' ? ' aria-current="page"' : '' ?>>Beranda</a></li>
        <li class="nav-item"><a class="nav-link px-3<?= $activePage === 'tentang' ? ' active text-navy' : ' text-secondary' ?>" href="./tentang"<?= $activePage === 'tentang' ? ' aria-current="page"' : '' ?>>Tentang</a></li>
        <li class="nav-item"><a class="nav-link px-3<?= $activePage === 'kampus' ? ' active text-navy' : ' text-secondary' ?>" href="./kampus"<?= $activePage === 'kampus' ? ' aria-current="page"' : '' ?>>Kampus Mitra</a></li>
        <li class="nav-item"><a class="nav-link px-3<?= $jurusanIsActive ? ' active text-navy' : ' text-secondary' ?>" href="./jurusan"<?= $jurusanIsActive ? ' aria-current="page"' : '' ?>>Jurusan</a></li>
        <li class="nav-item"><a class="nav-link px-3<?= $activePage === 'faq' ? ' active text-navy' : ' text-secondary' ?>" href="./faq"<?= $activePage === 'faq' ? ' aria-current="page"' : '' ?>>FAQ</a></li>
      </ul>
      <div class="d-flex align-items-center gap-2">
        <a href="https://wa.me/628211918484?text=Halo%20Admin%20Mitra%20Kampus,%20saya%20ingin%20konsultasi%20kuliah%20karyawan" target="_blank" rel="noreferrer" class="btn btn-outline-secondary btn-sm fw-bold px-3 py-2 rounded-3">
          <i class="bi bi-whatsapp text-success me-1" aria-hidden="true"></i> Tanya Konselor
        </a>
        <a href="./pendaftaran" class="btn btn-navy btn-sm px-3 py-2 rounded-3">
          <i class="bi bi-pencil-square me-1" aria-hidden="true"></i> Form Admisi
        </a>
      </div>
    </div>
  </div>
</nav>
