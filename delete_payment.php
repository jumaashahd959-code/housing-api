<?php

include "db.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $id = $_POST['id'];

    $sql = "DELETE FROM payments
    WHERE id = '$id'";

    if (mysqli_query($conn, $sql)) {
        echo json_encode([
            "status" => true,
            "message" => "Payment deleted successfully"
        ]);
    } else {
        echo json_encode([
            "status" => false,
            "message" => mysqli_error($conn)
        ]);
    }

}

?>