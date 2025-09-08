<?php
include __DIR__ . '/../partials/header.php';
require_role('user');

$uid  = (int)($_SESSION['user']['id'] ?? 0);
$name = trim($_POST['requested_name'] ?? '');
$notes = trim($_POST['notes'] ?? '');

if ($name === '') {
  echo '<div class="alert alert-danger">Please enter a medicine name.</div>';
  echo '<a class="btn btn-primary mt-2" href="/OneTapMed/user/browse.php">Back to Shop</a>';
  include __DIR__ . '/../partials/footer.php'; exit;
}

/* prevent duplicate OPEN requests for same user+name */
$chk = $conn->prepare("SELECT id FROM missing_requests WHERE user_id=? AND requested_name=? AND status='open' LIMIT 1");
$chk->bind_param("is", $uid, $name); $chk->execute();
if ($chk->get_result()->fetch_assoc()) {
  echo '<div class="alert alert-info">You already requested this medicine. We\'ll try to add it soon.</div>';
  echo '<a class="btn btn-primary mt-2" href="/OneTapMed/user/browse.php?q=' . urlencode($name) . '">Back to Shop</a>';
  include __DIR__ . '/../partials/footer.php'; exit;
}

$ins = $conn->prepare("INSERT INTO missing_requests (user_id, requested_name, notes) VALUES (?,?,?)");
$ins->bind_param("iss", $uid, $name, $notes);
if ($ins->execute()) {
  echo '<div class="alert alert-success">Thanks! Your request has been submitted.</div>';
} else {
  echo '<div class="alert alert-danger">Could not submit request: ' . htmlspecialchars($conn->error) . '</div>';
}
echo '<a class="btn btn-primary mt-2" href="/OneTapMed/user/browse.php?q=' . urlencode($name) . '">Back to Shop</a>';

include __DIR__ . '/../partials/footer.php';
