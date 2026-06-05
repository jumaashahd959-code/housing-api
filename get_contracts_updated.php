<?php
// get_contracts.php - نسخة محدّثة تشمل بيانات العربون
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
            c.deposit_amount,
            c.deposit_status,
            c.deposit_paid_at,
            c.deposit_method,
            COALESCE(c.owner_signed, 0)  AS owner_signed,
            COALESCE(c.tenant_signed, 0) AS tenant_signed,
            a.building_name,
            a.address,
            a.number_of_rooms,
            u.name              AS student_name,
             ro.room_number,
            ro.features     AS room_type,
            c.signed_at
        FROM contracts c
        JOIN requests   r ON c.Request_id   = r.id
        JOIN apartments a ON r.apartment_id = a.id
        JOIN users      u ON r.student_id   = u.id
        LEFT JOIN rooms ro ON r.room_id = ro.id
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
            c.deposit_amount,
            c.deposit_status,
            c.deposit_paid_at,
            c.deposit_method,
            COALESCE(c.owner_signed, 0)  AS owner_signed,
            COALESCE(c.tenant_signed, 0) AS tenant_signed,
            a.building_name,
            a.address,
            a.price,
            a.number_of_rooms,
            ro.room_number,
            ro.features     AS room_type,
            c.signed_at,
            '' AS student_name
        FROM contracts c
        JOIN requests  r ON c.Request_id  = r.id
        JOIN apartments a ON r.apartment_id = a.id
        LEFT JOIN rooms ro ON r.room_id = ro.id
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
    // تحديد حالة العقد
    $status = $row['Contract_status'] ?? 'active';
    if ($status !== 'expired') {
        $bothSigned = ($row['owner_signed'] == 1);
        if (!$bothSigned) {
            $status = 'pending_signature';
        } else {
            $status = 'active';
        }
    }
    $row['Contract_status'] = $status;
 
    // تحديد مرحلة الدفع
    // pending_signature → awaiting_deposit → awaiting_rent → active_paid
    if ($status === 'pending_signature') {
        $row['payment_stage'] = 'pending_signature';
    } elseif (($row['deposit_status'] ?? 'unpaid') === 'unpaid') {
        $row['payment_stage'] = 'awaiting_deposit';
    } else {
    $row['payment_stage'] = 'awaiting_rent';
    $row['rent_paid'] = false;
}
    // ضمان وجود القيم حتى لو لم تُضَف حقول العربون بعد
    $row['deposit_amount'] = $row['deposit_amount'] ?? 0;
    $row['deposit_status'] = $row['deposit_status'] ?? 'unpaid';
 
    $data[] = $row;
}
 
echo json_encode(["status" => true, "data" => $data]);
?>
