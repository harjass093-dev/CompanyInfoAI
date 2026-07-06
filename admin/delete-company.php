<?php
require_once "auth.php";
require_once "../db.php";

$id = (int)($_GET['id'] ?? 0);

if ($id > 0) {

    $stmt = $conn->prepare("
        DELETE FROM companies
        WHERE id = ?
    ");

    $stmt->bind_param("i", $id);
    $stmt->execute();
}

header("Location: companies.php");
exit;
?>