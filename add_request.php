<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");
 
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}
 
include "db.php";
 
$data = json_decode(file_get_contents("php://input"), true);
 
$student_id   = $data['student_id']   ?? null;
$apartment_id = $data['apartment_id'] ?? null;
$room_id      = $data['room_id']      ?? null;
$start_date   = $data['start_date']   ?? null;
$end_date     = $data['end_date']     ?? null;
 
if (!$student_id || !$apartment_id) {
    echo json_encode(["status" => false, "message" => "بيانات ناقصة"]);
    exit;
}
if (!$room_id) {
    echo json_encode(["status" => false, "message" => "يرجى اختيار الغرفة"]);
    exit;
}
if (!$start_date || !$end_date) {
    echo json_encode(["status" => false, "message" => "يرجى تحديد فترة الإيجار"]);
    exit;
}
 
// التحقق أن تاريخ النهاية بعد البداية
if (strtotime($end_date) <= strtotime($start_date)) {
    echo json_encode(["status" => false, "message" => "تاريخ النهاية يجب أن يكون بعد تاريخ البداية"]);
    exit;
}
 
// التحقق أن الغرفة متاحة
$roomCheck = $conn->prepare("SELECT id, is_available FROM rooms WHERE id = ? AND apartment_id = ?");
$roomCheck->bind_param("ii", $room_id, $apartment_id);
$roomCheck->execute();
$roomResult = $roomCheck->get_result();
if ($roomResult->num_rows === 0) {
    echo json_encode(["status" => false, "message" => "الغرفة غير موجودة"]);
    exit;
}
$roomRow = $roomResult->fetch_assoc();
if ($roomRow['is_available'] !== 'available') {
    echo json_encode(["status" => false, "message" => "هذه الغرفة محجوزة مسبقاً"]);
    exit;
}
$roomCheck->close();
 
// التحقق إذا كان الطالب أرسل طلباً لنفس الغرفة مسبقاً
$check = $conn->prepare(
    "SELECT id FROM requests WHERE student_id = ? AND room_id = ? AND status = 'pending'"
);
$check->bind_param("ii", $student_id, $room_id);
$check->execute();
if ($check->get_result()->num_rows > 0) {
    echo json_encode(["status" => false, "message" => "لقد أرسلت طلباً لهذه الغرفة مسبقاً"]);
    exit;
}
$check->close();
 
$stmt = $conn->prepare(
    "INSERT INTO requests (student_id, apartment_id, room_id, start_date, end_date)
     VALUES (?, ?, ?, ?, ?)"
);
$stmt->bind_param("iiiss", $student_id, $apartment_id, $room_id, $start_date, $end_date);
 
if ($stmt->execute()) {
    echo json_encode(["status" => true, "message" => "تم إرسال الطلب بنجاح ✅"]);
} else {
    echo json_encode(["status" => false, "message" => $stmt->error]);
}
$stmt->close();
?>