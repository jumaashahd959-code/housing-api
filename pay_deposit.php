<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");
 
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }
 
include "db.php";
 
$input = json_decode(file_get_contents("php://input"), true);
 
$contract_id    = intval($input['contract_id']    ?? 0);
$deposit_method = $input['deposit_method']         ?? 'cash'; // cash | bank_transfer | paypal
$transaction_id = $input['transaction_id']         ?? null;
$paypal_order_id= $input['paypal_order_id']        ?? null;
 
if (!$contract_id) {
    echo json_encode(["status" => false, "message" => "contract_id مطلوب"]);
    exit;
}
 
// تحقق أن العقد موجود وأن العربون لم يُدفع بعد
$check = mysqli_query($conn,
    "SELECT id, deposit_amount, deposit_status, Rental_value
     FROM contracts WHERE id = '$contract_id' LIMIT 1"
);
 
if (!$check || mysqli_num_rows($check) === 0) {
    echo json_encode(["status" => false, "message" => "العقد غير موجود"]);
    exit;
}
 
$contract = mysqli_fetch_assoc($check);
 
if ($contract['deposit_status'] === 'paid') {
    echo json_encode(["status" => false, "message" => "العربون مدفوع مسبقاً"]);
    exit;
}
 
$paid_at = date('Y-m-d H:i:s');
$tid = mysqli_real_escape_string($conn, $transaction_id ?? '');
$pid = mysqli_real_escape_string($conn, $paypal_order_id ?? '');
$method = mysqli_real_escape_string($conn, $deposit_method);
 
// تحديث حالة العربون في العقد
$update = mysqli_query($conn,
    "UPDATE contracts SET
        deposit_status         = 'paid',
        deposit_paid_at        = '$paid_at',
        deposit_method         = '$method',
        deposit_transaction_id = '$tid',
        deposit_paypal_order_id= '$pid'
     WHERE id = '$contract_id'"
);
 
if (!$update) {
    echo json_encode(["status" => false, "message" => mysqli_error($conn)]);
    exit;
}
 
// تسجيل في جدول payments
$amount = $contract['deposit_amount'];
mysqli_query($conn,
    "INSERT INTO payments (Contract_id, amount, payment_type, Payment_date, Payment_status, payment_method, transaction_id)
     VALUES ('$contract_id', '$amount', 'deposit', '$paid_at', 'paid', '$method', '$tid')"
);
 
// تسجيل في contract_logs
@mysqli_query($conn,
    "INSERT INTO contract_logs (contract_id, action, performed_by, performed_at, details)
     VALUES ('$contract_id', 'deposit_paid', '0', '$paid_at', 'deposit paid via $deposit_method')"
);
 
echo json_encode([
    "status"  => true,
    "message" => "تم دفع العربون بنجاح",
    "data"    => [
        "contract_id"    => $contract_id,
        "deposit_amount" => $amount,
        "paid_at"        => $paid_at,
        "method"         => $deposit_method
    ]
]);
?>