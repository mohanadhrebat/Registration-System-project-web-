<?php

session_start();

header("Content-Type: application/json");

require_once "../config/database.php";
require_once "../middleware/admin_only.php";

if (!isset($_SESSION["user_id"])) {
    echo json_encode(["message"=>"unauthorized access"]);
    exit;
}

if ($_SESSION["user_role"] !== "admin") {
   echo json_encode(["message"=>"unauthorized access"]);
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

$sql = "DELETE FROM courses WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $id);
$stmt->execute();
?>