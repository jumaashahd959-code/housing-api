<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");
 
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }
 
include "db.php";
 
$data = json_decode(file_get_contents("php://input"), true);
if (!$data) $data = $_POST;
 
$resident_id = $data['Resident_id'] ?? $data['resident_id'] ?? null;
$evaluation  = $data['Evaluation']  ?? $data['evaluation']  ?? null;
$comment     = $data['Comment']     ?? $data['comment']     ?? '';
 
if (!$resident_id || !$evaluation) {
    echo json_encode(["status" => false, "message" => "يرجى إدخال التقييم"]);
    exit;
}
 
$comment     = mysqli_real_escape_string($conn, $comment);
$resident_id = mysqli_real_escape_string($conn, $resident_id);
$evaluation  = (int)$evaluation;
 
// أزل الـ foreign key تلقائياً إذا كان موجوداً
$fk_check = mysqli_query($conn,
    "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
     WHERE TABLE_SCHEMA = DATABASE()
     AND TABLE_NAME = 'reviews'
     AND CONSTRAINT_NAME = 'reviews_ibfk_2'");
if (mysqli_num_rows($fk_check) > 0) {
    mysqli_query($conn, "ALTER TABLE reviews DROP FOREIGN KEY reviews_ibfk_2");
}
 
// اجعل Contract_id يقبل NULL
mysqli_query($conn, "ALTER TABLE reviews MODIFY COLUMN Contract_id INT NULL DEFAULT NULL");
 
$sql = "INSERT INTO reviews (Contract_id, Resident_id, Evaluation, Comment)
        VALUES (NULL, '$resident_id', '$evaluation', '$comment')";
 
if (mysqli_query($conn, $sql)) {
    echo json_encode(["status" => true, "message" => "تم إرسال التقييم بنجاح"]);
} else {
    echo json_encode(["status" => false, "message" => mysqli_error($conn)]);
}
?>