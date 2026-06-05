<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
 
include "db.php";
 
$user_id = intval($_GET['user_id'] ?? 0);
 
if (!$user_id) {
    echo json_encode(["status" => false, "message" => "user_id مطلوب"]);
    exit;
}
 
$sql = "
    SELECT id, message, is_read, created_at
    FROM notifications
    WHERE user_id = ?
    ORDER BY created_at DESC
    LIMIT 50
";
 
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
 
$data = [];
while ($row = mysqli_fetch_assoc($result)) {
    $data[] = $row;
}
 
$unread = array_filter($data, fn($n) => $n['is_read'] == 0);
 
echo json_encode([
    "status" => true,
    "data" => $data,
    "unread_count" => count($unread),
]);
?>