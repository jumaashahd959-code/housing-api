<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");
 
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }
 
include "db.php";
 
$input = json_decode(file_get_contents("php://input"), true);
 
$room_id  = intval($input['room_id']  ?? 0);
$owner_id = intval($input['owner_id'] ?? 0);
 
if (!$room_id || !$owner_id) {
    echo json_encode(["status" => false, "message" => "room_id و owner_id مطلوبان"]);
    exit;
}
 
// تحقق أن الغرفة تنتمي لشقة المالك
$check = mysqli_query($conn,
    "SELECT r.id, r.apartment_id FROM rooms r
     JOIN apartments a ON r.apartment_id = a.id
     WHERE r.id = '$room_id' AND a.owner_id = '$owner_id'");
 
if (!$check || mysqli_num_rows($check) === 0) {
    echo json_encode(["status" => false, "message" => "غير مصرح أو الغرفة غير موجودة"]);
    exit;
}
 
$row = mysqli_fetch_assoc($check);
$apartment_id = $row['apartment_id'];
 
if (mysqli_query($conn, "DELETE FROM rooms WHERE id = '$room_id'")) {
    // تحديث عدد الغرف
    mysqli_query($conn,
        "UPDATE apartments SET number_of_rooms = (
            SELECT COUNT(*) FROM rooms WHERE apartment_id = '$apartment_id'
        ) WHERE id = '$apartment_id'");
 
    echo json_encode(["status" => true, "message" => "تم حذف الغرفة"]);
} else {
    echo json_encode(["status" => false, "message" => mysqli_error($conn)]);
}
?>