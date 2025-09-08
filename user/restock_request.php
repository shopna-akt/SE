<?php
// OneTapMed/user/restock_request.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../config/db.php';

// Accept POST only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: /OneTapMed/user/browse.php');
  exit;
}

// Must be logged in as a regular user
if (empty($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'user') {
  header('Location: /OneTapMed/auth/login.php?role=user');
  exit;
}

$uid = (int)$_SESSION['user']['id'];
$mid = isset($_POST['medicine_id']) ? (int)$_POST['medicine_id'] : 0;

if ($mid <= 0) {
  header('Location: /OneTapMed/user/browse.php?msg=badreq');
  exit;
}

// Ensure the medicine exists
$chk = $conn->prepare("SELECT id FROM medicines WHERE id=? LIMIT 1");
$chk->bind_param("i", $mid);
$chk->execute();
if (!$chk->get_result()->fetch_assoc()) {
  header('Location: /OneTapMed/user/browse.php?msg=missing');
  exit;
}

// Insert the request or refresh timestamp if an open request already exists
$ins = $conn->prepare("
  INSERT INTO restock_requests (user_id, medicine_id, status)
  VALUES (?, ?, 'open')
  ON DUPLICATE KEY UPDATE created_at = NOW()
");
$ins->bind_param("ii", $uid, $mid);
$ok = $ins->execute();

// back to the product page with a tiny flag
header("Location: /OneTapMed/user/product.php?id={$mid}&restock=" . ($ok ? "1" : "0"));
exit;
