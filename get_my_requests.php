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
        r.start_date,
        r.end_date,
        a.id        AS apartment_id,
        a.building_name,
        a.address,
        a.owner_id,
        u.name      AS owner_name,
        COALESCE(rm.price, a.price) AS price,
        rm.room_number
    FROM requests r
    JOIN apartments a ON r.apartment_id = a.id
    JOIN users u      ON a.owner_id = u.id
    LEFT JOIN rooms rm ON r.room_id = rm.id
    WHERE r.student_id = '$student_id'
    ORDER BY r.created_at DESC
";
 
$result = mysqli_query($conn, $sql);
$data   = [];
while ($row = mysqli_fetch_assoc($result)) {
    $data[] = $row;
}
 
echo json_encode(["status" => true, "data" => $data]);
?>