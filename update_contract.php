<?php

include "db.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $id = $_POST['id'];
    $rental_value = $_POST['Rental_value'];

    $sql = "UPDATE contracts
    SET Rental_value = '$rental_value'
    WHERE id = '$id'";

    if (mysqli_query($conn, $sql)) {
        echo json_encode([
            "status" => true,
            "message" => "Contract updated successfully"
        ]);
    } else {
        echo json_encode([
            "status" => false,
            "message" => mysqli_error($conn)
        ]);
    }

}

?>