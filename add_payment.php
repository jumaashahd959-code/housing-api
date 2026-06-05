<?php

include "db.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $contract_id = $_POST['Contract_id'];
    $amount = $_POST['amount'];
    $payment_date = $_POST['Payment_date'];
    $payment_status = $_POST['Payment_status'];

    $sql = "INSERT INTO payments
    (Contract_id, amount, Payment_date, Payment_status)
    VALUES
    ('$contract_id', '$amount', '$payment_date', '$payment_status')";

    if (mysqli_query($conn, $sql)) {
        echo json_encode([
            "status" => true,
            "message" => "Payment added successfully"
        ]);
    } else {
        echo json_encode([
            "status" => false,
            "message" => mysqli_error($conn)
        ]);
    }

} else {
    echo json_encode([
        "status" => false,
        "message" => "Use POST request only"
    ]);
}

?>