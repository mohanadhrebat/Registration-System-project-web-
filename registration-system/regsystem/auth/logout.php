<?php

session_start();

session_unset();

session_destroy();

if ($_SERVER["REQUEST_METHOD"] === "GET") {
    header("Location: login.php");
    exit;
}

header("Content-Type: application/json");

echo json_encode([
    "success" => true,
    "message" => "Logged out successfully"
]);
