<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");
 
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }
 
include "db.php";
 
$input = json_decode(file_get_contents("php://input"), true);
 
$name                   = trim($input['name']                   ?? '');
$direction              = trim($input['direction']              ?? 'north');
$distance_from_university = floatval($input['distance_from_university'] ?? 0);
 
if (empty($name)) {
    echo json_encode(["status" => false, "message" => "اسم الحي مطلوب"]);
    exit;
}
 
// تحقق من عدم التكرار
$check = mysqli_query($conn, "SELECT id FROM neighborhoods WHERE name = '$name'");
if ($check && mysqli_num_rows($check) > 0) {
    $row = mysqli_fetch_assoc($check);
    echo json_encode(["status" => true, "message" => "الحي موجود مسبقاً", "neighborhood_id" => $row['id']]);
    exit;
}
 
$stmt = $conn->prepare("INSERT INTO neighborhoods (name, direction, distance_from_university) VALUES (?, ?, ?)");
$stmt->bind_param("ssd", $name, $direction, $distance_from_university);
 
if ($stmt->execute()) {
    echo json_encode([
        "status"          => true,
        "message"         => "تمت إضافة الحي بنجاح",
        "neighborhood_id" => $stmt->insert_id
    ]);
} else {
    echo json_encode(["status" => false, "message" => $stmt->error]);
}
?>