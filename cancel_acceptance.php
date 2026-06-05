<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

include "db.php";

$data       = json_decode(file_get_contents("php://input"), true);
$request_id = intval($data['request_id'] ?? 0);
$owner_id   = intval($data['owner_id']   ?? 0);

if (!$request_id || !$owner_id) {
    echo json_encode(["status" => false, "message" => "بيانات ناقصة"]);
    exit;
}

// جلب بيانات الطلب
$stmt = $conn->prepare("SELECT * FROM requests WHERE id = ?");
$stmt->bind_param("i", $request_id);
$stmt->execute();
$request = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$request || $request['status'] !== 'accepted') {
    echo json_encode(["status" => false, "message" => "الطلب غير موجود أو ليس مقبولاً"]);
    exit;
}

// 1. حذف العقد
$conn->prepare("DELETE FROM contracts WHERE Request_id = ?")->execute() or true;
$del = $conn->prepare("DELETE FROM contracts WHERE Request_id = ?");
$del->bind_param("i", $request_id);
$del->execute();
$del->close();

// 2. إعادة حالة الطلب إلى pending
$upd = $conn->prepare("UPDATE requests SET status = 'pending' WHERE id = ?");
$upd->bind_param("i", $request_id);
$upd->execute();
$upd->close();

// 3. إعادة الغرفة إلى متاحة
if ($request['room_id']) {
    $room = $conn->prepare("UPDATE rooms SET is_available = 'available' WHERE id = ?");
    $room->bind_param("i", $request['room_id']);
    $room->execute();
    $room->close();
}

// 4. إعادة الطلبات المرفوضة على نفس الغرفة إلى pending
if ($request['room_id']) {
    $others = $conn->prepare("UPDATE requests SET status = 'pending' WHERE room_id = ? AND id != ? AND status = 'rejected'");
    $others->bind_param("ii", $request['room_id'], $request_id);
    $others->execute();
    $others->close();
}

echo json_encode(["status" => true, "message" => "تم إلغاء القبول بنجاح"]);
?>