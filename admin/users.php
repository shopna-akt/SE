<?php
include __DIR__.'/../partials/header.php'; require_role('admin');
$users = $conn->query("SELECT id,name,phone,address,created_at FROM users WHERE role='user' ORDER BY id DESC");
?>
<h3>Registered Users</h3>
<table class="table table-striped">
  <thead><tr><th>ID</th><th>Name</th><th>Phone</th><th>Address</th><th>Joined</th></tr></thead>
  <tbody>
  <?php while($u=$users->fetch_assoc()): ?>
    <tr>
      <td><?=$u['id']?></td><td><?=htmlspecialchars($u['name'])?></td>
      <td><?=htmlspecialchars($u['phone'])?></td><td><?=htmlspecialchars($u['address'])?></td>
      <td><?=$u['created_at']?></td>
    </tr>
  <?php endwhile; ?>
  </tbody>
</table>
<?php include __DIR__.'/../partials/footer.php'; ?>
