<?php

include "db.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $id = $_POST['id'];
    $price = $_POST['price'];
    $approval = $_POST['Approval_status'];

    $sql = "UPDATE apartments
    SET price = '$price',
        Approval_status = '$approval'
    WHERE id = '$id'";

    if (mysqli_query($conn, $sql)) {
        echo json_encode([
            "status" => true,
            "message" => "Apartment updated successfully"
        ]);
    } else {
        echo json_encode([
            "status" => false,
            "message" => mysqli_error($conn)
        ]);
    }

}
?>