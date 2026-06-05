<?php
// housing_api/reviews.php
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];

// ════════════════════════════════════════════════════════
// GET ?apartment_id=5
// السلسلة: reviews.Contract_id → contracts.id
//          → contracts.Request_id → requests.id
//          → requests.apartment_id
// ════════════════════════════════════════════════════════
if ($method === 'GET') {
    $apartment_id = intval($_GET['apartment_id'] ?? 0);

    if (!$apartment_id) {
        echo json_encode(["success" => false, "message" => "apartment_id مطلوب"]);
        exit;
    }

    // جلب التقييمات مع اسم المستخدم
    $stmt = $pdo->prepare("
        SELECT
            rv.id,
            rv.Evaluation  AS rating,
            rv.Comment     AS comment,
            u.name         AS user_name
        FROM reviews rv
        JOIN contracts c  ON rv.Contract_id  = c.id
        JOIN requests  rq ON c.Request_id    = rq.id
        LEFT JOIN users u ON rv.Resident_id  = u.id
        WHERE rq.apartment_id = ?
        ORDER BY rv.id DESC
    ");
    $stmt->execute([$apartment_id]);
    $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // المتوسط والعدد
    $stats = $pdo->prepare("
        SELECT
            COALESCE(ROUND(AVG(rv.Evaluation), 1), 0) AS avg_rating,
            COUNT(rv.id)                               AS total
        FROM reviews rv
        JOIN contracts c  ON rv.Contract_id = c.id
        JOIN requests  rq ON c.Request_id   = rq.id
        WHERE rq.apartment_id = ?
    ");
    $stats->execute([$apartment_id]);
    $row = $stats->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        "avg_rating"    => (float) $row['avg_rating'],
        "total_reviews" => (int)   $row['total'],
        "reviews"       => $reviews
    ]);
    exit;
}

// ════════════════════════════════════════════════════════
// POST body JSON: { user_id, apartment_id, rating, comment }
// يبحث عن Contract_id عبر: requests → contracts
// ════════════════════════════════════════════════════════
if ($method === 'POST') {
    $body         = json_decode(file_get_contents("php://input"), true);
    $user_id      = intval($body['user_id']      ?? 0);
    $apartment_id = intval($body['apartment_id'] ?? 0);
    $rating       = intval($body['rating']       ?? 0);
    $comment      = trim($body['comment']        ?? "");

    if (!$user_id || !$apartment_id || $rating < 1 || $rating > 5) {
        echo json_encode([
            "success" => false,
            "message" => "بيانات غير صحيحة — تأكد من user_id و apartment_id والتقييم (1-5)"
        ]);
        exit;
    }

    // ابحث عن contract_id للمستخدم على هذه الشقة
    $contractStmt = $pdo->prepare("
        SELECT c.id AS contract_id
        FROM contracts c
        JOIN requests rq ON c.Request_id = rq.id
        WHERE rq.apartment_id = ?
          AND rq.student_id   = ?
        LIMIT 1
    ");
    $contractStmt->execute([$apartment_id, $user_id]);
    $contract = $contractStmt->fetch(PDO::FETCH_ASSOC);

    if (!$contract) {
        echo json_encode([
            "success" => false,
            "message" => "لا يوجد عقد لهذا المستخدم على هذه الشقة"
        ]);
        exit;
    }

    $contract_id = $contract['contract_id'];

    // INSERT أو UPDATE
    $stmt = $pdo->prepare("
        INSERT INTO reviews (Contract_id, Resident_id, Evaluation, Comment)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            Evaluation = VALUES(Evaluation),
            Comment    = VALUES(Comment)
    ");
    $stmt->execute([$contract_id, $user_id, $rating, $comment]);

    echo json_encode(["success" => true, "message" => "تم حفظ تقييمك"]);
    exit;
}

echo json_encode(["success" => false, "message" => "طلب غير صالح"]);
?>