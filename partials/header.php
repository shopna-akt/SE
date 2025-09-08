<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../config/db.php';

function require_role($roles) {
  if (!isset($_SESSION['user'])) { header('Location: /OneTapMed/auth/login.php'); exit; }
  $r = $_SESSION['user']['role'] ?? '';
  if (is_string($roles) && $r !== $roles) { header('Location: /OneTapMed/'); exit; }
  if (is_array($roles) && !in_array($r, $roles)) { header('Location: /OneTapMed/'); exit; }
}

$adminNotifCount = 0;
if (!empty($_SESSION['user']) && ($_SESSION['user']['role'] ?? '') === 'admin') {
  $c1 = $conn->query("SELECT COUNT(*) c FROM restock_requests WHERE status='open'");
  $n1 = (int)($c1->fetch_assoc()['c'] ?? 0);
  $haveMissing = $conn->query("SHOW TABLES LIKE 'missing_requests'");
  $n2 = 0;
  if ($haveMissing && $haveMissing->num_rows) {
    $c2 = $conn->query("SELECT COUNT(*) c FROM missing_requests WHERE status='open'");
    $n2 = (int)($c2->fetch_assoc()['c'] ?? 0);
  }
  $adminNotifCount = $n1 + $n2;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>OneTapMed</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="/OneTapMed/assets/style.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary sticky-top">
  <div class="container">
    <a class="navbar-brand fw-bold fs-4" href="/OneTapMed/">OneTapMed</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#topnav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="topnav">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item"><a class="nav-link" href="/OneTapMed/user/browse.php">Shop</a></li>
        <li class="nav-item"><a class="nav-link" href="/OneTapMed/user/reviews.php">Reviews</a></li>

        <?php if (!empty($_SESSION['user'])): ?>
          <?php if (($_SESSION['user']['role'] ?? '') === 'user'): ?>
            <li class="nav-item"><a class="nav-link" href="/OneTapMed/user/consult.php">Consult</a></li>
            <li class="nav-item"><a class="nav-link" href="/OneTapMed/user/cart.php">Cart</a></li>
            <li class="nav-item"><a class="nav-link" href="/OneTapMed/user/orders.php">My Orders</a></li>

          <?php elseif (($_SESSION['user']['role'] ?? '') === 'admin'): ?>
            <li class="nav-item"><a class="nav-link" href="/OneTapMed/admin/dashboard.php">Dashboard</a></li>
            <li class="nav-item"><a class="nav-link" href="/OneTapMed/admin/medicines.php">Medicines</a></li>
            <li class="nav-item"><a class="nav-link" href="/OneTapMed/admin/orders.php">Orders</a></li>
            <li class="nav-item"><a class="nav-link" href="/OneTapMed/admin/users.php">Users</a></li>
            <li class="nav-item"><a class="nav-link" href="/OneTapMed/admin/settings.php">Settings</a></li>

            <li class="nav-item">
              <a class="nav-link d-flex align-items-center gap-1" href="/OneTapMed/admin/stock_requests.php">
                <span class="bi bi-box-seam"></span> Stock Requests
                <?php if ($adminNotifCount > 0): ?>
                  <span class="badge rounded-pill bg-danger"><?=$adminNotifCount?></span>
                <?php endif; ?>
              </a>
            </li>
            <li class="nav-item d-lg-none d-block">
              <a class="nav-link" href="/OneTapMed/admin/stock_requests.php">
                <i class="bi bi-bell"></i>
                <?php if ($adminNotifCount > 0): ?><span class="badge bg-danger ms-1"><?=$adminNotifCount?></span><?php endif; ?>
              </a>
            </li>
          <?php elseif (($_SESSION['user']['role'] ?? '') === 'pharmacist'): ?>
            <li class="nav-item"><a class="nav-link" href="/OneTapMed/pharmacist/orders.php">Orders</a></li>
          <?php endif; ?>
        <?php endif; ?>
      </ul>

      <ul class="navbar-nav ms-auto">
        <?php if (!empty($_SESSION['user']) && ($_SESSION['user']['role'] ?? '') === 'admin'): ?>
          <li class="nav-item d-none d-lg-block me-2">
            <a class="nav-link position-relative" href="/OneTapMed/admin/stock_requests.php" title="Open requests">
              <i class="bi bi-bell fs-5"></i>
              <?php if ($adminNotifCount > 0): ?>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                  <?=$adminNotifCount?>
                </span>
              <?php endif; ?>
            </a>
          </li>
        <?php endif; ?>

        <?php if (empty($_SESSION['user'])): ?>
          <li class="nav-item"><a class="btn btn-light me-2" href="/OneTapMed/auth/login.php">Login</a></li>
          <li class="nav-item"><a class="btn btn-outline-light" href="/OneTapMed/auth/register.php">Register</a></li>
        <?php else: ?>
          <li class="nav-item me-3 text-white d-flex align-items-center">
            Hello, <?=htmlspecialchars($_SESSION['user']['name'] ?? $_SESSION['user']['role'])?>
          </li>
          <li class="nav-item"><a class="btn btn-outline-light" href="/OneTapMed/auth/logout.php">Logout</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<div class="container py-4">
