<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");
include "db.php";

$building_id = $_GET['building_id'] ?? null;
if (!$building_id) {
    echo json_encode(["status" => false, "message" => "building_id مطلوب"]);
    exit;
}

$stmt = $conn->prepare("
    SELECT u.*,
        COUNT(r.id) as total_rooms,
        SUM(CASE WHEN r.is_available = 'available' THEN 1 ELSE 0 END) as available_rooms
    FROM units u
    LEFT JOIN rooms r ON r.unit_id = u.id
    WHERE u.building_id = ?
    GROUP BY u.id
    ORDER BY u.floor, u.unit_number
");
$stmt->bind_param("i", $building_id);
$stmt->execute();
$result = $stmt->get_result();
$data = [];
while ($row = $result->fetch_assoc()) $data[] = $row;
echo json_encode(["status" => true, "data" => $data]);
?>