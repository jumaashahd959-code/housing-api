<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
 
include "db.php";
 
$data = json_decode(file_get_contents("php://input"), true);
$user_id = intval($data['user_id'] ?? 0);
 
if (!$user_id) {
    echo json_encode(["status" => false, "message" => "user_id مطلوب"]);
    exit;
}
 
mysqli_query($conn, "UPDATE notifications SET is_read = 1 WHERE user_id = $user_id");
 
echo json_encode(["status" => true, "message" => "تم تحديث الإشعارات"]);
?>