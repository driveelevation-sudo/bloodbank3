<?php
// api/delete_donor.php
require_once '../db.php';
$conn = getDBConnection();
$id = (int)($_GET['id'] ?? 0);
if ($id) {
    $stmt = $conn->prepare("DELETE FROM donors WHERE id=?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
}
$conn->close();
header('Location: ../donors.php');
exit;
