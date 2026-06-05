<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

include "db.php";

$body     = json_decode(file_get_contents("php://input"), true);
$image_id = $body['image_id'] ?? null;
$owner_id = $body['owner_id'] ?? null;

if (!$image_id) {
    echo json_encode(["status" => false, "message" => "image_id مطلوب"]);
    exit;
}

// جلب مسار الصورة قبل الحذف
$stmt = $conn->prepare("SELECT image_path FROM apartment_images WHERE id = ?");
$stmt->bind_param("i", $image_id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

// حذف الملف من السيرفر
if ($row && $row['image_path']) {
    $filePath = __DIR__ . "/uploads/" . $row['image_path'];
    if (file_exists($filePath)) unlink($filePath);
}

// حذف من قاعدة البيانات
$stmt = $conn->prepare("DELETE FROM apartment_images WHERE id = ?");
$stmt->bind_param("i", $image_id);

if ($stmt->execute()) {
    echo json_encode(["status" => true, "message" => "تم الحذف بنجاح"]);
} else {
    echo json_encode(["status" => false, "message" => $conn->error]);
}
?>