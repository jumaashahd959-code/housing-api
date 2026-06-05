<?php

include "db.php";

$building_name = $_GET['building_name'];

$sql = "SELECT * FROM apartments WHERE building_name = '$building_name'";
$result = mysqli_query($conn, $sql);

$data = [];

while ($row = mysqli_fetch_assoc($result)) {
    $data[] = $row;
}

echo json_encode($data);

?>