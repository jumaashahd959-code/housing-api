<?php

include "db.php";

header("Content-Type: application/json");

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $apartment_id = $_POST['apartment_id'] ?? '';
    $image_path = $_POST['image_path'] ?? '';

    $stmt = $conn->prepare("
        INSERT INTO apartment_images 
        (Apartment_id, imag_path) 
        VALUES (?, ?)
    ");

    $stmt->bind_param("is", $apartment_id, $image_path);

    if ($stmt->execute()) {
        echo json_encode([
            "status" => true,
            "message" => "Image added successfully"
        ]);
    } else {
        echo json_encode([
            "status" => false,
            "message" => $stmt->error
        ]);
    }
}
?>