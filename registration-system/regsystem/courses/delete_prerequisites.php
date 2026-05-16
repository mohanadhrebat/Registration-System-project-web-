<?php

require_once "../config/database.php";
require_once "../middleware/admin_only.php";

$course_id = isset($_POST['course_id']) ? (int)$_POST['course_id'] : 0;
$pre_id = isset($_POST['pre_id']) ? (int)$_POST['pre_id'] : 0;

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

