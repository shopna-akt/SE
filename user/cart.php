<?php
include __DIR__.'/../partials/header.php'; require_role('user');
$uid = (int)$_SESSION['user']['id'];

if (isset($_POST['update'])) {
  foreach($_POST['qty'] as $id=>$q) {
    $q = max(0,(int)$q);
    if ($q===0) $conn->query("DELETE FROM cart_items WHERE id=".(int)$id." AND user_id=".$uid);
    else {
      $stmt=$conn->prepare("UPDATE cart_items SET quantity=? WHERE id=? AND user_id=?");
      $stmt->bind_param("iii",$q,$id,$uid); $stmt->execute();
    }
  }
}
if (isset($_POST['clear'])) {
  $conn->query("DELETE FROM cart_items WHERE user_id=".$uid);
}
$items = $conn->query("
  SELECT c.id cid, c.quantity, m.*
  FROM cart_items c JOIN medicines m ON m.id=c.medicine_id
  WHERE c.user_id=$uid
");
$total=0; $rows=[];
while($r=$items->fetch_assoc()){ $rows[]=$r; $total += $r['quantity']*$r['price']; }
?>
<h3>My Cart</h3>
<form method="post">
<table class="table align-middle">
  <thead><tr><th>Item</th><th style="width:120px">Qty</th><th>Price</th><th>Subtotal</th></tr></thead>
  <tbody>
  <?php foreach($rows as $r): ?>
    <tr>
      <td><?=htmlspecialchars($r['name'])?></td>
      <td><input type="number" class="form-control" name="qty[<?=$r['cid']?>]" min="0" value="<?=$r['quantity']?>"></td>
      <td>৳ <?=number_format($r['price'],2)?></td>
      <td>৳ <?=number_format($r['price']*$r['quantity'],2)?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<div class="d-flex justify-content-between">
  <div>
    <button name="update" class="btn btn-secondary">Update Cart</button>
    <button name="clear" class="btn btn-outline-danger">Clear</button>
  </div>
  <div class="h5">Total: ৳ <?=number_format($total,2)?></div>
</div>
</form>
<div class="text-end mt-3">
  <a class="btn btn-success <?= $total<=0?'disabled':'' ?>" href="/OneTapMed/user/checkout.php">Proceed to Checkout</a>
</div>
<?php include __DIR__.'/../partials/footer.php'; ?>
