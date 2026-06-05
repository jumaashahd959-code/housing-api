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
 
$data     = json_decode(file_get_contents("php://input"), true);
$request_id = $data['request_id'] ?? null;
$status     = $data['status']     ?? null;
$owner_id   = $data['owner_id']   ?? null;
 
if (!$request_id || !$status || !$owner_id) {
    echo json_encode(["status" => false, "message" => "بيانات ناقصة"]);
    exit;
}
 
if (!in_array($status, ['accepted', 'rejected'])) {
    echo json_encode(["status" => false, "message" => "حالة غير صالحة"]);
    exit;
}
 
// جلب بيانات الطلب
$stmt = $conn->prepare("
    SELECT r.*, rm.price
    FROM requests r
    LEFT JOIN rooms rm ON r.room_id = rm.id
    WHERE r.id = ?
");
$stmt->bind_param("i", $request_id);
$stmt->execute();
$request = $stmt->get_result()->fetch_assoc();
$stmt->close();
 
if (!$request) {
    echo json_encode(["status" => false, "message" => "الطلب غير موجود"]);
    exit;
}
 
// تحديث حالة الطلب
$update = $conn->prepare("UPDATE requests SET status = ? WHERE id = ?");
$update->bind_param("si", $status, $request_id);
$update->execute();
$update->close();
 
// إذا تم القبول — أنشئ العقد وحدّث حالة الغرفة
if ($status === 'accepted') {
 
    $rental_value = $request['price'] ?? 0;
    $start_date   = $request['start_date'];
    $end_date     = $request['end_date'];
 
    // إنشاء العقد
    $contract = $conn->prepare("
        INSERT INTO contracts (Request_id, start_date, end_date, Rental_value)
        VALUES (?, ?, ?, ?)
    ");
    $contract->bind_param("issd", $request_id, $start_date, $end_date, $rental_value);
    $contract->execute();
    $contract->close();
 
    // تحديث حالة الغرفة إلى مؤجرة
    if ($request['room_id']) {
        $roomUpdate = $conn->prepare("UPDATE rooms SET is_available = 'rented' WHERE id = ?");
        $roomUpdate->bind_param("i", $request['room_id']);
        $roomUpdate->execute();
        $roomUpdate->close();
    }
 
    // رفض باقي الطلبات على نفس الغرفة
    if ($request['room_id']) {
        $rejectOthers = $conn->prepare("
            UPDATE requests SET status = 'rejected'
            WHERE room_id = ? AND id != ? AND status = 'pending'
        ");
        $rejectOthers->bind_param("ii", $request['room_id'], $request_id);
        $rejectOthers->execute();
        $rejectOthers->close();
    }
 
    echo json_encode(["status" => true, "message" => "تم قبول الطلب وإنشاء العقد ✅"]);
} else {
    echo json_encode(["status" => true, "message" => "تم رفض الطلب"]);
}
?>