<?php
include __DIR__.'/../partials/header.php'; require_role('admin');
$u = $conn->query("SELECT COUNT(*) c FROM users WHERE role='user'")->fetch_assoc()['c'] ?? 0;
$m = $conn->query("SELECT COUNT(*) c FROM medicines")->fetch_assoc()['c'] ?? 0;
$o = $conn->query("SELECT COUNT(*) c FROM orders")->fetch_assoc()['c'] ?? 0;
?>
<h3>Admin Dashboard</h3>
<div class="row g-3">
  <div class="col-md-4"><div class="card card-soft"><div class="card-body"><h5>Users</h5><div class="display-6"><?=$u?></div></div></div></div>
  <div class="col-md-4"><div class="card card-soft"><div class="card-body"><h5>Medicines</h5><div class="display-6"><?=$m?></div></div></div></div>
  <div class="col-md-4"><div class="card card-soft"><div class="card-body"><h5>Orders</h5><div class="display-6"><?=$o?></div></div></div></div>
</div>
<?php include __DIR__.'/../partials/footer.php'; ?>
