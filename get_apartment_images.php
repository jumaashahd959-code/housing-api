<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

// باقي الكود...
include "db.php";
 
$apartmentId = $_GET['apartment_id'] ?? null;
if (!$apartmentId) {
    echo json_encode(["status" => false, "message" => "apartment_id مطلوب"]);
    exit;
}
 
// جلب الصور مع المميزات العامة للشقة
$sql = "
SELECT 
    ai.id,
    ai.apartment_id,
    ai.image_path,
    ai.image_name,
    ai.is_main,
    ai.price,
    ai.capacity,
    ai.room_type,
    GROUP_CONCAT(f.name SEPARATOR '||') AS features
FROM apartment_images ai
LEFT JOIN apartment_features af ON af.Apartment_id = ai.apartment_id
LEFT JOIN features f ON f.id = af.feature_id
WHERE ai.apartment_id = ?
GROUP BY ai.id
ORDER BY ai.is_main DESC
";
 
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $apartmentId);
$stmt->execute();
$result = $stmt->get_result();
$data = [];
 
while ($row = $result->fetch_assoc()) {
    // تحويل المميزات من string إلى array
    $row['features'] = $row['features']
        ? explode('||', $row['features'])
        : [];
    $data[] = $row;
}
 
echo json_encode(["status" => true, "data" => $data]);
?>