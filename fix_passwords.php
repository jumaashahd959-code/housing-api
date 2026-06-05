<?php
// ⚠️ هذا الملف لاستخدام مرة واحدة فقط — احذفه بعد التشغيل
// يحوّل كلمات المرور القديمة (غير مشفرة) إلى password_hash
 
include "db.php";
 
$result = $conn->query("SELECT id, password FROM users");
$updated = 0;
$skipped = 0;
 
while ($row = $result->fetch_assoc()) {
    $pwd = $row['password'];
    
    // تخطي كلمات المرور المشفرة بالفعل (تبدأ بـ $2y$)
    if (strpos($pwd, '$2y$') === 0) {
        $skipped++;
        continue;
    }
    
    // تشفير كلمة المرور القديمة
    $hashed = password_hash($pwd, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
    $stmt->bind_param("si", $hashed, $row['id']);
    $stmt->execute();
    $updated++;
}
 
echo json_encode([
    "status"  => true,
    "updated" => $updated,
    "skipped" => $skipped,
    "message" => "تم تحديث $updated مستخدم، تخطي $skipped مشفر مسبقاً"
]);
?>