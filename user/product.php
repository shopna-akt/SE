<?php
include __DIR__.'/../partials/header.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = $conn->prepare("SELECT * FROM medicines WHERE id=?");
$stmt->bind_param("i",$id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

if (!$product) {
  http_response_code(404);
  echo '<div class="alert alert-danger">Product not found.</div>';
  include __DIR__.'/../partials/footer.php'; exit;
}

$notice = ''; $err = '';
$active  = (int)($product['active'] ?? 1) === 1;
$inStock = ((int)$product['stock'] > 0) && $active;

if (isset($_GET['restock'])) {
  if ($_GET['restock'] === '1') $notice = 'Thanks! We recorded your restock request.';
  else                         $err    = 'We couldn’t record the request. Please try again.';
}

$requested = false;
if (!empty($_SESSION['user']) && $_SESSION['user']['role']==='user') {
  $uid = (int)$_SESSION['user']['id'];
  $q = $conn->prepare("SELECT 1 FROM restock_requests WHERE user_id=? AND medicine_id=? AND status='open' LIMIT 1");
  $q->bind_param("ii",$uid,$id); $q->execute();
  $requested = (bool)$q->get_result()->fetch_row();
}

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['add_to_cart'])) {
  if (empty($_SESSION['user']) || $_SESSION['user']['role']!=='user') {
    header('Location: /OneTapMed/auth/login.php?role=user'); exit;
  }
  if (!$inStock) {
    $err = 'This medicine is currently unavailable.';
  } else {
    $uid = (int)$_SESSION['user']['id'];
    $qty = max(1,(int)($_POST['qty'] ?? 1));
    $mid = (int)$product['id'];

    $q=$conn->prepare("SELECT id,quantity FROM cart_items WHERE user_id=? AND medicine_id=?");
    $q->bind_param("ii",$uid,$mid); $q->execute();
    $res=$q->get_result();
    if ($row=$res->fetch_assoc()){
      $newq=$row['quantity']+$qty;
      $u=$conn->prepare("UPDATE cart_items SET quantity=? WHERE id=? AND user_id=?");
      $u->bind_param("iii",$newq,$row['id'],$uid); $u->execute();
    } else {
      $i=$conn->prepare("INSERT INTO cart_items(user_id,medicine_id,quantity) VALUES(?,?,?)");
      $i->bind_param("iii",$uid,$mid,$qty); $i->execute();
    }
    $notice='Added to cart!';
  }
}
?>
<div class="row g-4">
  <div class="col-lg-6">
    <div class="card card-soft">
      <div class="ratio ratio-4x3 product-hero">
        <img src="<?=htmlspecialchars($product['image'] ?: '/OneTapMed/assets/placeholder.png')?>"
             alt="<?=htmlspecialchars($product['name'])?>" class="w-100 h-100" style="object-fit:cover; border-radius:14px">
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card card-soft">
      <div class="card-body">
        <div class="d-flex align-items-start justify-content-between gap-3">
          <div>
            <h2 class="mb-1"><?=htmlspecialchars($product['name'])?></h2>
            <div class="mb-2">
              <?php if (!$active): ?>
                <span class="badge bg-secondary">Unavailable</span>
              <?php else: ?>
                <span class="badge <?=$inStock ? 'bg-success' : 'bg-secondary'?>"><?=$inStock ? 'In stock' : 'Out of stock'?></span>
              <?php endif; ?>
            </div>
          </div>
          <div class="display-6">৳ <?=number_format($product['price'],2)?></div>
        </div>

        <?php if ($notice): ?><div class="alert alert-success mt-3"><?=$notice?></div><?php endif; ?>
        <?php if ($err):    ?><div class="alert alert-danger mt-3"><?=$err?></div><?php endif; ?>

        <hr>
        <h6 class="text-muted mb-2">Description</h6>
        <p class="mb-4" style="white-space:pre-wrap"><?=htmlspecialchars($product['description'] ?? 'No description.')?></p>

        <?php if ($inStock): ?>
          <form method="post" class="d-flex gap-2 align-items-center">
            <input type="number" min="1" name="qty" value="1" class="form-control" style="max-width:120px">
            <button class="btn btn-primary btn-lg" name="add_to_cart">Add to cart</button>
            <a href="/OneTapMed/user/browse.php" class="btn btn-soft">Back to Shop</a>
          </form>
        <?php else: ?>
          <div class="d-flex gap-2 align-items-center">
            <?php if (!empty($_SESSION['user']) && $_SESSION['user']['role']==='user'): ?>
              <?php if ($requested): ?>
                <button class="btn btn-outline-secondary btn-lg" disabled>Requested</button>
              <?php else: ?>
                <form method="post" action="/OneTapMed/user/restock_request.php" class="d-inline">
                  <input type="hidden" name="medicine_id" value="<?=$product['id']?>">
                  <button class="btn btn-warning btn-lg">Request Restock</button>
                </form>
              <?php endif; ?>
            <?php else: ?>
              <a class="btn btn-outline-primary btn-lg" href="/OneTapMed/auth/login.php?role=user">Log in to request</a>
            <?php endif; ?>
            <a href="/OneTapMed/user/browse.php" class="btn btn-soft">Back to Shop</a>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php
$rel=$conn->prepare("SELECT id,name,price,image,stock,active FROM medicines WHERE id<>? AND active=1 ORDER BY created_at DESC LIMIT 4");
$rel->bind_param("i",$id); $rel->execute();
$related = $rel->get_result();
if ($related && $related->num_rows): ?>
  <h4 class="mt-5 mb-3">You might also like</h4>
  <div class="row g-3">
    <?php while($m=$related->fetch_assoc()): $ok = ((int)$m['stock']>0); ?>
      <div class="col-6 col-md-3">
        <div class="card h-100 product-card">
          <a href="/OneTapMed/user/product.php?id=<?=$m['id']?>" class="stretched-link">
            <img src="<?=htmlspecialchars($m['image'] ?: '/OneTapMed/assets/placeholder.png')?>"
                 class="card-img-top product-img" alt="<?=htmlspecialchars($m['name'])?>">
          </a>
          <div class="card-body">
            <div class="small mb-1">
              <span class="badge <?=$ok?'bg-success':'bg-secondary'?>"><?=$ok?'In stock':'Out of stock'?></span>
            </div>
            <div class="fw-semibold mb-1" style="min-height:2.2em"><?=htmlspecialchars($m['name'])?></div>
            <div class="small text-muted">৳ <?=number_format($m['price'],2)?></div>
          </div>
        </div>
      </div>
    <?php endwhile; ?>
  </div>
<?php endif; ?>

<?php include __DIR__.'/../partials/footer.php'; ?>
