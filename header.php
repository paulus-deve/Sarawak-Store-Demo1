<?php
$pageTitle = $pageTitle ?? 'SarawakMarket | Discover local Sarawak products';
$currentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Discover Sarawak-made handicrafts, cultural souvenirs, Kek Lapis Sarawak and traditional snacks at SarawakMarket.">
  <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
  <script>try{document.documentElement.dataset.theme=localStorage.getItem('sm-theme')||'light'}catch(e){}</script>
  <script src="assets/js/app.js" defer></script>
</head>
<body>
<a class="skip-link" href="#main-content">Skip to content</a>
<div class="announcement">Made in Sarawak, shared with everyone <span aria-hidden="true">✦</span> Supporting local makers</div>
<header class="site-header">
  <div class="container nav-wrap">
    <a class="brand" href="index.php" aria-label="SarawakMarket home"><span class="brand-mark">S</span><span>Sarawak<span class="brand-light">Market</span><small>LOCAL FINDS, LOCAL STORIES</small></span></a>
    <button class="menu-toggle" type="button" aria-label="Open navigation" aria-expanded="false" aria-controls="primary-nav"><span></span><span></span><span></span></button>
    <nav class="primary-nav" id="primary-nav" aria-label="Main navigation">
      <a class="<?= $currentPage === 'index.php' ? 'active' : '' ?>" href="index.php">Home</a>
      <a class="<?= $currentPage === 'products.php' || $currentPage === 'product-details.php' ? 'active' : '' ?>" href="products.php">Shop</a>
      <a href="products.php?category=Handicrafts">Handicrafts</a>
      <a href="products.php?category=Kek%20Lapis%20Sarawak">Kek Lapis</a>
    </nav>
    <div class="nav-actions"><button class="icon-button theme-toggle" type="button" aria-label="Switch colour theme" title="Switch colour theme">◐</button><a class="cart-link" href="products.php" aria-label="Shopping bag, demo cart"><span aria-hidden="true">▱</span><span>Bag</span><b class="cart-count" data-cart-count>0</b></a></div>
  </div>
</header>
