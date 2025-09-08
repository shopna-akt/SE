<?php
include __DIR__.'/../partials/header.php';

$role = $_GET['role'] ?? ($_POST['role'] ?? 'user'); 
$errors = [];
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $name = trim($_POST['name'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $phone = trim($_POST['phone'] ?? '');
  $address = trim($_POST['address'] ?? '');
  $password = $_POST['password'] ?? '';
  $confirm = $_POST['confirm'] ?? '';

  if ($role==='user') {
    if ($phone==='') $errors[] = "Phone is required for user registration.";
    if ($address==='') $errors[] = "Address is required.";
  } else { 
    if ($email==='') $errors[] = "Email is required for admin/pharmacist registration.";
  }
  if ($password==='' || $confirm==='') $errors[] = "Password and Confirm Password are required.";
  if ($password !== $confirm) $errors[] = "Passwords do not match.";

  if (!$errors) {
    if ($email!=='') {
      $stmt = $conn->prepare("SELECT id FROM users WHERE email=?");
      $stmt->bind_param("s",$email); $stmt->execute();
      if ($stmt->get_result()->num_rows) $errors[] = "Email already in use.";
    }
    if ($phone!=='') {
      $stmt = $conn->prepare("SELECT id FROM users WHERE phone=?");
      $stmt->bind_param("s",$phone); $stmt->execute();
      if ($stmt->get_result()->num_rows) $errors[] = "Phone already in use.";
    }
  }

  if (!$errors) {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users(role,name,email,phone,address,password) VALUES(?,?,?,?,?,?)");
    $stmt->bind_param("ssssss",$role,$name,$email,$phone,$address,$hash);
    if ($stmt->execute()) {
      $_SESSION['user'] = [
        'id'=>$stmt->insert_id,'role'=>$role,'name'=>$name,'email'=>$email,'phone'=>$phone,'address'=>$address
      ];
      if ($role==='user') header('Location: /OneTapMed/user/browse.php');
      elseif ($role==='admin') header('Location: /OneTapMed/admin/dashboard.php');
      else header('Location: /OneTapMed/pharmacist/orders.php');
      exit;
    } else { $errors[]="Registration failed."; }
  }
}
?>
<div class="row justify-content-center">
  <div class="col-md-6">
    <h3 class="mb-3">Register (<?=htmlspecialchars($role)?>)</h3>
    <?php if ($errors): ?>
      <div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e) echo "<li>".htmlspecialchars($e)."</li>"; ?></ul></div>
    <?php endif; ?>
    <form method="post">
      <input type="hidden" name="role" value="<?=htmlspecialchars($role)?>">
      <div class="mb-2"><label class="form-label">Name</label><input name="name" class="form-control" required></div>
      <?php if ($role!=='user'): ?>
        <div class="mb-2"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required></div>
      <?php else: ?>
        <div class="mb-2"><label class="form-label">Phone</label><input name="phone" class="form-control" required></div>
        <div class="mb-2"><label class="form-label">Address</label><textarea name="address" class="form-control" required></textarea></div>
        <div class="mb-2"><label class="form-label">Email (optional)</label><input type="email" name="email" class="form-control"></div>
      <?php endif; ?>
      <?php if ($role!=='user'): ?>
        <div class="mb-2"><label class="form-label">Phone (optional)</label><input name="phone" class="form-control"></div>
      <?php endif; ?>
      <div class="mb-2"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div>
      <div class="mb-3"><label class="form-label">Confirm Password</label><input type="password" name="confirm" class="form-control" required></div>
      <button class="btn btn-primary">Create Account</button>
      <a class="btn btn-link" href="/OneTapMed/auth/login.php?role=<?=htmlspecialchars($role)?>">Already have an account?</a>
    </form>
    <hr>
    <div>
      <a href="/OneTapMed/auth/register.php?role=user" class="btn btn-outline-secondary btn-sm">Register as User</a>
      <a href="/OneTapMed/auth/register.php?role=admin" class="btn btn-outline-secondary btn-sm">Register as Admin</a>
      <a href="/OneTapMed/auth/register.php?role=pharmacist" class="btn btn-outline-secondary btn-sm">Register as Pharmacist</a>
    </div>
  </div>
</div>
<?php include __DIR__.'/../partials/footer.php'; ?>
