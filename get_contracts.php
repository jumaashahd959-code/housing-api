<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");
 
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }
 
include "db.php";
 
$student_id = intval($_GET['student_id'] ?? 0);
$owner_id   = intval($_GET['owner_id']   ?? 0);
 
if (!$student_id && !$owner_id) {
    echo json_encode(["status" => false, "message" => "student_id أو owner_id مطلوب"]);
    exit;
}
 
if ($owner_id) {
    $sql = "
        SELECT
            c.id                AS contract_id,
            c.start_date,
            c.end_date,
            c.Rental_value,
            c.Contract_status,
            c.owner_signed_at,
            c.tenant_signed_at,
            COALESCE(c.owner_signed, 0) AS owner_signed,
            a.building_name,
            a.address,
            a.number_of_rooms,
            u.name              AS student_name,
            ro.room_number,
            ro.features         AS room_type
        FROM contracts c
        JOIN requests   r  ON c.Request_id   = r.id
        JOIN apartments a  ON r.apartment_id = a.id
        JOIN users      u  ON r.student_id   = u.id
        LEFT JOIN rooms ro ON r.room_id      = ro.id
        WHERE a.owner_id = '$owner_id'
        ORDER BY c.id DESC
    ";
} else {
    $sql = "
        SELECT
            c.id            AS contract_id,
            c.start_date,
            c.end_date,
            c.Rental_value,
            c.Contract_status,
            c.owner_signed_at,
            c.tenant_signed_at,
            COALESCE(c.owner_signed, 0) AS owner_signed,
            a.building_name,
            a.address,
            a.price,
            a.number_of_rooms,
            ''              AS student_name,
            ro.room_number,
            ro.features     AS room_type
        FROM contracts c
        JOIN requests  r   ON c.Request_id  = r.id
        JOIN apartments a  ON r.apartment_id = a.id
        LEFT JOIN rooms ro ON r.room_id     = ro.id
        WHERE r.student_id = '$student_id'
        ORDER BY c.id DESC
    ";
}
 
$result = mysqli_query($conn, $sql);
 
if (!$result) {
    echo json_encode(["status" => false, "message" => mysqli_error($conn)]);
    exit;
}
 
$data = [];
while ($row = mysqli_fetch_assoc($result)) {
    $status = $row['Contract_status'] ?? 'active';
    if ($status !== 'expired') {
        $status = ($row['owner_signed'] == 1) ? 'active' : 'pending_signature';
    }
    $row['Contract_status'] = $status;
    $data[] = $row;
}
 
echo json_encode(["status" => true, "data" => $data]);
?>