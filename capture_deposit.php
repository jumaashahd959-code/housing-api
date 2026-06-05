<?php
header("Content-Type: application/json; charset=UTF-8");
 
include "db.php";
 
$client_id     = "YOUR_PAYPAL_CLIENT_ID";
$client_secret = "YOUR_PAYPAL_SECRET";
$base_url      = "https://api-m.sandbox.paypal.com";
 
$paypal_order_id = $_GET['token']       ?? null;
$contract_id     = intval($_GET['contract_id'] ?? 0);
$type            = $_GET['type']        ?? 'deposit';
 
if (!$paypal_order_id || !$contract_id) {
    echo json_encode(["status" => false, "message" => "بيانات ناقصة"]);
    exit;
}
 
// STEP 1: Access Token
$ch = curl_init("$base_url/v1/oauth2/token");
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_USERPWD        => "$client_id:$client_secret",
    CURLOPT_POSTFIELDS     => "grant_type=client_credentials",
    CURLOPT_POST           => true,
]);
$token_data   = json_decode(curl_exec($ch), true);
curl_close($ch);
$access_token = $token_data['access_token'];
 
// STEP 2: Capture
$ch = curl_init("$base_url/v2/checkout/orders/$paypal_order_id/capture");
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_HTTPHEADER     => [
        "Content-Type: application/json",
        "Authorization: Bearer $access_token"
    ],
]);
$response = json_decode(curl_exec($ch), true);
curl_close($ch);
 
if (!isset($response['status']) || $response['status'] !== 'COMPLETED') {
    echo json_encode(["status" => false, "message" => "فشل الدفع", "paypal" => $response]);
    exit;
}
 
$transaction_id = $response['purchase_units'][0]['payments']['captures'][0]['id'];
$paid_at        = date('Y-m-d H:i:s');
$esc_tid        = mysqli_real_escape_string($conn, $transaction_id);
$esc_pid        = mysqli_real_escape_string($conn, $paypal_order_id);
 
if ($type === 'deposit') {
    // تحديث عربون
    $amount_row = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT deposit_amount FROM contracts WHERE id = '$contract_id' LIMIT 1"
    ));
    $amount = $amount_row['deposit_amount'];
 
    mysqli_query($conn,
        "UPDATE contracts SET
            deposit_status          = 'paid',
            deposit_paid_at         = '$paid_at',
            deposit_method          = 'paypal',
            deposit_transaction_id  = '$esc_tid',
            deposit_paypal_order_id = '$esc_pid'
         WHERE id = '$contract_id'"
    );
 
    mysqli_query($conn,
        "INSERT INTO payments (Contract_id, amount, payment_type, Payment_date, Payment_status, payment_method, transaction_id)
         VALUES ('$contract_id', '$amount', 'deposit', '$paid_at', 'paid', 'paypal', '$esc_tid')"
    );
} else {
    // تحديث إيجار
    $amount_row = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT Rental_value FROM contracts WHERE id = '$contract_id' LIMIT 1"
    ));
    $amount = $amount_row['Rental_value'];
 
    mysqli_query($conn,
        "UPDATE payments SET
            Payment_status = 'paid',
            transaction_id = '$esc_tid'
         WHERE paypal_order_id = '$esc_pid'"
    );
 
    // إذا لم يكن هناك صف سابق، أضف واحداً
    if (mysqli_affected_rows($conn) === 0) {
        mysqli_query($conn,
            "INSERT INTO payments (Contract_id, amount, payment_type, Payment_date, Payment_status, payment_method, transaction_id)
             VALUES ('$contract_id', '$amount', 'rent', '$paid_at', 'paid', 'paypal', '$esc_tid')"
        );
    }
}
 
@mysqli_query($conn,
    "INSERT INTO contract_logs (contract_id, action, performed_by, performed_at, details)
     VALUES ('$contract_id', '{$type}_paid_paypal', '0', '$paid_at', 'PayPal transaction: $esc_tid')"
);
 
echo json_encode([
    "status"         => true,
    "message"        => "تم الدفع بنجاح",
    "transaction_id" => $transaction_id,
    "type"           => $type
]);
?>