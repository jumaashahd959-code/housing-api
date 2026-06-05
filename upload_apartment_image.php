<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
include "db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(["status" => false, "message" => "POST only"]);
    exit;
}

$apartment_id = $_POST['apartment_id'] ?? null;
$owner_id     = $_POST['owner_id'] ?? null;

if (!$apartment_id || !$owner_id) {
    echo json_encode(["status" => false, "message" => "apartment_id و owner_id مطلوبان"]);
    exit;
}

if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(["status" => false, "message" => "لم يتم استقبال الصورة"]);
    exit;
}

// التحقق من نوع الملف
$allowed = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
$mime    = mime_content_type($_FILES['image']['tmp_name']);
if (!in_array($mime, $allowed)) {
    echo json_encode(["status" => false, "message" => "نوع الملف غير مدعوم"]);
    exit;
}

// إنشاء مجلد uploads إن لم يكن موجوداً
$uploadDir = __DIR__ . "/uploads/";
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

// اسم فريد للصورة
$ext      = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
$filename = "apt_" . $apartment_id . "_" . time() . "_" . rand(100, 999) . "." . $ext;
$destPath = $uploadDir . $filename;

if (!move_uploaded_file($_FILES['image']['tmp_name'], $destPath)) {
    echo json_encode(["status" => false, "message" => "فشل حفظ الصورة"]);
    exit;
}

// حفظ في قاعدة البيانات
$stmt = $conn->prepare(
    "INSERT INTO apartment_images (apartment_id, image_path, image_name, is_main) VALUES (?, ?, ?, 0)"
);
$stmt->bind_param("iss", $apartment_id, $filename, $filename);

if ($stmt->execute()) {
    echo json_encode([
        "status"     => true,
        "message"    => "تم رفع الصورة بنجاح",
        "image_path" => $filename,
        "image_id"   => $conn->insert_id
    ]);
} else {
    // احذف الصورة لو فشل الحفظ
    unlink($destPath);
    echo json_encode(["status" => false, "message" => "فشل الحفظ في قاعدة البيانات"]);
}
?>