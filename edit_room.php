<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

include "db.php";

$data       = json_decode(file_get_contents("php://input"), true);
$room_id      = $data['room_id']      ?? null;
$owner_id     = $data['owner_id']     ?? null;
$room_number  = $data['room_number']  ?? null;
$price        = $data['price']        ?? null;
$features     = $data['features']     ?? '';
$is_available = $data['is_available'] ?? null;

// --- التحقق من المدخلات ---
if (!$room_id) {
    echo json_encode(["status" => false, "message" => "room_id مطلوب"]);
    exit;
}
if (!$owner_id) {
    echo json_encode(["status" => false, "message" => "owner_id مطلوب"]);
    exit;
}

$room_int  = (int)$room_id;
$owner_int = (int)$owner_id;

// --- تحقق أن الغرفة موجودة وتخص هذا المالك عبر الشقة ---
$check = $conn->prepare("
    SELECT r.id, r.apartment_id, r.room_number
    FROM rooms r
    JOIN apartments a ON a.id = r.apartment_id
    WHERE r.id = ? AND a.owner_id = ?
");
$check->bind_param("ii", $room_int, $owner_int);
$check->execute();
$res = $check->get_result();

if ($res->num_rows === 0) {
    echo json_encode(["status" => false, "message" => "الغرفة غير موجودة أو لا تملك صلاحية التعديل"]);
    exit;
}

$room = $res->fetch_assoc();
$apartment_id = $room['apartment_id'];
$check->close();

// --- تحقق من تكرار رقم الغرفة (إذا تم تغييره) ---
if ($room_number !== null) {
    $room_number_int = (int)$room_number;

    if ($room_number_int !== (int)$room['room_number']) {
        $dup = $conn->prepare("
            SELECT id FROM rooms 
            WHERE apartment_id = ? AND room_number = ? AND id != ?
        ");
        $dup->bind_param("iii", $apartment_id, $room_number_int, $room_int);
        $dup->execute();

        if ($dup->get_result()->num_rows > 0) {
            echo json_encode(["status" => false, "message" => "رقم الغرفة موجود مسبقاً في هذه الشقة"]);
            exit;
        }
        $dup->close();
    }
}

// --- بناء جملة UPDATE ديناميكياً ---
$fields = [];
$types  = "";
$values = [];

if ($room_number !== null) {
    $fields[] = "room_number = ?";
    $types    .= "i";
    $values[]  = (int)$room_number;
}
if ($price !== null && $price !== '') {
    $fields[] = "price = ?";
    $types    .= "d";
    $values[]  = (float)$price;
}
if ($features !== null) {
    $fields[] = "features = ?";
    $types    .= "s";
    $values[]  = $features;
}
if ($is_available !== null) {
    // يقبل: 'available' أو 'unavailable'
    $allowed = ['available', 'unavailable'];
    if (!in_array($is_available, $allowed)) {
        echo json_encode(["status" => false, "message" => "قيمة is_available غير صحيحة"]);
        exit;
    }
    $fields[] = "is_available = ?";
    $types    .= "s";
    $values[]  = $is_available;
}

if (empty($fields)) {
    echo json_encode(["status" => false, "message" => "لا توجد بيانات للتعديل"]);
    exit;
}

// أضف room_id في النهاية لجملة WHERE
$types   .= "i";
$values[] = $room_int;

$sql  = "UPDATE rooms SET " . implode(", ", $fields) . " WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$values);

if ($stmt->execute()) {
    echo json_encode([
        "status"  => true,
        "message" => "تم تعديل بيانات الغرفة بنجاح"
    ]);
} else {
    echo json_encode(["status" => false, "message" => $stmt->error]);
}

$stmt->close();
$conn->close();
?>