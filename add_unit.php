<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");
include "db.php";

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit(0); }

$body        = json_decode(file_get_contents("php://input"), true);
$building_id = $body['building_id'] ?? null;
$unit_number = $body['unit_number'] ?? null;
$floor       = intval($body['floor'] ?? 1);
$type        = $body['type'] ?? 'shared';
$price       = isset($body['price']) && $body['price'] !== null ? floatval($body['price']) : null;
$description = $body['description'] ?? '';
$is_available = $body['is_available'] ?? 'available';

if (!$building_id || !$unit_number) {
    echo json_encode(["status" => false, "message" => "building_id و unit_number مطلوبان"]);
    exit;
}

$stmt = $conn->prepare(
    "INSERT INTO units (building_id, unit_number, floor, type, price, description, is_available) 
     VALUES (?, ?, ?, ?, ?, ?, ?)"
);
// i=int, s=string, i=int, s=string, d=decimal, s=string, s=string
$stmt->bind_param("siisds s", $building_id, $unit_number, $floor, $type, $price, $description, $is_available);

if ($stmt->execute()) {
    $unit_id = $conn->insert_id;

    // ── حفظ جدول الأسعار إن وُجد ──
    if (!empty($body['pricing']) && is_array($body['pricing'])) {
        $ps = $conn->prepare("INSERT INTO unit_pricing (unit_id, persons, price) VALUES (?, ?, ?)");
        foreach ($body['pricing'] as $p) {
            $persons = intval($p['persons']);
            $pprice  = floatval($p['price']);
            $ps->bind_param("iid", $unit_id, $persons, $pprice);
            $ps->execute();
        }
    }

    echo json_encode(["status" => true, "unit_id" => $unit_id, "message" => "تمت إضافة الشقة"]);
} else {
    echo json_encode(["status" => false, "message" => $conn->error]);
}
?>