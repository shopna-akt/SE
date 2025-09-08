<?php
include __DIR__.'/../partials/header.php'; require_role('user');

$nums = get_setting($conn, 'pharmacist_numbers', '');
$list = array_values(array_filter(array_map('trim', explode(',', $nums))));
?>
<h3>Consult with Pharmacist</h3>

<div class="card card-soft">
  <div class="card-body">
    <p>Need help from a pharmacist? Click the button to view contact numbers.</p>
    <button class="btn btn-primary" id="revealBtn">Take Consultancy</button>

    <div id="contacts" class="mt-3" style="display:none">
      <?php if (!$list): ?>
        <div class="alert alert-warning">No pharmacist contact numbers configured yet.</div>
      <?php else: ?>
        <h5 class="mb-2">Pharmacist Contact</h5>
        <ul class="list-group">
          <?php foreach($list as $n): ?>
            <li class="list-group-item d-flex justify-content-between align-items-center">
              <span><?=htmlspecialchars($n)?></span>
              <a class="btn btn-sm btn-outline-primary" href="tel:<?=preg_replace('/\s+/','',htmlspecialchars($n))?>">Call</a>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
document.getElementById('revealBtn')?.addEventListener('click', () => {
  document.getElementById('contacts').style.display = 'block';
});
</script>
<?php include __DIR__.'/../partials/footer.php'; ?>
