<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

include "db.php";

$student_id = isset($_GET['student_id']) ? intval($_GET['student_id']) : 0;

if ($student_id == 0) {
    echo json_encode(['status' => false, 'message' => 'student_id مطلوب']);
    exit;
}

$sql = "
    SELECT 
        p.id,
        p.Contract_id,
        p.amount,
        p.payment_type,
        p.Payment_date,
        p.Payment_status,
        p.payment_method,
        p.transaction_id,
        c.Rental_value,
        c.start_date,
        c.end_date,
        a.building_name,
        a.address
    FROM payments p
    JOIN contracts c ON p.Contract_id = c.id
    JOIN requests r ON c.Request_id = r.id
    JOIN apartments a ON r.apartment_id = a.id
    WHERE r.student_id = ?
    ORDER BY p.Payment_date DESC
";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $student_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$data = [];
while ($row = mysqli_fetch_assoc($result)) {
    $data[] = $row;
}

echo json_encode([
    'status' => true,
    'data'   => $data,
    'count'  => count($data),
]);
?>