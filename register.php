<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Content-Type: application/json");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
 
include "db.php";
 
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(["status" => false, "message" => "Use POST request only"]);
    exit;
}
 
$name         = trim($_POST['name']         ?? '');
$email        = trim($_POST['email']        ?? '');
$password     =      $_POST['password']     ?? '';
$phone        = trim($_POST['phone_num']    ?? '');
$account_type = trim($_POST['Account_type'] ?? 'student');
$gender       = trim($_POST['gender']       ?? '');
 
// ✅ التحقق من الحقول المطلوبة
if (!$name || !$email || !$password) {
    echo json_encode(["status" => false, "message" => "الاسم والإيميل وكلمة المرور مطلوبة"]);
    exit;
}
 
// ✅ التحقق من صحة الإيميل
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(["status" => false, "message" => "البريد الإلكتروني غير صحيح"]);
    exit;
}
 
// ✅ التحقق من طول كلمة المرور
if (strlen($password) < 6) {
    echo json_encode(["status" => false, "message" => "كلمة المرور يجب أن تكون 6 أحرف على الأقل"]);
    exit;
}
 
// ✅ التحقق من عدم تكرار الإيميل
$check = $conn->prepare("SELECT id FROM users WHERE email = ?");
$check->bind_param("s", $email);
$check->execute();
$check->store_result();
if ($check->num_rows > 0) {
    echo json_encode(["status" => false, "message" => "هذا البريد مسجل مسبقاً"]);
    exit;
}
$check->close();
 
// 🔐 تشفير كلمة المرور
$hashedPassword = password_hash($password, PASSWORD_BCRYPT);
 
// ✅ إضافة المستخدم بـ Prepared Statement (آمن من SQL Injection)
$stmt = $conn->prepare(
    "INSERT INTO users (name, email, password, phone_num, Account_type, gender) 
     VALUES (?, ?, ?, ?, ?, ?)"
);
$stmt->bind_param("ssssss", $name, $email, $hashedPassword, $phone, $account_type, $gender);
 
if ($stmt->execute()) {
    echo json_encode([
        "status"  => true,
        "message" => "تم التسجيل بنجاح",
        "data"    => [
            "id"           => $conn->insert_id,
            "name"         => $name,
            "email"        => $email,
            "Account_type" => $account_type,
        ]
    ]);
} else {
    echo json_encode([
        "status"  => false,
        "message" => $stmt->error
    ]);
}
 
$stmt->close();
$conn->close();
?>