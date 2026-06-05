<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Content-Type: application/json");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");

include "db.php";

$base_url = "http://localhost/housing_api/uploads/";

$sql = "SELECT a.*, 
               n.latitude, 
               n.longitude, 
               n.distance_from_university AS distance_km
        FROM apartments a
        LEFT JOIN neighborhoods n ON a.neighborhood_id = n.id";
$result = mysqli_query($conn, $sql);
$data = array();

while ($row = mysqli_fetch_assoc($result)) {
    $apt_id = $row['id'];

    // جلب الصور
    $img_res = mysqli_query($conn, "SELECT image_path FROM apartment_images WHERE apartment_id = $apt_id ORDER BY is_main DESC");
    $images = array();
    while ($img = mysqli_fetch_assoc($img_res)) {
        $images[] = $base_url . $img['image_path'];
    }
    $row['image_path'] = count($images) > 0 ? $images[0] : '';
    $row['images'] = $images;

    // جلب الغرف
    $rooms_res = mysqli_query($conn, "SELECT * FROM rooms WHERE apartment_id = $apt_id ORDER BY room_number");
    $rooms = array();
    while ($room = mysqli_fetch_assoc($rooms_res)) {
        $room['image_url'] = !empty($room['image_url'])
            ? $base_url . $room['image_url']
            : '';
        $rooms[] = $room;
    }
    $row['rooms'] = $rooms;

    $data[] = $row;
}

echo json_encode([
    "status" => true,
    "data"   => $data
]);
?>