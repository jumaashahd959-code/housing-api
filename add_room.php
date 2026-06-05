<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");
 
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }
 
include "db.php";
 
$data       = json_decode(file_get_contents("php://input"), true);
$apartment_id = $data['apartment_id'] ?? null;
$owner_id     = $data['owner_id']     ?? null;
$room_number  = $data['room_number']  ?? null;
$price        = $data['price']        ?? null;
$features     = $data['features']     ?? '';
 
if (!$apartment_id) {
    echo json_encode(["status" => false, "message" => "apartment_id مطلوب"]);
    exit;
}
if (!$owner_id) {
    echo json_encode(["status" => false, "message" => "owner_id مطلوب"]);
    exit;
}
if (!$room_number) {
    echo json_encode(["status" => false, "message" => "رقم الغرفة مطلوب"]);
    exit;
}
if ($price === null || $price === '') {
    echo json_encode(["status" => false, "message" => "السعر مطلوب"]);
    exit;
}
 
// تحقق أن الشقة تخص هذا المالك
$check = $conn->prepare("SELECT id FROM apartments WHERE id = ? AND owner_id = ?");
$apt_int   = (int)$apartment_id;
$owner_int = (int)$owner_id;
$check->bind_param("ii", $apt_int, $owner_int);
$check->execute();
if ($check->get_result()->num_rows === 0) {
    echo json_encode(["status" => false, "message" => "الشقة غير موجودة أو لا تملك صلاحية التعديل"]);
    exit;
}
$check->close();
 
// تحقق أن رقم الغرفة غير مكرر في نفس الشقة
$dup = $conn->prepare("SELECT id FROM rooms WHERE apartment_id = ? AND room_number = ?");
$room_int = (int)$room_number;
$dup->bind_param("ii", $apt_int, $room_int);
$dup->execute();
if ($dup->get_result()->num_rows > 0) {
    echo json_encode(["status" => false, "message" => "رقم الغرفة موجود مسبقاً في هذه الشقة"]);
    exit;
}
$dup->close();
 
$price_float = (float)$price;
 
$stmt = $conn->prepare("
    INSERT INTO rooms (apartment_id, room_number, price, features, is_available)
    VALUES (?, ?, ?, ?, 'available')
");
$stmt->bind_param("iids", $apt_int, $room_int, $price_float, $features);
 
if ($stmt->execute()) {
    echo json_encode([
        "status"  => true,
        "message" => "تمت إضافة الغرفة بنجاح",
        "room_id" => $stmt->insert_id
    ]);
} else {
    echo json_encode(["status" => false, "message" => $stmt->error]);
}
$stmt->close();
?>