<?php

require_once "../middleware/admin_only.php";
require_once "../config/database.php";

$course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;

$sql = "SELECT c.* 
        FROM course_prerequisites cp
        INNER JOIN courses c ON cp.prerequisite_course_id = c.id
        WHERE cp.course_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $course_id);
$stmt->execute();
$result = $stmt->get_result();
$pres = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

foreach ($pres as &$course) {
    $course['course_code'] = htmlspecialchars($course['course_code']);
    $course['title'] = htmlspecialchars($course['title']);
    $course['description'] = htmlspecialchars($course['description']);
}

echo json_encode([
    "success" => true,
    "courses" => $pres
]);

?>

