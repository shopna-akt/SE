<?php
include __DIR__.'/../partials/header.php';

$role = $_GET['role'] ?? ($_POST['role'] ?? 'user');
$err = '';
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $identifier = trim($_POST['identifier'] ?? '');
  $password   = $_POST['password'] ?? '';

  if ($role==='user') {
    $stmt = $conn->prepare("SELECT * FROM users WHERE role='user' AND phone=?");
  } else {
    $stmt = $conn->prepare("SELECT * FROM users WHERE role=? AND email=?");
  }
  if ($role==='user') $stmt->bind_param("s",$identifier);
  else $stmt->bind_param("ss",$role,$identifier);
  $stmt->execute(); $res = $stmt->get_result();
  if ($u = $res->fetch_assoc()) {
    if (password_verify($password, $u['password'])) {
      $_SESSION['user'] = $u;
      if ($u['role']==='user') header('Location: /OneTapMed/user/browse.php');
      elseif ($u['role']==='admin') header('Location: /OneTapMed/admin/dashboard.php');
      else header('Location: /OneTapMed/pharmacist/orders.php');
      exit;
    } else $err="Wrong password";
  } else $err="Account not found";
}
?>
<div class="row justify-content-center">
  <div class="col-md-5">
    <h3 class="mb-3">Login (<?=htmlspecialchars($role)?>)</h3>
    <?php if ($err): ?><div class="alert alert-danger"><?=$err?></div><?php endif; ?>
    <form method="post">
      <input type="hidden" name="role" value="<?=htmlspecialchars($role)?>">
      <?php if ($role==='user'): ?>
        <div class="mb-2"><label class="form-label">Phone Number</label><input name="identifier" class="form-control" required></div>
      <?php else: ?>
        <div class="mb-2"><label class="form-label">Email</label><input type="email" name="identifier" class="form-control" required></div>
      <?php endif; ?>
      <div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div>
      <button class="btn btn-primary">Login</button>
      <a class="btn btn-link" href="/OneTapMed/auth/register.php?role=<?=htmlspecialchars($role)?>">Create account</a>
    </form>
    <hr>
    <div>
      <a href="/OneTapMed/auth/login.php?role=user" class="btn btn-outline-secondary btn-sm">User</a>
      <a href="/OneTapMed/auth/login.php?role=admin" class="btn btn-outline-secondary btn-sm">Admin</a>
      <a href="/OneTapMed/auth/login.php?role=pharmacist" class="btn btn-outline-secondary btn-sm">Pharmacist</a>
    </div>
  </div>
</div>
<?php include __DIR__.'/../partials/footer.php'; ?>
