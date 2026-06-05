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
        c.id                  AS contract_id,
        c.start_date,
        c.end_date,
        c.Rental_value,
        c.Contract_status,
        COALESCE(c.owner_signed, 0)          AS owner_signed,
        c.owner_signed_at,
        a.building_name,
        a.address,
        a.number_of_rooms,
        u.full_name           AS student_name
    FROM contracts c
    JOIN requests   r ON c.Request_id   = r.id
    JOIN apartments a ON r.apartment_id = a.id
    JOIN users      u ON r.student_id   = u.id
    WHERE a.owner_id = '$owner_id'
    ORDER BY c.id DESC
";
 
$result = mysqli_query($conn, $sql);
 
if (!$result) {
    echo json_encode([
        "status"  => false,
        "message" => mysqli_error($conn)
    ]);
    exit;
}
 
$data = [];
while ($row = mysqli_fetch_assoc($result)) {
    // تحديد الحالة بناءً على التوقيع والتاريخ
    $status = $row['Contract_status'] ?? 'active';
    if ($status !== 'expired') {
        $status = ($row['owner_signed'] == 1) ? 'active' : 'pending_signature';
    }
    $row['Contract_status'] = $status;
    $data[] = $row;
}
 
echo json_encode([
    "status" => true,
    "data"   => $data
]);
?>