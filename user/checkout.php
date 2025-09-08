<?php
include __DIR__.'/../partials/header.php'; require_role('user');
$uid = (int)$_SESSION['user']['id'];

function split_nums($s) {
  return array_values(array_filter(array_map('trim', explode(',', $s))));
}

$bkashNums = split_nums(get_setting($conn, 'bkash_numbers', ''));
$nagadNums = split_nums(get_setting($conn, 'nagad_numbers', ''));

$items = $conn->query("
  SELECT c.id cid, c.quantity, m.id mid, m.name, m.price, m.stock
  FROM cart_items c JOIN medicines m ON m.id=c.medicine_id
  WHERE c.user_id=$uid
");
$total=0; $arr=[];
while($r=$items->fetch_assoc()){ $arr[]=$r; $total += $r['quantity']*$r['price']; }

if (!$arr) {
  echo '<h3>Checkout</h3><div class="alert alert-info">Your cart is empty.</div>';
  include __DIR__.'/../partials/footer.php'; exit;
}

$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD']==='POST') {
  $method = $_POST['payment_method'] ?? 'cod';
  $payNum = null;
  if ($method==='bkash') { $payNum = $_POST['bkash_selected'] ?? null; }
  if ($method==='nagad') { $payNum = $_POST['nagad_selected'] ?? null; }
  if (($method==='bkash' && !$payNum) || ($method==='nagad' && !$payNum)) {
    $error = 'Please choose a number for the selected payment method.';
  }

  if (!$error) {
    $conn->begin_transaction();
    try {
      $items = $conn->query("
        SELECT c.quantity, m.id mid, m.price
        FROM cart_items c JOIN medicines m ON m.id=c.medicine_id
        WHERE c.user_id=$uid FOR UPDATE
      ");
      $total = 0; $rows=[];
      while($x=$items->fetch_assoc()){ $rows[]=$x; $total += $x['quantity']*$x['price']; }
      if (!$rows) throw new Exception("Cart is empty.");

      $stmt=$conn->prepare("INSERT INTO orders(user_id,total,payment_method,payment_number) VALUES(?,?,?,?)");
      $stmt->bind_param("idss",$uid,$total,$method,$payNum); $stmt->execute();
      $oid = $stmt->insert_id;

      $oi=$conn->prepare("INSERT INTO order_items(order_id,medicine_id,quantity,price) VALUES(?,?,?,?)");
      foreach($rows as $a){ $oi->bind_param("iiid",$oid,$a['mid'],$a['quantity'],$a['price']); $oi->execute(); }

      $conn->query("DELETE FROM cart_items WHERE user_id=$uid");
      $conn->commit();
      $success = $oid;
    } catch(Exception $e) {
      $conn->rollback();
      $error = $e->getMessage();
    }
  }
}
?>
<h3>Checkout</h3>

<?php if ($success): ?>
  <div class="alert alert-success">
    Order #<?=$success?> placed! Status: <strong>pending</strong>.
  </div>
  <a href="/OneTapMed/user/orders.php" class="btn btn-primary">View My Orders</a>
  <?php include __DIR__.'/../partials/footer.php'; exit; ?>
<?php endif; ?>

<?php if ($error): ?><div class="alert alert-danger"><?=$error?></div><?php endif; ?>

<div class="card mb-3">
  <div class="card-body">
    <h5 class="mb-3">Order Summary</h5>
    <ul class="mb-2">
      <?php foreach($arr as $a): ?>
        <li><?=htmlspecialchars($a['name'])?> × <?=$a['quantity']?> — ৳ <?=number_format($a['price'],2)?></li>
      <?php endforeach; ?>
    </ul>
    <div class="h5">Total: ৳ <?=number_format($total,2)?></div>
  </div>
</div>

<form method="post" class="card">
  <div class="card-body">
    <h5 class="mb-3">Choose payment method</h5>

    <div class="form-check mb-2">
      <input class="form-check-input" type="radio" name="payment_method" value="bkash" id="pmBkash">
      <label class="form-check-label" for="pmBkash">Pay with <strong>bKash</strong></label>
    </div>
    <div id="bkashBlock" class="ms-4 mb-3" style="display:none">
      <?php if (!$bkashNums): ?>
        <div class="text-muted">No bKash numbers configured.</div>
      <?php else: foreach($bkashNums as $i=>$n): ?>
        <div class="form-check">
          <input class="form-check-input" type="radio" name="bkash_selected" value="<?=htmlspecialchars($n)?>" id="bk<?=$i?>">
          <label class="form-check-label" for="bk<?=$i?>"><?=htmlspecialchars($n)?></label>
        </div>
      <?php endforeach; endif; ?>
    </div>

    <div class="form-check mb-2">
      <input class="form-check-input" type="radio" name="payment_method" value="nagad" id="pmNagad">
      <label class="form-check-label" for="pmNagad">Pay with <strong>Nagad</strong></label>
    </div>
    <div id="nagadBlock" class="ms-4 mb-3" style="display:none">
      <?php if (!$nagadNums): ?>
        <div class="text-muted">No Nagad numbers configured.</div>
      <?php else: foreach($nagadNums as $i=>$n): ?>
        <div class="form-check">
          <input class="form-check-input" type="radio" name="nagad_selected" value="<?=htmlspecialchars($n)?>" id="ng<?=$i?>">
          <label class="form-check-label" for="ng<?=$i?>"><?=htmlspecialchars($n)?></label>
        </div>
      <?php endforeach; endif; ?>
    </div>

    <div class="form-check mb-3">
      <input class="form-check-input" type="radio" name="payment_method" value="cod" id="pmCOD" checked>
      <label class="form-check-label" for="pmCOD"><strong>Cash on Delivery</strong></label>
    </div>

    <button class="btn btn-success">Place Order</button>
  </div>
</form>

<script>
const pmBkash = document.getElementById('pmBkash');
const pmNagad = document.getElementById('pmNagad');
const pmCOD   = document.getElementById('pmCOD');
const bkashBlock = document.getElementById('bkashBlock');
const nagadBlock = document.getElementById('nagadBlock');

function refreshBlocks() {
  bkashBlock.style.display = pmBkash.checked ? 'block' : 'none';
  nagadBlock.style.display = pmNagad.checked ? 'block' : 'none';
}
[pmBkash, pmNagad, pmCOD].forEach(el => el?.addEventListener('change', refreshBlocks));
refreshBlocks();
</script>

<?php include __DIR__.'/../partials/footer.php'; ?>
