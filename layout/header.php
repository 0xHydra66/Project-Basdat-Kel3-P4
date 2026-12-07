<?php
// layout/header.php : pembuka halaman (head + sidebar + topbar)
// Pakai di tiap halaman setelah require_role():  $page_title = 'Judul'; require __DIR__.'/../layout/header.php';
require_once __DIR__ . '/icons.php';
$u = current_user();
$page_title = $page_title ?? 'Dashboard';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($page_title) ?> | Klinik & Apotek Alifa</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<div class="app">
  <?php require __DIR__ . '/sidebar.php'; ?>
  <div class="main">
    <header class="topbar">
      <button class="menu-toggle" id="menuToggle" aria-label="Menu"><?= icon('menu', 20) ?></button>
      <h2><?= e($page_title) ?></h2>
      <div class="user-chip">
        <span class="avatar"><?= e(mb_strtoupper(mb_substr($u['nama'], 0, 1))) ?></span>
        <span class="user-text"><b><?= e($u['nama']) ?></b><small><?= e(ROLE_LABEL[$u['role']]) ?></small></span>
        <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/logout.php"><?= icon('logout', 15) ?> Keluar</a>
      </div>
    </header>
    <main class="content">
      <?php flash_render(); ?>
