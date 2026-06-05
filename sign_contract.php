
<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");
 
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }
 
include "db.php";
 
$data        = json_decode(file_get_contents("php://input"), true);
$contract_id = $data['contract_id'] ?? null;
$user_id = $data['owner_id'] ?? $data['user_id'] ?? null;
$user_type = $data['signed_by'] ?? $data['user_type'] ?? 'owner';
$signed_at   = date('Y-m-d H:i:s');
 
if (!$contract_id || !$user_id) {
    echo json_encode(["status" => false, "message" => "بيانات ناقصة"]);
    exit;
}
 
// جلب حالة العقد الحالية
$row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT owner_signed, tenant_signed FROM contracts WHERE id = '$contract_id'"));
 
if (!$row) {
    echo json_encode(["status" => false, "message" => "العقد غير موجود"]);
    exit;
}
 
$owner_signed  = $row['owner_signed']  ?? 0;
$tenant_signed = $row['tenant_signed'] ?? 0;
 
// تحديد الحالة الجديدة
if ($user_type === 'owner') {
    $owner_signed = 1;
} else {
    $tenant_signed = 1;
}
 
$new_status = ($owner_signed == 1 && $tenant_signed == 1) ? 'active' : 'pending_signature';
 
if ($user_type === 'owner') {
    mysqli_query($conn,
        "UPDATE contracts
         SET Contract_status = '$new_status',
             owner_signed = 1,
             owner_signed_at = '$signed_at'
         WHERE id = '$contract_id'"
    );
} else {
    mysqli_query($conn,
        "UPDATE contracts
         SET Contract_status = '$new_status',
             tenant_signed = 1,
             tenant_signed_at = '$signed_at'
         WHERE id = '$contract_id'"
    );
}
 
// تسجيل في contract_logs
@mysqli_query($conn,
    "INSERT INTO contract_logs (contract_id, action, performed_by, performed_at, details)
     VALUES ('$contract_id', '{$user_type}_signed', '$user_id', '$signed_at', 'drawn signature')"
);
 
echo json_encode([
    "status"  => true,
    "message" => "تم التوقيع بنجاح",
    "data"    => [
        "contract_id"     => $contract_id,
        "user_type"       => $user_type,
        "signed_at"       => $signed_at,
        "contract_status" => $new_status,
        "both_signed"     => ($new_status === 'active'),
    ]
]);
?>