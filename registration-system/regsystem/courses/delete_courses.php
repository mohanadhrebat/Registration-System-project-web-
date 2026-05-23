<?php

session_start();

header("Content-Type: application/json");

require_once "../config/database.php";
require_once "../middleware/admin_only.php";

if (!isset($_SESSION["user_id"])) {
    echo json_encode(["success" => false, "message"=>"unauthorized access"]);
    exit;
}

if ($_SESSION["user_role"] !== "admin") {
   echo json_encode(["success" => false, "message"=>"unauthorized access"]);
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$id = isset($_POST['course_id']) ? (int)$_POST['course_id'] : $id;

if ($id <= 0) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid course selected"
    ]);
    exit;
}

try {
    $sql = "DELETE FROM courses WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $id);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        echo json_encode([
            "success" => true,
            "message" => "Course deleted successfully"
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "Course not found"
        ]);
    }
} catch (mysqli_sql_exception $exception) {
    echo json_encode([
        "success" => false,
        "message" => "This course cannot be deleted because it has related records"
    ]);
}
?>
