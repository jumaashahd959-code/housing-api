<?php

header("Content-Type: application/json");

include "db.php";

$client_id = "YOUR_CLIENT_ID";
$client_secret = "YOUR_SECRET";

/*
PayPal يرجع token في الرابط
مثال:
capture_payment.php?token=XXXX
*/

$paypal_order_id = $_GET['token'] ?? null;

if (!$paypal_order_id) {
    echo json_encode([
        "status" => false,
        "message" => "Missing PayPal token"
    ]);
    exit;
}

/*
STEP 1: Get Access Token
*/

$ch = curl_init();

curl_setopt($ch, CURLOPT_URL, "https://api-m.sandbox.paypal.com/v1/oauth2/token");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_USERPWD, $client_id . ":" . $client_secret);
curl_setopt($ch, CURLOPT_POSTFIELDS, "grant_type=client_credentials");
curl_setopt($ch, CURLOPT_POST, true);

$token_result = curl_exec($ch);
curl_close($ch);

$token_data = json_decode($token_result, true);

$access_token = $token_data['access_token'];

/*
STEP 2: Capture Payment
*/

$ch = curl_init();

curl_setopt($ch, CURLOPT_URL,
"https://api-m.sandbox.paypal.com/v2/checkout/orders/$paypal_order_id/capture");

curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);

curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/json",
    "Authorization: Bearer " . $access_token
]);

$result = curl_exec($ch);
curl_close($ch);

$response = json_decode($result, true);

/*
STEP 3: Success Check
*/

if (isset($response['status']) && $response['status'] == "COMPLETED") {

    $transaction_id =
    $response['purchase_units'][0]['payments']['captures'][0]['id'];

    $sql = "UPDATE payments
            SET Payment_status = 'paid',
                transaction_id = '$transaction_id'
            WHERE paypal_order_id = '$paypal_order_id'";

    mysqli_query($conn, $sql);

    echo json_encode([
        "status" => true,
        "message" => "Payment completed successfully",
        "transaction_id" => $transaction_id
    ]);

} else {

    echo json_encode([
        "status" => false,
        "message" => "Payment capture failed",
        "paypal_response" => $response
    ]);
}

?>