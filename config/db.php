<?php
$DB_HOST = "localhost";
$DB_USER = "root";
$DB_PASS = "";
$DB_NAME = "onetapmed";

$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($conn->connect_error) {
  die("Database connection failed: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");
function get_setting($conn, $key, $default='') {
  $stmt = $conn->prepare("SELECT value FROM settings WHERE `key`=?");
  $stmt->bind_param("s",$key); $stmt->execute();
  $res = $stmt->get_result();
  if ($row = $res->fetch_assoc()) return $row['value'];
  return $default;
}
function set_setting($conn, $key, $value) {
  $stmt = $conn->prepare("INSERT INTO settings(`key`,`value`) VALUES(?,?)
                          ON DUPLICATE KEY UPDATE value=VALUES(value)");
  $stmt->bind_param("ss",$key,$value); $stmt->execute();
}
?>
