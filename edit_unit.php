<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");
include "db.php";

$body        = json_decode(file_get_contents("php://input"), true);
$unit_id     = $body['unit_id'] ?? null;
$unit_number = $body['unit_number'] ?? null;
$floor       = $body['floor'] ?? 1;
$type        = $body['type'] ?? 'shared';
$price       = $body['price'] ?? null;
$description = $body['description'] ?? '';
$is_available = $body['is_available'] ?? 'available';

if (!$unit_id) {
    echo json_encode(["status" => false, "message" => "unit_id مطلوب"]);
    exit;
}

$stmt = $conn->prepare("UPDATE units SET unit_number=?, floor=?, type=?, price=?, description=?, is_available=? WHERE id=?");
$stmt->bind_param("sisssi", $unit_number, $floor, $type, $price, $description, $is_available, $unit_id);

if ($stmt->execute()) {
    echo json_encode(["status" => true, "message" => "تم التعديل"]);
} else {
    echo json_encode(["status" => false, "message" => $conn->error]);
}
?>