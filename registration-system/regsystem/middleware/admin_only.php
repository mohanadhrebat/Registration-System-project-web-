<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] !== "admin") {
    if ($_SERVER["REQUEST_METHOD"] === "GET") {
        header("Location: /Backend/auth/login.php");
    } else {
        header("Content-Type: application/json");
        echo json_encode(["message" => "unauthorized access"]);
    }
    exit;
}

