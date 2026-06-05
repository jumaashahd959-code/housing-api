<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");
include "db.php";

$body    = json_decode(file_get_contents("php://input"), true);
$unit_id = $body['unit_id'] ?? null;

if (!$unit_id) {
    echo json_encode(["status" => false, "message" => "unit_id مطلوب"]);
    exit;
}

$stmt = $conn->prepare("DELETE FROM units WHERE id = ?");
$stmt->bind_param("i", $unit_id);

if ($stmt->execute()) {
    echo json_encode(["status" => true, "message" => "تم الحذف"]);
} else {
    echo json_encode(["status" => false, "message" => $conn->error]);
}
?>