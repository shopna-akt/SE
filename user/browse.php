<?php
include __DIR__.'/../partials/header.php';

$q = trim($_GET['q'] ?? '');
if ($q !== '') {
  $stmt = $conn->prepare("SELECT * FROM medicines WHERE active=1 AND (name LIKE CONCAT('%',?,'%') OR description LIKE CONCAT('%',?,'%')) ORDER BY created_at DESC");
  $stmt->bind_param("ss",$q,$q);
  $stmt->execute(); $meds = $stmt->get_result();
} else {
  $meds = $conn->query("SELECT * FROM medicines WHERE active=1 ORDER BY created_at DESC");
}
$hasResults = $meds && $meds->num_rows > 0;

$userOpen = [];
if (!empty($_SESSION['user']) && $_SESSION['user']['role']==='user') {
  $uid = (int)$_SESSION['user']['id'];
  $rq = $conn->prepare("SELECT medicine_id FROM restock_requests WHERE user_id=? AND status='open'");
  $rq->bind_param("i",$uid); $rq->execute();
  $rs = $rq->get_result();
  while($x=$rs->fetch_assoc()) { $userOpen[(int)$x['medicine_id']] = true; }
}

$msg = ''; $err = '';
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['add_to_cart'])) {
  if (empty($_SESSION['user']) || $_SESSION['user']['role']!=='user') {
    header('Location: /OneTapMed/auth/login.php?role=user'); exit;
  }
  $mid = (int)$_POST['medicine_id'];
  $qty = max(1,(int)$_POST['qty']);
  $uid = (int)$_SESSION['user']['id'];

  $chk=$conn->prepare("SELECT active FROM medicines WHERE id=?");
  $chk->bind_param("i",$mid); $chk->execute();
  if (($chk->get_result()->fetch_assoc()['active'] ?? 0) != 1) {
    $err="This medicine is not available.";
  } else {
    $stmt = $conn->prepare("SELECT id,quantity FROM cart_items WHERE user_id=? AND medicine_id=?");
    $stmt->bind_param("ii",$uid,$mid); $stmt->execute(); $r=$stmt->get_result();
    if ($row = $r->fetch_assoc()) {
      $newq = $row['quantity'] + $qty;
      $stmt = $conn->prepare("UPDATE cart_items SET quantity=? WHERE id=? AND user_id=?");
      $stmt->bind_param("iii",$newq,$row['id'],$uid); $stmt->execute();
    } else {
      $stmt = $conn->prepare("INSERT INTO cart_items(user_id,medicine_id,quantity) VALUES(?,?,?)");
      $stmt->bind_param("iii",$uid,$mid,$qty); $stmt->execute();
    }
    $msg="Added to cart!";
  }
}
?>
<div class="mb-4 p-4 rounded-4 hero">
  <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
    <div>
      <h2 class="mb-1 fw-bold">Shop Medicines & Devices</h2>
      <div class="opacity-75">Click a product to view its full image and description.</div>
    </div>
    <form class="input-group" method="get" style="max-width:520px">
      <input class="form-control form-control-lg" type="text" name="q" placeholder="Search medicine"
             value="<?=htmlspecialchars($q)?>">
      <button class="btn btn-light btn-lg">Search</button>
    </form>
  </div>
</div>

<?php if ($msg): ?><div class="alert alert-success"><?=$msg?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?=$err?></div><?php endif; ?>

<?php if (!$hasResults): ?>
  <div class="card card-soft">
    <div class="card-body">
      <h5 class="mb-1">No results for “<?=htmlspecialchars($q)?>”.</h5>
      <p class="text-muted mb-3">Can’t find what you need? Tell us and we’ll try to add it.</p>

      <?php if (!empty($_SESSION['user']) && $_SESSION['user']['role']==='user'): ?>
        <form method="post" action="/OneTapMed/user/request_missing.php" class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Medicine name</label>
            <input type="text" class="form-control form-control-lg" name="requested_name" value="<?=htmlspecialchars($q)?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Notes (optional)</label>
            <input type="text" class="form-control" name="notes" placeholder="Brand, strength, pack size…">
          </div>
          <div class="col-12 d-flex gap-2">
            <button class="btn btn-warning">Request this medicine</button>
            <a class="btn btn-soft" href="/OneTapMed/user/browse.php">Show all items</a>
          </div>
        </form>
      <?php else: ?>
        <div class="alert alert-info mb-2">
          Please <a href="/OneTapMed/auth/login.php?role=user">log in</a> as a user to request a medicine.
        </div>
        <a class="btn btn-soft" href="/OneTapMed/user/browse.php">Show all items</a>
      <?php endif; ?>
    </div>
  </div>
<?php else: ?>

<div class="row g-3">
<?php while($m=$meds->fetch_assoc()):
  $inStock = ((int)$m['stock'] > 0);
  $requested = !empty($userOpen[(int)$m['id']]);
?>
  <div class="col-6 col-md-4 col-lg-3">
    <div class="card h-100 card-soft product-card">
      <a href="/OneTapMed/user/product.php?id=<?=$m['id']?>" class="stretched-link">
        <img src="<?=htmlspecialchars($m['image'] ?: '/OneTapMed/assets/placeholder.png')?>"
             class="card-img-top product-img" alt="<?=htmlspecialchars($m['name'])?>">
      </a>
      <div class="card-body d-flex flex-column position-relative">
        <h6 class="card-title mb-1">
          <a href="/OneTapMed/user/product.php?id=<?=$m['id']?>" class="text-reset"><?=htmlspecialchars($m['name'])?></a>
        </h6>
        <div class="small mb-2">
          <span class="badge <?=$inStock ? 'bg-success' : 'bg-secondary'?>">
            <?=$inStock ? 'In stock' : 'Out of stock'?>
          </span>
        </div>
        <div class="small text-muted mb-2">৳ <?=number_format($m['price'],2)?></div>
        <p class="small flex-grow-1"><?=htmlspecialchars(mb_strimwidth($m['description']??'',0,80,'…'))?></p>

        <?php if ($inStock): ?>
          <div class="d-flex gap-2">
            <form method="post" class="d-flex gap-2">
              <input type="hidden" name="medicine_id" value="<?=$m['id']?>">
              <input type="number" name="qty" min="1" value="1" class="form-control form-control-sm" style="max-width:80px">
              <button class="btn btn-primary btn-sm" name="add_to_cart">Add</button>
            </form>
            <a href="/OneTapMed/user/product.php?id=<?=$m['id']?>" class="btn btn-soft btn-sm">View</a>
          </div>
        <?php else: ?>
          <div class="d-flex gap-2">
            <?php if (!empty($_SESSION['user']) && $_SESSION['user']['role']==='user' && $requested): ?>
              <button class="btn btn-outline-secondary btn-sm" disabled>Requested</button>
            <?php else: ?>
              <form method="post" action="/OneTapMed/user/request_stock.php">
                <input type="hidden" name="medicine_id" value="<?=$m['id']?>">
                <button class="btn btn-warning btn-sm">Request</button>
              </form>
            <?php endif; ?>
            <a href="/OneTapMed/user/product.php?id=<?=$m['id']?>" class="btn btn-soft btn-sm">View</a>
          </div>
        <?php endif; ?>

      </div>
    </div>
  </div>
<?php endwhile; ?>
</div>

<?php endif;  ?>
<?php include __DIR__.'/../partials/footer.php'; ?>
