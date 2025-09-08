<?php
include __DIR__.'/../partials/header.php'; require_role('admin');

$notice = $error = '';

function med_in_orders(mysqli $conn, int $mid): bool {
  $q = $conn->prepare("SELECT COUNT(*) c FROM order_items WHERE medicine_id=?");
  $q->bind_param("i",$mid); $q->execute();
  $c = $q->get_result()->fetch_assoc()['c'] ?? 0;
  return $c > 0;
}

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['add'])) {
  $name  = trim($_POST['name'] ?? '');
  $desc  = trim($_POST['description'] ?? '');
  $price = (float)($_POST['price'] ?? 0);
  $stock = (int)($_POST['stock'] ?? 0);
  $image = trim($_POST['image'] ?? '');
  if ($name==='' || $price<=0) {
    $error = 'Name and a positive price are required.';
  } else {
    $stmt=$conn->prepare("INSERT INTO medicines(name,description,price,stock,image,active) VALUES(?,?,?,?,?,1)");
    $stmt->bind_param("ssdis",$name,$desc,$price,$stock,$image);
    if ($stmt->execute()) $notice='Medicine added.'; else $error='Insert failed: '.$conn->error;
  }
}

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['edit'])) {
  $mid   = (int)$_POST['id'];
  $name  = trim($_POST['edit_name'] ?? '');
  $desc  = trim($_POST['edit_description'] ?? '');
  $price = (float)($_POST['edit_price'] ?? 0);
  $stock = (int)($_POST['edit_stock'] ?? 0);
  $image = trim($_POST['edit_image'] ?? '');

  if ($name==='' || $price<=0) {
    $error = 'Name and a positive price are required.';
  } else {
    $u=$conn->prepare("UPDATE medicines SET name=?, description=?, price=?, stock=?, image=? WHERE id=?");
    $u->bind_param("ssdisi",$name,$desc,$price,$stock,$image,$mid);
    if ($u->execute()) $notice='Medicine updated.'; else $error='Update failed: '.$conn->error;
  }
}

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['archive'])) {
  $mid = (int)$_POST['id'];
  $d=$conn->prepare("DELETE FROM cart_items WHERE medicine_id=?"); $d->bind_param("i",$mid); $d->execute();
  $u=$conn->prepare("UPDATE medicines SET active=0 WHERE id=?");   $u->bind_param("i",$mid); $u->execute();
  $notice = 'Medicine archived (hidden from shop).';
}

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['restore'])) {
  $mid = (int)$_POST['id'];
  $u=$conn->prepare("UPDATE medicines SET active=1 WHERE id=?"); $u->bind_param("i",$mid); $u->execute();
  $notice = 'Medicine restored.';
}

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['delete'])) {
  $mid = (int)$_POST['id'];
  if (med_in_orders($conn,$mid)) {
    $error = 'This medicine appears in past orders and cannot be deleted. Archive it instead.';
  } else {
    $conn->begin_transaction();
    try {
      $d=$conn->prepare("DELETE FROM cart_items WHERE medicine_id=?"); $d->bind_param("i",$mid); $d->execute();
      $x=$conn->prepare("DELETE FROM medicines WHERE id=?");          $x->bind_param("i",$mid); $x->execute();
      $conn->commit();
      $notice='Medicine deleted.';
    } catch(Throwable $e) {
      $conn->rollback(); $error='Delete failed: '.$e->getMessage();
    }
  }
}

$meds = $conn->query("SELECT id,name,description,price,stock,image,active FROM medicines ORDER BY id ASC");
?>
<style>
  .edit-panel {
    width: 100%;
    max-width: 100%;     
    margin: 12px 0 0 0;  
  }
  .edit-panel textarea {
    min-height: 260px;   
    resize: vertical;
  }
  .edit-panel .form-label { font-weight: 600; }
  .table .desc-clip {
    max-width: 600px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
  }
  .table-responsive { overflow-x: visible !important; }
</style>

<h3>Manage Medicines</h3>

<?php if ($notice): ?><div class="alert alert-success"><?=$notice?></div><?php endif; ?>
<?php if ($error):  ?><div class="alert alert-danger"><?=$error?></div><?php endif; ?>

<div class="row g-4">
  <div class="col-12 col-lg-4">
    <div class="card card-soft">
      <div class="card-body">
        <h5 class="mb-3">Add New</h5>
        <form method="post">
          <div class="mb-2">
            <input name="name" class="form-control" placeholder="Name" required>
          </div>
          <div class="mb-2">
            <textarea name="description" class="form-control" rows="3" placeholder="Description"></textarea>
          </div>
          <div class="mb-2">
            <input type="number" step="0.01" min="0" name="price" class="form-control" placeholder="Price" required>
          </div>
          <div class="mb-2">
            <input type="number" min="0" name="stock" class="form-control" value="0" placeholder="Stock">
          </div>
          <div class="mb-3">
            <input name="image" class="form-control" placeholder="Image URL (optional)">
          </div>
          <button class="btn btn-primary" name="add">Add Medicine</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-12">
    <div class="card card-soft">
      <div class="table-responsive">
        <table class="table mb-0 align-middle">
          <thead>
            <tr>
              <th style="width:70px">ID</th>
              <th>Name</th>
              <th style="width:140px">Price</th>
              <th style="width:120px">Stock</th>
              <th style="width:120px">Status</th>
              <th style="width:340px" class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php while($m=$meds->fetch_assoc()): ?>
              <tr class="<?= $m['active'] ? '' : 'table-light' ?>">
                <td><?=$m['id']?></td>
                <td>
                  <div class="fw-semibold"><?=htmlspecialchars($m['name'])?></div>
                  <div class="text-muted small desc-clip">
                    <?=htmlspecialchars($m['description'] ?? '')?>
                  </div>
                </td>
                <td>৳ <?=number_format($m['price'],2)?></td>
                <td><?=$m['stock']?></td>
                <td>
                  <?php if ($m['active']): ?>
                    <span class="badge bg-success">Active</span>
                  <?php else: ?>
                    <span class="badge bg-secondary">Archived</span>
                  <?php endif; ?>
                </td>
                <td class="text-end">
                  <button class="btn btn-soft btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#editRow<?=$m['id']?>">
                    Edit
                  </button>

                  <?php if ($m['active']): ?>
                    <form method="post" class="d-inline" onsubmit="return confirm('Archive this medicine? It will be hidden from shop.');">
                      <input type="hidden" name="id" value="<?=$m['id']?>">
                      <button class="btn btn-outline-warning btn-sm" name="archive">Archive</button>
                    </form>
                  <?php else: ?>
                    <form method="post" class="d-inline" onsubmit="return confirm('Restore this medicine to the shop?');">
                      <input type="hidden" name="id" value="<?=$m['id']?>">
                      <button class="btn btn-outline-success btn-sm" name="restore">Restore</button>
                    </form>
                  <?php endif; ?>

                  <form method="post" class="d-inline" onsubmit="return confirm('Permanently delete this medicine? Only allowed if it was never in an order.');">
                    <input type="hidden" name="id" value="<?=$m['id']?>">
                    <button class="btn btn-outline-danger btn-sm" name="delete">Delete</button>
                  </form>
                </td>
              </tr>

              <tr class="collapse" id="editRow<?=$m['id']?>">
                <td colspan="6">
                  <div class="card card-soft edit-panel">
                    <div class="card-body">
                      <form method="post">
                        <input type="hidden" name="id" value="<?=$m['id']?>">

                        <div class="mb-3">
                          <label class="form-label">Name</label>
                          <input class="form-control form-control-lg" name="edit_name" value="<?=htmlspecialchars($m['name'])?>" required>
                        </div>

                        <div class="row g-3">
                          <div class="col-md-4">
                            <label class="form-label">Price</label>
                            <input type="number" class="form-control" step="0.01" min="0" name="edit_price" value="<?=$m['price']?>" required>
                          </div>
                          <div class="col-md-4">
                            <label class="form-label">Stock</label>
                            <input type="number" class="form-control" min="0" name="edit_stock" value="<?=$m['stock']?>">
                          </div>
                          <div class="col-md-4">
                            <label class="form-label">Image URL</label>
                            <input class="form-control" name="edit_image" value="<?=htmlspecialchars($m['image'] ?? '')?>" placeholder="https://...">
                          </div>
                        </div>

                        <div class="mt-3">
                          <label class="form-label">Description</label>
                          <textarea class="form-control" name="edit_description" placeholder="Enter description"><?=htmlspecialchars($m['description'] ?? '')?></textarea>
                        </div>

                        <div class="mt-3 d-flex gap-2">
                          <button class="btn btn-primary" name="edit">Save Changes</button>
                          <button class="btn btn-light" type="button" data-bs-toggle="collapse" data-bs-target="#editRow<?=$m['id']?>">Cancel</button>
                        </div>
                      </form>
                    </div>
                  </div>
                </td>
              </tr>

            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__.'/../partials/footer.php'; ?>
