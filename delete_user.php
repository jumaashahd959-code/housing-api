
<?php

include "db.php";


if (!isset($_POST['id'])) {

echo json_encode([

"status" => false,

"message" => "id is required"

]);

exit;

}



$id = $_POST['id'];



$stmt = $conn->prepare("DELETE FROM users WHERE id=?");

$stmt->bind_param("i", $id);



if ($stmt->execute()) {

echo json_encode(["status" => true]);

} else {

echo json_encode([

"status" => false,
"error" => $stmt->error

]);

}

?>

