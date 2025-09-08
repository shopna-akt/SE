<?php
include __DIR__.'/../partials/header.php'; require_role('admin');

$notice = $error = '';
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['confirm'])) {
  $oid = (int)$_POST['id'];
  $aid = (int)$_SESSION['user']['id'];
  $st = $conn->prepare("SELECT status FROM orders WHERE id=?");
  $st->bind_param("i",$oid); $st->execute();
  $cur = $st->get_result()->fetch_assoc()['status'] ?? null;
  if ($cur === null) {
    $error = "Order not found.";
  } elseif ($cur !== 'pending') {
    $error = "This order is already {$cur}.";
  } else {
    $conn->begin_transaction();
    try {
      $q = $conn->prepare("
        SELECT oi.medicine_id, oi.quantity, m.name, m.stock
        FROM order_items oi
        JOIN medicines m ON m.id = oi.medicine_id
        WHERE oi.order_id = ?
        FOR UPDATE
      ");
      $q->bind_param("i",$oid); $q->execute();
      $res = $q->get_result();

      if ($res->num_rows === 0) {
        throw new Exception("No items in the order.");
      }

      $insufficient = [];
      $rows = [];
      while ($r = $res->fetch_assoc()) {
        $rows[] = $r;
        if ((int)$r['stock'] < (int)$r['quantity']) {
          $insufficient[] = [
            'name' => $r['name'],
            'need' => (int)$r['quantity'],
            'have' => (int)$r['stock']
          ];
        }
      }

      if ($insufficient) {
        $parts = [];
        foreach ($insufficient as $it) {
          $parts[] = "{$it['name']} (need {$it['need']}, have {$it['have']})";
        }
        throw new Exception("Cannot confirm. Insufficient stock for: " . implode("; ", $parts));
      }

      $upd = $conn->prepare("UPDATE medicines SET stock = stock - ? WHERE id = ?");
      foreach ($rows as $r) {
        $qty = (int)$r['quantity'];
        $mid = (int)$r['medicine_id'];
        $upd->bind_param("ii",$qty,$mid);
        $upd->execute();
      }

      $u = $conn->prepare("UPDATE orders SET status='confirmed', confirmed_by=? WHERE id=?");
      $u->bind_param("ii",$aid,$oid);
      $u->execute();

      $conn->commit();
      $notice = "Order #{$oid} confirmed and stock updated.";
    } catch (Throwable $e) {
      $conn->rollback();
      $error = $e->getMessage();
    }
  }
}

$orders = $conn->query("
  SELECT o.*, u.name, u.phone, u.address
  FROM orders o
  JOIN users u ON u.id = o.user_id
  ORDER BY o.id DESC
");
?>
<h3>Orders (Admin)</h3>

<?php if ($notice): ?><div class="alert alert-success"><?=$notice?></div><?php endif; ?>
<?php if ($error):  ?><div class="alert alert-danger"><?=$error?></div><?php endif; ?>

<?php while($o=$orders->fetch_assoc()): ?>
  <div class="card mb-3">
    <div class="card-body">
      <div class="d-flex justify-content-between flex-wrap gap-2">
        <div>
          <strong>#<?=$o['id']?></strong>
          — <span class="badge bg-info text-dark"><?=$o['status']?></span>
          <?php if ($o['confirmed_by']): ?>
            <span class="small text-muted"> (confirmed by admin #<?=$o['confirmed_by']?>)</span>
          <?php endif; ?>
          <div class="small text-muted">
            User: <?=htmlspecialchars($o['name']??'')?> |
            Phone: <?=htmlspecialchars($o['phone']??'')?> |
            Address: <?=htmlspecialchars($o['address']??'')?>
          </div>
          <div class="small text-muted">
            Payment: <strong><?=strtoupper($o['payment_method']?:'cod')?></strong>
            <?php if ($o['payment_number']): ?> — <?=$o['payment_number']?><?php endif; ?>
          </div>
        </div>
        <div class="h6">Total: ৳ <?=number_format($o['total'],2)?></div>
      </div>

      <ul class="mt-2 mb-0">
        <?php
        $it = $conn->query("
          SELECT oi.*, m.name, m.stock
          FROM order_items oi
          JOIN medicines m ON m.id=oi.medicine_id
          WHERE order_id=".$o['id']
        );
        while($i=$it->fetch_assoc()): ?>
          <li>
            <?=htmlspecialchars($i['name'])?> × <?=$i['quantity']?>
            — ৳ <?=number_format($i['price'],2)?>
            <span class="text-muted small">(current stock: <?=$i['stock']?>)</span>
          </li>
        <?php endwhile; ?>
      </ul>

      <div class="mt-3 d-flex gap-2">
        <?php if ($o['status']==='pending'): ?>
          <form method="post" class="d-inline">
            <input type="hidden" name="id" value="<?=$o['id']?>">
            <button class="btn btn-success" name="confirm">Confirm & Update Stock</button>
          </form>
        <?php else: ?>
          <span class="text-muted small">Already <?=$o['status']?></span>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?php endwhile; ?>

<?php include __DIR__.'/../partials/footer.php'; ?>
