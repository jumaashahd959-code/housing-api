<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
include 'db.php';

$data = json_decode(file_get_contents("php://input"), true);

$user_id   = $data['user_id']   ?? 0;
$name      = $data['name']      ?? '';
$phone_num = $data['phone_num'] ?? '';
$gender    = $data['gender']    ?? '';

$stmt = $conn->prepare("UPDATE users SET name=?, phone_num=?, gender=? WHERE id=?");
$stmt->bind_param("sssi", $name, $phone_num, $gender, $user_id);

if ($stmt->execute()) {
    echo json_encode(["status" => true, "message" => "تم التحديث بنجاح"]);
} else {
    echo json_encode(["status" => false, "message" => "فشل التحديث"]);
}
?>