<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");
 
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }
 
include "db.php";
 
$client_id     = "YOUR_PAYPAL_CLIENT_ID";
$client_secret = "YOUR_PAYPAL_SECRET";
$base_url      = "https://api-m.sandbox.paypal.com"; // غيّره لـ live عند الإنتاج
 
$input       = json_decode(file_get_contents("php://input"), true);
$contract_id = intval($input['contract_id'] ?? 0);
$type        = $input['type'] ?? 'deposit'; // deposit | rent
 
if (!$contract_id) {
    echo json_encode(["status" => false, "message" => "contract_id مطلوب"]);
    exit;
}
 
// جلب بيانات العقد
$row = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT deposit_amount, Rental_value FROM contracts WHERE id = '$contract_id' LIMIT 1"
));
 
if (!$row) {
    echo json_encode(["status" => false, "message" => "العقد غير موجود"]);
    exit;
}
 
$amount = ($type === 'deposit') ? $row['deposit_amount'] : $row['Rental_value'];
 
// STEP 1: Get Access Token
$ch = curl_init("$base_url/v1/oauth2/token");
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_USERPWD        => "$client_id:$client_secret",
    CURLOPT_POSTFIELDS     => "grant_type=client_credentials",
    CURLOPT_POST           => true,
]);
$token_data = json_decode(curl_exec($ch), true);
curl_close($ch);
 
if (!isset($token_data['access_token'])) {
    echo json_encode(["status" => false, "message" => "فشل الاتصال بـ PayPal"]);
    exit;
}
$access_token = $token_data['access_token'];
 
// STEP 2: Create Order
$return_url = "http://localhost/housing_api/capture_deposit.php?contract_id=$contract_id&type=$type";
$cancel_url = "http://localhost/housing_api/cancel_payment.php";
 
$order_body = json_encode([
    "intent" => "CAPTURE",
    "purchase_units" => [[
        "amount" => [
            "currency_code" => "USD",
            "value"         => number_format($amount, 2, '.', '')
        ],
        "description" => ($type === 'deposit') ? "عربون عقد #$contract_id" : "إيجار عقد #$contract_id"
    ]],
    "application_context" => [
        "return_url" => $return_url,
        "cancel_url" => $cancel_url
    ]
]);
 
$ch = curl_init("$base_url/v2/checkout/orders");
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $order_body,
    CURLOPT_HTTPHEADER     => [
        "Content-Type: application/json",
        "Authorization: Bearer $access_token"
    ],
]);
$response = json_decode(curl_exec($ch), true);
curl_close($ch);
 
if (!isset($response['id'])) {
    echo json_encode(["status" => false, "message" => "فشل إنشاء الطلب", "paypal" => $response]);
    exit;
}
 
// استخرج رابط الموافقة
$approve_url = '';
foreach ($response['links'] as $link) {
    if ($link['rel'] === 'approve') {
        $approve_url = $link['href'];
        break;
    }
}
 
echo json_encode([
    "status"       => true,
    "order_id"     => $response['id'],
    "approve_url"  => $approve_url,
    "amount"       => $amount,
    "type"         => $type
]);
?>