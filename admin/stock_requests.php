<?php
include __DIR__.'/../partials/header.php'; require_role('admin');

$note = ''; $err = '';

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['mark_done_rr'])) {
  $rid = (int)$_POST['id'];
  $stmt = $conn->prepare("UPDATE restock_requests SET status='done' WHERE id=?");
  $stmt->bind_param("i",$rid); $stmt->execute();
  $note = "Restock request #$rid marked as done.";
}

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['mark_done_mr'])) {
  $rid = (int)$_POST['id'];
  $stmt = $conn->prepare("UPDATE missing_requests SET status='done' WHERE id=?");
  $stmt->bind_param("i",$rid); $stmt->execute();
  $note = "Missing-medicine request #$rid marked as done.";
}

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['add_stock'])) {
  $rid = (int)$_POST['id'];
  $mid = (int)$_POST['med_id'];
  $qty = max(1,(int)$_POST['qty']);

  $u = $conn->prepare("UPDATE medicines SET stock = stock + ? WHERE id=?");
  $u->bind_param("ii",$qty,$mid);
  if ($u->execute()) {
    $c = $conn->prepare("UPDATE restock_requests SET status='done' WHERE id=?");
    $c->bind_param("i",$rid); $c->execute();
    $note = "Added {$qty} to stock and closed request #{$rid}.";
  } else {
    $err = 'Failed to update stock: '.$conn->error;
  }
}

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['add_from_missing'])) {
  $rid  = (int)$_POST['id'];
  $name = trim($_POST['name'] ?? '');
  $desc = trim($_POST['description'] ?? '');
  $price= (float)($_POST['price'] ?? 0);
  $stock= (int)($_POST['stock'] ?? 0);
  $image= trim($_POST['image'] ?? '');

  if ($name==='' || $price<=0) {
    $err = 'Name and a positive price are required.';
  } else {
    $ins = $conn->prepare("INSERT INTO medicines (name, description, price, stock, image, active) VALUES (?,?,?,?,?,1)");
    $ins->bind_param("ssdis",$name,$desc,$price,$stock,$image);
    if ($ins->execute()) {
      $c = $conn->prepare("UPDATE missing_requests SET status='done' WHERE id=?");
      $c->bind_param("i",$rid); $c->execute();
      $note = "Medicine “".htmlspecialchars($name,ENT_QUOTES). "” added and request #{$rid} closed.";
    } else {
      $err = 'Failed to add medicine: '.$conn->error;
    }
  }
}

$open_rr = $conn->query("
  SELECT rr.id, rr.created_at, u.name AS user_name, u.phone,
         m.name AS med_name, m.id AS med_id, m.stock AS current_stock
  FROM restock_requests rr
  JOIN users u ON u.id=rr.user_id
  JOIN medicines m ON m.id=rr.medicine_id
  WHERE rr.status='open'
  ORDER BY rr.created_at DESC
");
$done_rr = $conn->query("
  SELECT rr.id, rr.created_at, u.name AS user_name, u.phone,
         m.name AS med_name, m.id AS med_id
  FROM restock_requests rr
  JOIN users u ON u.id=rr.user_id
  JOIN medicines m ON m.id=rr.medicine_id
  WHERE rr.status='done'
  ORDER BY rr.created_at DESC
");

$haveMissing = $conn->query("SHOW TABLES LIKE 'missing_requests'");
$open_mr = $done_mr = false;
if ($haveMissing && $haveMissing->num_rows) {
  $open_mr = $conn->query("
    SELECT mr.id, mr.created_at, mr.requested_name, mr.notes, u.name AS user_name, u.phone
    FROM missing_requests mr
    JOIN users u ON u.id=mr.user_id
    WHERE mr.status='open'
    ORDER BY mr.created_at DESC
  ");
  $done_mr = $conn->query("
    SELECT mr.id, mr.created_at, mr.requested_name, mr.notes, u.name AS user_name, u.phone
    FROM missing_requests mr
    JOIN users u ON u.id=mr.user_id
    WHERE mr.status='done'
    ORDER BY mr.created_at DESC
  ");
}
?>
<h3>Stock Requests</h3>

<?php if ($note): ?><div class="alert alert-success"><?=$note?></div><?php endif; ?>
<?php if ($err):  ?><div class="alert alert-danger"><?=$err?></div><?php endif; ?>

<div class="card mb-4">
  <div class="card-body">
    <div class="d-flex justify-content-between align-items-center">
      <h5 class="mb-0">Open Restock Requests</h5>
      <span class="badge bg-primary"><?= $open_rr ? $open_rr->num_rows : 0 ?></span>
    </div>
    <hr>
    <?php if (!$open_rr || $open_rr->num_rows==0): ?>
      <div class="text-muted">No open restock requests.</div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table align-middle">
          <thead>
            <tr>
              <th>ID</th><th>Medicine</th><th>Current Stock</th><th>User</th><th>Phone</th><th>Requested At</th><th class="text-end">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php while($r=$open_rr->fetch_assoc()): ?>
            <tr>
              <td>#<?=$r['id']?></td>
              <td><a href="/OneTapMed/user/product.php?id=<?=$r['med_id']?>" target="_blank"><?=htmlspecialchars($r['med_name'])?></a></td>
              <td><?=$r['current_stock']?></td>
              <td><?=htmlspecialchars($r['user_name'])?></td>
              <td><?=htmlspecialchars($r['phone'])?></td>
              <td><?=htmlspecialchars($r['created_at'])?></td>
              <td class="text-end">
                <form method="post" class="d-inline-flex align-items-center gap-2">
                  <input type="hidden" name="id" value="<?=$r['id']?>">
                  <input type="hidden" name="med_id" value="<?=$r['med_id']?>">
                  <input type="number" name="qty" min="1" value="10" class="form-control form-control-sm" style="width:90px">
                  <button class="btn btn-success btn-sm" name="add_stock" title="Add stock & close">
                    Add Stock & Close
                  </button>
                </form>
                <form method="post" class="d-inline">
                  <input type="hidden" name="id" value="<?=$r['id']?>">
                  <button class="btn btn-outline-secondary btn-sm" name="mark_done_rr" title="Close without stock change">Close</button>
                </form>
              </td>
            </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php if ($open_mr !== false): ?>
<div class="card mb-4">
  <div class="card-body">
    <div class="d-flex justify-content-between align-items-center">
      <h5 class="mb-0">Open Missing-Medicine Requests</h5>
      <span class="badge bg-primary"><?= $open_mr ? $open_mr->num_rows : 0 ?></span>
    </div>
    <hr>
    <?php if (!$open_mr || $open_mr->num_rows==0): ?>
      <div class="text-muted">No open missing-medicine requests.</div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table align-middle">
          <thead>
            <tr>
              <th>ID</th><th>Requested Name</th><th>User</th><th>Phone</th><th>Notes</th><th>Requested At</th><th class="text-end">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php while($r=$open_mr->fetch_assoc()): ?>
            <tr>
              <td>#<?=$r['id']?></td>
              <td><?=htmlspecialchars($r['requested_name'])?></td>
              <td><?=htmlspecialchars($r['user_name'])?></td>
              <td><?=htmlspecialchars($r['phone'])?></td>
              <td><?=htmlspecialchars($r['notes'] ?? '')?></td>
              <td><?=htmlspecialchars($r['created_at'])?></td>
              <td class="text-end">
                <button type="button" class="btn btn-primary btn-sm"
                        data-bs-toggle="collapse" data-bs-target="#addFrom<?=$r['id']?>"
                        aria-expanded="false" aria-controls="addFrom<?=$r['id']?>">
                  Add Medicine
                </button>
                <form method="post" class="d-inline">
                  <input type="hidden" name="id" value="<?=$r['id']?>">
                  <button class="btn btn-outline-secondary btn-sm" name="mark_done_mr">Close</button>
                </form>
              </td>
            </tr>

            <tr>
              <td colspan="7">
                <div class="collapse" id="addFrom<?=$r['id']?>">
                  <div class="card card-soft">
                    <div class="card-body">
                      <form method="post" class="row g-3">
                        <input type="hidden" name="id" value="<?=$r['id']?>">
                        <div class="col-md-6">
                          <label class="form-label">Name</label>
                          <input class="form-control" name="name" required value="<?=htmlspecialchars($r['requested_name'])?>">
                        </div>
                        <div class="col-md-3">
                          <label class="form-label">Price</label>
                          <input type="number" step="0.01" min="0" class="form-control" name="price" required>
                        </div>
                        <div class="col-md-3">
                          <label class="form-label">Initial Stock</label>
                          <input type="number" min="0" class="form-control" name="stock" value="0">
                        </div>
                        <div class="col-12">
                          <label class="form-label">Description</label>
                          <textarea class="form-control" rows="3" name="description" placeholder="Description (optional)"></textarea>
                        </div>
                        <div class="col-12">
                          <label class="form-label">Image URL</label>
                          <input class="form-control" name="image" placeholder="https://...">
                        </div>
                        <div class="col-12 d-flex gap-2">
                          <button class="btn btn-success" name="add_from_missing">Save & Close Request</button>
                          <button type="button" class="btn btn-light" data-bs-toggle="collapse" data-bs-target="#addFrom<?=$r['id']?>">Cancel</button>
                        </div>
                      </form>
                    </div>
                  </div>
                </div>
              </td>
            </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-body">
    <h5 class="mb-3">Completed Requests</h5>
    <?php if ((!$done_rr || $done_rr->num_rows==0) && (!$done_mr || $done_mr->num_rows==0)): ?>
      <div class="text-muted">No completed requests.</div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table align-middle">
          <thead>
            <tr>
              <th>ID</th><th>Type</th><th>Item</th><th>User</th><th>Phone</th><th>Completed At</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($done_rr) while($r=$done_rr->fetch_assoc()): ?>
              <tr>
                <td>#<?=$r['id']?></td>
                <td>Restock</td>
                <td><a href="/OneTapMed/user/product.php?id=<?=$r['med_id']?>" target="_blank"><?=htmlspecialchars($r['med_name'])?></a></td>
                <td><?=htmlspecialchars($r['user_name'])?></td>
                <td><?=htmlspecialchars($r['phone'])?></td>
                <td><?=htmlspecialchars($r['created_at'])?></td>
              </tr>
            <?php endwhile; ?>
            <?php if ($done_mr) while($r=$done_mr->fetch_assoc()): ?>
              <tr>
                <td>#<?=$r['id']?></td>
                <td>Missing</td>
                <td><?=htmlspecialchars($r['requested_name'])?></td>
                <td><?=htmlspecialchars($r['user_name'])?></td>
                <td><?=htmlspecialchars($r['phone'])?></td>
                <td><?=htmlspecialchars($r['created_at'])?></td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php include __DIR__.'/../partials/footer.php'; ?>
