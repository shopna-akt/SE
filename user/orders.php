<?php
include __DIR__.'/../partials/header.php'; require_role('user');
$uid = (int)$_SESSION['user']['id'];
$orders = $conn->query("SELECT * FROM orders WHERE user_id=$uid ORDER BY id DESC");
?>
<h3>My Orders</h3>
<?php while($o=$orders->fetch_assoc()): ?>
  <div class="card mb-3">
    <div class="card-body">
      <div class="d-flex justify-content-between">
        <div>
          <strong>Order #<?=$o['id']?></strong> — Status: <span class="badge bg-info text-dark"><?=$o['status']?></span>
        </div>
        <div>Total: ৳ <?=number_format($o['total'],2)?></div>
      </div>
      <ul class="mt-2 mb-0">
        <?php
        $it = $conn->query("SELECT oi.*, m.name FROM order_items oi JOIN medicines m ON m.id=oi.medicine_id WHERE order_id=".$o['id']);
        while($i=$it->fetch_assoc()): ?>
          <li><?=htmlspecialchars($i['name'])?> × <?=$i['quantity']?> — ৳ <?=number_format($i['price'],2)?></li>
        <?php endwhile; ?>
      </ul>
    </div>
  </div>
<?php endwhile; ?>
<?php include __DIR__.'/../partials/footer.php'; ?>
