<?php

require_once "../config/database.php";
require_once "../middleware/admin_only.php";

$course_id = isset($_POST['course_id']) ? (int)$_POST['course_id'] : 0;
$prerequisite_course_id = isset($_POST['prerequisite_course_id']) ? (int)$_POST['prerequisite_course_id'] : 0;

if ($course_id == $prerequisite_course_id) {
    echo json_encode(["message"=>"Course cannot be a prerequisite for itself"]);
    exit;
}

$checkSql = "
SELECT *
FROM course_prerequisites
WHERE course_id = ?
AND prerequisite_course_id = ?
";

$checkStmt = $conn->prepare($checkSql);
$checkStmt->bind_param('ii', $course_id, $prerequisite_course_id);
$checkStmt->execute();
$result = $checkStmt->get_result();
if ($result && $result->num_rows > 0) {
    echo json_encode(["message"=>"Prerequisite already exists"]);
    exit;
}

$sql = "
INSERT INTO course_prerequisites
(course_id, prerequisite_course_id)
VALUES (?, ?)
";

$stmt = $conn->prepare($sql);
$stmt->bind_param('ii', $course_id, $prerequisite_course_id);
$stmt->execute();

echo json_encode(["message"=>"Prerequisite added successfully"]);
?>

