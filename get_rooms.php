<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

include 'db.php';

$apartment_id = $_GET['apartment_id'] ?? null;

if (!$apartment_id) {
    echo json_encode(["error" => "apartment_id required"]);
    exit;
}

$sql = "SELECT * FROM rooms WHERE apartment_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $apartment_id);
$stmt->execute();
$result = $stmt->get_result();

$rooms = [];
while ($row = $result->fetch_assoc()) {
    $rooms[] = $row;
}

echo json_encode($rooms);
$conn->close();
?>