<?php

include "db.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $request_id = $_POST['Request_id'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $rental_value = $_POST['Rental_value'];

    $sql = "INSERT INTO contracts
    (Request_id, start_date, end_date, Rental_value)
    VALUES
    ('$request_id', '$start_date', '$end_date', '$rental_value')";

    if (mysqli_query($conn, $sql)) {
        echo json_encode([
            "status" => true,
            "message" => "Contract added successfully"
        ]);
    } else {
        echo json_encode([
            "status" => false,
            "message" => mysqli_error($conn)
        ]);
    }

}

?>