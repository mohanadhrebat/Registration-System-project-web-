<?php

require_once "../config/database.php";
require_once "../middleware/admin_only.php";

$course_code = isset($_POST['course_code']) ? $_POST['course_code'] : '';
$title = isset($_POST['title']) ? $_POST['title'] : '';
$description = isset($_POST['description']) ? $_POST['description'] : '';
$capacity = isset($_POST['capacity']) ? $_POST['capacity'] : '';

$course_code = trim($course_code);
$title = trim($title);
$desc = trim($description);

header("Content-Type: application/json");

if(empty($course_code)) {
    echo json_encode([
        "success" => false,
        "message" => "Course code is required"
    ]);
    exit;
}

if(strlen($course_code) > 20) {
    echo json_encode([
        "success" => false,
        "message" => "Course code cannot exceed 20 characters"
    ]);
    exit;
}

if(empty($title)) {
    echo json_encode([
        "success" => false,
        "message" => "Course title is required"
    ]);
    exit;
}

if(strlen($title) > 100) {
    echo json_encode([
        "success" => false,
        "message" => "Course title cannot exceed 100 characters"
    ]);
    exit;
}

if(empty($capacity)) {
    echo json_encode([
        "success" => false,
        "message" => "Capacity is required"
    ]);
    exit;
}

if(!is_numeric($capacity) || (int)$capacity < 1) {
    echo json_encode([
        "success" => false,
        "message" => "Capacity must be a positive number"
    ]);
    exit;
}

$course_code = trim(htmlspecialchars($course_code, ENT_QUOTES, 'UTF-8'));
$title = trim(htmlspecialchars($title, ENT_QUOTES, 'UTF-8'));
$desc = trim(htmlspecialchars($desc ?? '', ENT_QUOTES, 'UTF-8'));
$capacity = (int)$capacity;

$checkSql = "SELECT course_code FROM courses WHERE course_code = ?";
$checkStmt = $conn->prepare($checkSql);
$checkStmt->bind_param('s', $course_code);
$checkStmt->execute();
$result = $checkStmt->get_result();

if ($result && $result->num_rows > 0) {
    echo json_encode([
        "success" => false,
        "message" => "Course code already exists"
    ]);
    exit;
}

$insertSql = "INSERT INTO courses (course_code, title, description, capacity, created_at) 
              VALUES (?, ?, ?, ?, NOW())";
$insertStmt = $conn->prepare($insertSql);
$insertStmt->bind_param('sssi', $course_code, $title, $desc, $capacity);

if($insertStmt->execute()) {
    echo json_encode([
        "success" => true,
        "message" => "Course created successfully",
        "course_id" => $conn->insert_id,
        "course_code" => $course_code
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => "Failed to create course"
    ]);
}
?>

