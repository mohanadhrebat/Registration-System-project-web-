<?php

require_once "../config/database.php";
require_once "../middleware/admin_only.php";

header("Content-Type: application/json");

$course_id = isset($_POST['course_id']) ? (int)$_POST['course_id'] : 0;
$pre_id = isset($_POST['pre_id']) ? (int)$_POST['pre_id'] : 0;
$pre_id = isset($_POST['prerequisite_course_id']) ? (int)$_POST['prerequisite_course_id'] : $pre_id;
$id = isset($_POST['id']) ? $_POST['id'] : '';

if ($id !== '' && strpos($id, '-') !== false) {
    $parts = explode('-', $id, 2);
    $course_id = isset($parts[0]) ? (int)$parts[0] : 0;
    $pre_id = isset($parts[1]) ? (int)$parts[1] : 0;
}

if ($course_id <= 0 || $pre_id <= 0) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid prerequisite selected"
    ]);
    exit;
}

$sql = "DELETE FROM course_prerequisites 
        WHERE course_id = ? AND prerequisite_course_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param('ii', $course_id, $pre_id);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    echo json_encode([
        "success" => true,
        "message" => "Prerequisite deleted successfully"
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => "No prerequisite found to delete"
    ]);
}

?>

