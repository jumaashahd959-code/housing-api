<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Content-Type: application/json");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
 
include "db.php";
 
$email    = $_POST['email']    ?? '';
$password = $_POST['password'] ?? '';
 
if ($email == '' || $password == '') {
    echo json_encode(["status" => false, "message" => "Missing data"]);
    exit;
}
 
$stmt = $conn->prepare("SELECT * FROM users WHERE email = ? AND password = ?");
$stmt->bind_param("ss", $email, $password);
$stmt->execute();
$result = $stmt->get_result();
 
if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    unset($user['password']);
    echo json_encode([
        "status"  => true,
        "message" => "Login successful",
        "data"    => $user
    ]);
} else {
    echo json_encode([
        "status"  => false,
        "message" => "بيانات الدخول غير صحيحة"
    ]);
}
?>