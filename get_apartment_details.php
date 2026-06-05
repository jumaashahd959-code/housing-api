<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Content-Type: application/json");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
 
include "db.php";
 
$base_url     = "http://localhost/housing_api/uploads/";
$apartment_id = intval($_GET['id'] ?? 0);
 
// ── بيانات الشقة + إحداثيات الحي ──
$sql = "
    SELECT 
        a.*,
        n.latitude,
        n.longitude,
        n.distance_from_university,
        n.name AS neighborhood_name
    FROM apartments a
    LEFT JOIN neighborhoods n ON a.neighborhood_id = n.id
    WHERE a.id = $apartment_id
    LIMIT 1
";
$apartment_res = mysqli_query($conn, $sql);
$apartment     = mysqli_fetch_assoc($apartment_res);
 
// ── الغرف مع صورة كل غرفة ──
$rooms_res = mysqli_query($conn,
    "SELECT * FROM rooms WHERE apartment_id = $apartment_id ORDER BY room_number");
$rooms = [];
while ($room = mysqli_fetch_assoc($rooms_res)) {
    $room['image_url'] = !empty($room['image_url'])
        ? $base_url . $room['image_url']
        : '';
    $rooms[] = $room;
}
 
// ── كل صور الشقة ──
$images_res = mysqli_query($conn,
    "SELECT * FROM apartment_images WHERE apartment_id = $apartment_id ORDER BY is_main DESC");
$images = [];
while ($row = mysqli_fetch_assoc($images_res)) {
    $row['image_url'] = $base_url . $row['image_path'];
    $images[] = $row;
}
 
echo json_encode([
    "apartment" => $apartment,
    "rooms"     => $rooms,
    "images"    => $images,
]);
?>
