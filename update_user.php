<?php
include "db.php";

$id = $_POST['id'];
$name = $_POST['name'];
$phone = $_POST['phone_num'];

$sql = "UPDATE users SET name='$name', phone_num='$phone' WHERE id='$id'";

if (mysqli_query($conn, $sql)) {
    echo json_encode(["status" => true]);
} else {
    echo json_encode(["status" => false]);
}
?>