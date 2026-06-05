<?php
// housing_api/config.php
 
// ─────────────────────────────────────────────────────────
// CORS — ضروري لـ Flutter Web حتى يسمح المتصفح بالطلبات
// ─────────────────────────────────────────────────────────
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");
 
// المتصفح يرسل OPTIONS قبل كل طلب POST — يجب الرد عليه فوراً
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}
 
// ─────────────────────────────────────────────────────────
// اتصال قاعدة البيانات
// ─────────────────────────────────────────────────────────
$host = "localhost";
$db   = "housing_compass_db";
$user = "root";
$pass = "";  // غيّر هذا إذا عندك كلمة مرور لـ MySQL
 
try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$db;charset=utf8",
        $user,
        $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    echo json_encode([
        "success" => false,
        "message" => "DB Error: " . $e->getMessage()
    ]);
    exit;
}
?>