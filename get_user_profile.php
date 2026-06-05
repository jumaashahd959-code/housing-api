<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
include 'db.php';

$user_id = $_GET['user_id'] ?? 0;

$stmt = $conn->prepare("SELECT id, name, email, phone_num, gender, Account_type FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if ($user) {
    echo json_encode(["status" => true, "data" => $user]);
} else {
    echo json_encode(["status" => false, "message" => "User not found"]);
}
?>