<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
include "db.php";

$owner_id = $_GET['owner_id'] ?? null;
if (!$owner_id) { echo json_encode(["status" => false]); exit; }

$stmt = $conn->prepare("
    SELECT 
        a.*,
        'apartment' AS type,
        COUNT(DISTINCT r.id) AS total_rooms,
        SUM(CASE WHEN r.is_available = 'available' THEN 1 ELSE 0 END) AS available_rooms,
        0 AS total_units
    FROM apartments a
    LEFT JOIN rooms r ON r.apartment_id = a.id
    WHERE a.owner_id = ?
    GROUP BY a.id
");
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$result = $stmt->get_result();
$data = [];
while ($row = $result->fetch_assoc()) {
    $row['type'] = 'apartment';
    $data[] = $row;
}
echo json_encode(["status" => true, "data" => $data]);
?>