<?php
// housing_api/favorites.php
require_once 'config.php';
 
$method = $_SERVER['REQUEST_METHOD'];
 
// ════════════════════════════════════════════════════════
// GET ?action=get&user_id=1
// ════════════════════════════════════════════════════════
if ($method === 'GET' && ($_GET['action'] ?? '') === 'get') {
    $user_id = intval($_GET['user_id'] ?? 0);
 
    if (!$user_id) {
        echo json_encode(["success" => false, "message" => "user_id مطلوب"]);
        exit;
    }
 
    $stmt = $pdo->prepare("
        SELECT
            f.id            AS favorite_id,
            a.id,
            a.building_name,
            a.address,
            a.price,
            a.number_of_rooms,
            a.description,
            ai.image_path
        FROM favorites f
        JOIN apartments a ON f.apartment_id = a.id
        LEFT JOIN apartment_images ai ON ai.apartment_id = a.id
        WHERE f.user_id = ?
        GROUP BY a.id, f.id
        ORDER BY f.created_at DESC
    ");
    $stmt->execute([$user_id]);
 
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($data);
    exit;
}
 
// ════════════════════════════════════════════════════════
// GET ?action=check&user_id=1&apartment_id=5
// ════════════════════════════════════════════════════════
if ($method === 'GET' && ($_GET['action'] ?? '') === 'check') {
    $user_id      = intval($_GET['user_id']      ?? 0);
    $apartment_id = intval($_GET['apartment_id'] ?? 0);
 
    $stmt = $pdo->prepare(
        "SELECT id FROM favorites WHERE user_id = ? AND apartment_id = ?"
    );
    $stmt->execute([$user_id, $apartment_id]);
 
    echo json_encode(["is_favorite" => (bool) $stmt->fetch()]);
    exit;
}
 
// ════════════════════════════════════════════════════════
// POST body JSON: { user_id, apartment_id }
// Toggle
// ════════════════════════════════════════════════════════
if ($method === 'POST') {
    $body         = json_decode(file_get_contents("php://input"), true);
    $user_id      = intval($body['user_id']      ?? 0);
    $apartment_id = intval($body['apartment_id'] ?? 0);
 
    if (!$user_id || !$apartment_id) {
        echo json_encode([
            "success" => false,
            "message" => "user_id و apartment_id مطلوبان"
        ]);
        exit;
    }
 
    $check = $pdo->prepare(
        "SELECT id FROM favorites WHERE user_id = ? AND apartment_id = ?"
    );
    $check->execute([$user_id, $apartment_id]);
 
    if ($check->fetch()) {
        $pdo->prepare(
            "DELETE FROM favorites WHERE user_id = ? AND apartment_id = ?"
        )->execute([$user_id, $apartment_id]);
 
        echo json_encode([
            "success"     => true,
            "is_favorite" => false,
            "message"     => "تمت الإزالة من المفضلة"
        ]);
    } else {
        $pdo->prepare(
            "INSERT INTO favorites (user_id, apartment_id) VALUES (?, ?)"
        )->execute([$user_id, $apartment_id]);
 
        echo json_encode([
            "success"     => true,
            "is_favorite" => true,
            "message"     => "تمت الإضافة للمفضلة"
        ]);
    }
    exit;
}
 
echo json_encode(["success" => false, "message" => "طلب غير صالح"]);
?>