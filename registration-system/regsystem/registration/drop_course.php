<?php

require_once "../middleware/auth.php";
require_once "../config/database.php";

$student_id = $_SESSION["user_id"];
$course_id = isset($_POST['course_id']) ? (int)$_POST['course_id'] : 0;

header("Content-Type: application/json");

if ($course_id <= 0) {
    echo json_encode(["success" => false, "message" => "course_id is required"]);
    exit;
}

$sql = "
DELETE FROM registrations
WHERE student_id = ?
AND course_id = ?
";

$stmt = $conn->prepare($sql);
$stmt->bind_param('ii', $student_id, $course_id);
$stmt->execute();

echo json_encode([
    "success" => true,
    "message" => "Course dropped successfully"
]);

?>
