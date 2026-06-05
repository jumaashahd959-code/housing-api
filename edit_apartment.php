<?php
include "db.php";
header("Content-Type: application/json");
 
if ($_SERVER["REQUEST_METHOD"] == "POST") {
 
    $apartment_id          = $_POST['apartment_id']          ?? '';
    $building_name         = $_POST['building_name']         ?? '';
    $address               = $_POST['address']               ?? '';
    $description           = $_POST['description']           ?? '';
    $neighborhood_id       = $_POST['neighborhood_id']       ?? '';
    $owner_id              = $_POST['owner_id']              ?? '';
    $area                  = $_POST['area']                  ?? '';
    $number_of_rooms       = $_POST['number_of_rooms']       ?? '';
    $type_of_accommodation = $_POST['type_of_accommodation'] ?? 'private';
 
    // التحقق من الحقول المطلوبة
    if (empty($apartment_id)) {
        echo json_encode(["status" => false, "message" => "apartment_id مطلوب"]);
        exit;
    }
    if (empty($building_name) || empty($address)) {
        echo json_encode(["status" => false, "message" => "اسم العمارة والعنوان مطلوبان"]);
        exit;
    }
    if (empty($neighborhood_id)) {
        echo json_encode(["status" => false, "message" => "يرجى اختيار الحي"]);
        exit;
    }
    if (empty($owner_id)) {
        echo json_encode(["status" => false, "message" => "owner_id مطلوب"]);
        exit;
    }
    if (empty($area)) {
        echo json_encode(["status" => false, "message" => "المنطقة مطلوبة"]);
        exit;
    }
    if (empty($number_of_rooms)) {
        echo json_encode(["status" => false, "message" => "عدد الغرف مطلوب"]);
        exit;
    }
 
    // التحقق أن الشقة تخص هذا المالك
    $check = $conn->prepare("SELECT id FROM apartments WHERE id = ? AND owner_id = ?");
    $apartment_id_int = (int)$apartment_id;
    $owner_id_int     = (int)$owner_id;
    $check->bind_param("ii", $apartment_id_int, $owner_id_int);
    $check->execute();
    $result = $check->get_result();
    if ($result->num_rows === 0) {
        echo json_encode(["status" => false, "message" => "الشقة غير موجودة أو لا تملك صلاحية تعديلها"]);
        exit;
    }
    $check->close();
 
    $number_of_rooms_int = (int)$number_of_rooms;
    $neighborhood_id_int = (int)$neighborhood_id;
 
    $stmt = $conn->prepare("
        UPDATE apartments SET
            building_name         = ?,
            address               = ?,
            description           = ?,
            neighborhood_id       = ?,
            area                  = ?,
            number_of_rooms       = ?,
            Type_of_accommodation = ?
        WHERE id = ? AND owner_id = ?
    ");
 
    // s=building_name, s=address, s=description, i=neighborhood_id,
    // s=area, i=number_of_rooms, s=type, i=apartment_id, i=owner_id
    $stmt->bind_param(
        "sssisisii",
        $building_name,
        $address,
        $description,
        $neighborhood_id_int,
        $area,
        $number_of_rooms_int,
        $type_of_accommodation,
        $apartment_id_int,
        $owner_id_int
    );
 
    if ($stmt->execute()) {
        if ($stmt->affected_rows >= 0) {
            echo json_encode([
                "status"  => true,
                "message" => "تم تحديث الشقة بنجاح"
            ]);
        } else {
            echo json_encode([
                "status"  => false,
                "message" => "لم يتم تحديث أي بيانات"
            ]);
        }
    } else {
        echo json_encode([
            "status"  => false,
            "message" => $stmt->error
        ]);
    }
 
    $stmt->close();
}
?>