<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
include 'db.php';

$data = json_decode(file_get_contents("php://input"), true);

$user_id      = $data['user_id']      ?? 0;
$old_password = $data['old_password'] ?? '';
$new_password = $data['new_password'] ?? '';

// تحقق من كلمة المرور القديمة
$stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user || $user['password'] !== $old_password) {
    echo json_encode(["status" => false, "message" => "كلمة المرور القديمة غير صحيحة"]);
    exit;
}

// تحديث كلمة المرور
$stmt2 = $conn->prepare("UPDATE users SET password=? WHERE id=?");
$stmt2->bind_param("si", $new_password, $user_id);

if ($stmt2->execute()) {
    echo json_encode(["status" => true, "message" => "تم تغيير كلمة المرور"]);
} else {
    echo json_encode(["status" => false, "message" => "فشل التغيير"]);
}
?>