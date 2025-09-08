<?php
include __DIR__.'/../partials/header.php'; require_role('pharmacist');
$orders = $conn->query("SELECT * FROM orders ORDER BY id DESC");
?>
<h3>Orders (Pharmacist view)</h3>
<p class="text-muted small">Note: User name/phone/address are hidden in this view.</p>
<?php while($o=$orders->fetch_assoc()): ?>
  <div class="card mb-3">
    <div class="card-body">
      <div class="d-flex justify-content-between">
        <div>
          <strong>#<?=$o['id']?></strong> — <span class="badge bg-info text-dark"><?=$o['status']?></span>
          <div class="small text-muted">
            Payment: <strong><?=strtoupper($o['payment_method']?:'cod')?></strong>
            <?php if ($o['payment_number']): ?> — <?=htmlspecialchars($o['payment_number'])?><?php endif; ?>
          </div>
        </div>
        <div class="h6">Total: ৳ <?=number_format($o['total'],2)?></div>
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
