<?php
include __DIR__.'/../partials/header.php'; require_role('admin');

$notice = '';
if ($_SERVER['REQUEST_METHOD']==='POST') {
  set_setting($conn, 'pharmacist_numbers', trim($_POST['pharmacist_numbers'] ?? ''));
  set_setting($conn, 'bkash_numbers', trim($_POST['bkash_numbers'] ?? ''));
  set_setting($conn, 'nagad_numbers', trim($_POST['nagad_numbers'] ?? ''));
  $notice = 'Settings saved.';
}

$pharmacists = get_setting($conn, 'pharmacist_numbers', '');
$bkash       = get_setting($conn, 'bkash_numbers', '');
$nagad       = get_setting($conn, 'nagad_numbers', '');
?>
<h3>Settings</h3>
<?php if ($notice): ?><div class="alert alert-success"><?=$notice?></div><?php endif; ?>
<form method="post" class="card card-soft">
  <div class="card-body">
    <div class="mb-3">
      <label class="form-label">Pharmacist Contact Numbers</label>
      <textarea name="pharmacist_numbers" class="form-control" rows="2"
        placeholder="Comma separated e.g. 01711..., 01822..."><?=htmlspecialchars($pharmacists)?></textarea>
      <div class="form-text">Shown to users after they click “Take Consultancy”.</div>
    </div>
    <div class="mb-3">
      <label class="form-label">bKash Numbers</label>
      <textarea name="bkash_numbers" class="form-control" rows="2"
        placeholder="Comma separated"><?=htmlspecialchars($bkash)?></textarea>
    </div>
    <div class="mb-3">
      <label class="form-label">Nagad Numbers</label>
      <textarea name="nagad_numbers" class="form-control" rows="2"
        placeholder="Comma separated"><?=htmlspecialchars($nagad)?></textarea>
    </div>
    <button class="btn btn-primary">Save Settings</button>
  </div>
</form>
<?php include __DIR__.'/../partials/footer.php'; ?>
