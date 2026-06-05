<?php

include "db.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $id = $_POST['id'];
    $evaluation = $_POST['Evaluation'];
    $comment = $_POST['Comment'];

    $sql = "UPDATE reviews
    SET Evaluation = '$evaluation',
        Comment = '$comment'
    WHERE id = '$id'";

    if (mysqli_query($conn, $sql)) {
        echo json_encode([
            "status" => true,
            "message" => "Review updated successfully"
        ]);
    } else {
        echo json_encode([
            "status" => false,
            "message" => mysqli_error($conn)
        ]);
    }

}
?>