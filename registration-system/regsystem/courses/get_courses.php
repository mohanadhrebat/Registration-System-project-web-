<?php

require_once "../middleware/admin_only.php";

$sql = "SELECT * FROM courses";
$stmt = $conn->prepare($sql);
$stmt->execute();
$result = $stmt->get_result();
$courses = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

foreach ($courses as &$course ) {
    $course['course_code'] = htmlspecialchars($course['course_code']);
    $course['title'] = htmlspecialchars($course['title']);
    $course['description'] = htmlspecialchars($course['description']);
}

echo json_encode([
    "success" => true,
    "courses" => $courses
]);

?>

