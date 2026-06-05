<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");
 
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }
 
include "db.php";
 
$student_id = intval($_GET['student_id'] ?? 0);
 
if (!$student_id) {
    echo json_encode(["status" => false, "message" => "student_id مطلوب"]);
    exit;
}
 
$sql = "
    SELECT
        r.id,
        r.status,
        r.created_at,
        a.building_name,
        a.address,
        a.price
    FROM requests r
    JOIN apartments a ON r.apartment_id = a.id
    WHERE r.student_id = '$student_id'
    ORDER BY r.created_at DESC
";
 
$result = mysqli_query($conn, $sql);
$data = [];
while ($row = mysqli_fetch_assoc($result)) {
    $data[] = $row;
}
 
echo json_encode(["status" => true, "data" => $data]);
?>