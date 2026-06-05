<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");
 
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }
 
include "db.php";
 
$owner_id = intval($_GET['owner_id'] ?? 0);
 
if (!$owner_id) {
    echo json_encode(["status" => false, "message" => "owner_id مطلوب"]);
    exit;
}
 
$base_url = "http://localhost/housing_api/uploads/";
 
$sql = "SELECT * FROM apartments WHERE owner_id = '$owner_id' ORDER BY id DESC";
$result = mysqli_query($conn, $sql);
 
if (!$result) {
    echo json_encode(["status" => false, "message" => mysqli_error($conn)]);
    exit;
}
 
$data = [];
while ($row = mysqli_fetch_assoc($result)) {
    $apt_id = $row['id'];
 
    // جلب الصور
    $img_res = mysqli_query($conn,
        "SELECT image_path FROM apartment_images WHERE apartment_id = $apt_id ORDER BY is_main DESC");
    $images = [];
    while ($img = mysqli_fetch_assoc($img_res)) {
        $images[] = $base_url . $img['image_path'];
    }
    $row['image_path'] = count($images) > 0 ? $images[0] : '';
    $row['images'] = $images;
 
    // جلب الغرف
    $rooms_res = mysqli_query($conn,
        "SELECT * FROM rooms WHERE apartment_id = $apt_id ORDER BY room_number");
    $rooms = [];
    while ($room = mysqli_fetch_assoc($rooms_res)) {
        $room['image_url'] = !empty($room['image_url'])
            ? $base_url . $room['image_url']
            : '';
        $rooms[] = $room;
    }
    $row['rooms'] = $rooms;
    $row['available_rooms'] = count(array_filter($rooms, fn($r) => $r['is_available'] === 'available'));
    $row['total_rooms'] = count($rooms);
 
    $data[] = $row;
}
 
echo json_encode(["status" => true, "data" => $data]);
?>