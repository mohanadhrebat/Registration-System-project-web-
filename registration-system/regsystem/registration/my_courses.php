<?php

require_once "../middleware/auth.php";
require_once "../config/database.php";

$std_id = $_SESSION["user_id"];

header("Content-Type: application/json");

$sql = "SELECT c.course_code, c.title, c.description 
        FROM registrations r
        INNER JOIN courses c ON r.course_id = c.id
        WHERE r.student_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $std_id);
$stmt->execute();
$result = $stmt->get_result();
$courses = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

foreach ($courses as &$course) {
    $course['course_code'] = htmlspecialchars($course['course_code']);
    $course['title'] = htmlspecialchars($course['title']);
    $course['description'] = htmlspecialchars($course['description']);
}

echo json_encode([
    "success" => true,
    "courses" => $courses
]);

?>
