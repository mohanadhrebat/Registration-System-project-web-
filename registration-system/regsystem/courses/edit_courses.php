<?php

session_start();

header("Content-Type: application/json");

require_once "../config/database.php";
require_once "../middleware/admin_only.php";

if(!isset($_SESSION["user_id"])){
    echo json_encode(["message"=>"unauthorized access"]);
    exit;
}

if($_SESSION["user_role"]!=="admin"){
    echo json_encode(["message"=>"unauthorized access"]);
    exit;
}

$id = isset($_POST['id']) ? trim($_POST['id']) : '';
$course_code = isset($_POST['course_code']) ? trim($_POST['course_code']) : '';
$title = isset($_POST['title']) ? trim($_POST['title']) : '';
$description = isset($_POST['description']) ? trim($_POST['description']) : '';
$capacity = isset($_POST['capacity']) ? trim($_POST['capacity']) : '';


if ($id === '' || $course_code === '' || $title === '' || $capacity === '') {
    echo json_encode(["message"=>"missing required fields"]);
    exit;
}

$sql = "UPDATE COURSES SET course_code = ?, title = ?, description = ?, capacity=? WHERE id=? ";
$stmt=$conn->prepare($sql);

$course_code_s = htmlspecialchars($course_code, ENT_QUOTES, 'UTF-8');
$title_s = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
$description_s = htmlspecialchars($description, ENT_QUOTES, 'UTF-8');
$capacity_i = (int)$capacity;
$id_i = (int)$id;

$stmt->bind_param('sssii', $course_code_s, $title_s, $description_s, $capacity_i, $id_i);
$stmt->execute();

echo json_encode(["message"=>"Edited successfully"]);
?>

