<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");
 
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }
 
include "db.php";
 
$owner_id = intval($_GET['owner_id'] ?? 0);
 
if (!$owner_id) {
    echo json_encode(["status" => false, "message" => "owner_id مطلوب"]);
    exit;
}
 
$sql = "
    SELECT
        r.id            AS request_id,
        r.status,
        r.created_at,
        r.start_date,
        r.end_date,
        r.student_id,
        u.name          AS student_name,
        a.id            AS apartment_id,
        a.building_name,
        a.address,
        rm.id           AS room_id,
        rm.room_number,
        COALESCE(rm.price, a.price) AS price
    FROM requests r
    JOIN apartments a ON r.apartment_id = a.id
    JOIN users u      ON r.student_id = u.id
    LEFT JOIN rooms rm ON r.room_id = rm.id
    WHERE a.owner_id = $owner_id
    ORDER BY r.created_at DESC
";
 
$result = mysqli_query($conn, $sql);
 
if (!$result) {
    echo json_encode(["status" => false, "message" => mysqli_error($conn)]);
    exit;
}
 
$data = [];
while ($row = mysqli_fetch_assoc($result)) {
    $data[] = $row;
}
 
echo json_encode(["status" => true, "data" => $data]);
?>