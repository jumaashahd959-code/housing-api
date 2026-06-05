<?php

include "db.php";

$sql = "SELECT DISTINCT building_name FROM apartments ORDER BY building_name ASC";
$result = mysqli_query($conn, $sql);

$data = [];

while ($row = mysqli_fetch_assoc($result)) {
    $data[] = $row;
}

echo json_encode($data);

?>