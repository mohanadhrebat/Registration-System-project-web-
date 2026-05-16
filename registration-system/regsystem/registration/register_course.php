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

$checkCompletedSQL = "
SELECT *
FROM completed_courses
WHERE student_id = ?
AND course_id = ?
AND completion_status = 'passed'
";

$checkCompletedStmt = $conn->prepare($checkCompletedSQL);
$checkCompletedStmt->bind_param('ii', $student_id, $course_id);
$checkCompletedStmt->execute();
$result = $checkCompletedStmt->get_result();

if ($result && $result->num_rows > 0) {
    echo json_encode([
        "success" => false,
        "message" => "You already completed this course successfully"
    ]);
    exit;
}

$checkRegistrationSQL = "
SELECT *
FROM registrations
WHERE student_id = ?
AND course_id = ?
";

$checkRegistrationStmt = $conn->prepare($checkRegistrationSQL);
$checkRegistrationStmt->bind_param('ii', $student_id, $course_id);
$checkRegistrationStmt->execute();
$result = $checkRegistrationStmt->get_result();

if ($result && $result->num_rows > 0) {
    echo json_encode([
        "success" => false,
        "message" => "You are already registered in this course"
    ]);
    exit;
}

$capacitySql = "
SELECT capacity
FROM courses
WHERE id = ?
";

$capacityStmt = $conn->prepare($capacitySql);
$capacityStmt->bind_param('i', $course_id);
$capacityStmt->execute();
$result = $capacityStmt->get_result();
$course = $result ? $result->fetch_assoc() : null;

if (!$course) {
    echo json_encode(["success" => false, "message" => "Course not found"]);
    exit;
}

$countSql = "
SELECT COUNT(*) as total
FROM registrations
WHERE course_id = ?
";

$countStmt = $conn->prepare($countSql);
$countStmt->bind_param('i', $course_id);
$countStmt->execute();
$result = $countStmt->get_result();
$count = $result ? $result->fetch_assoc() : ['total' => 0];

if ((int)$count['total'] >= (int)$course['capacity']) {
    echo json_encode([
        "success" => false,
        "message" => "Course is full"
    ]);
    exit;
}

$prerequisiteSql = "
SELECT prerequisite_course_id
FROM course_prerequisites
WHERE course_id = ?
";

$prerequisiteStmt = $conn->prepare($prerequisiteSql);
$prerequisiteStmt->bind_param('i', $course_id);
$prerequisiteStmt->execute();
$result = $prerequisiteStmt->get_result();
$prerequisites = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

foreach ($prerequisites as $prerequisite) {
    $completedSql = "
    SELECT *
    FROM completed_courses
    WHERE student_id = ?
    AND course_id = ?
    AND completion_status = 'passed'
    ";

    $completedStmt = $conn->prepare($completedSql);
    $completed_course_id = (int)$prerequisite["prerequisite_course_id"];
    $completedStmt->bind_param('ii', $student_id, $completed_course_id);
    $completedStmt->execute();
    $res = $completedStmt->get_result();

    if (!$res || $res->num_rows == 0) {
        echo json_encode([
            "success" => false,
            "message" => "You must complete all prerequisites first"
        ]);
        exit;
    }
}

$registerSql = "
INSERT INTO registrations
(student_id, course_id)
VALUES (?, ?)
";

$registerStmt = $conn->prepare($registerSql);
$registerStmt->bind_param('ii', $student_id, $course_id);
$registerStmt->execute();

echo json_encode([
    "success" => true,
    "message" => "Course registered successfully"
]);

?>
