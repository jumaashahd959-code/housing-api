<?php
header("Content-Type: application/json");
include "db.php";

$notifications = [];

// جلب العقود النشطة التي لم يُرسل لها إشعار بعد
$sql = "
SELECT 
    c.id              AS contract_id,
    c.end_date,
    c.start_date,
    c.notification_sent,
    DATEDIFF(c.end_date, CURDATE()) AS days_remaining,
    DATEDIFF(c.end_date, c.start_date) AS contract_duration,
    r.student_id,
    r.apartment_id,
    a.building_name
FROM contracts c
JOIN requests r  ON c.Request_id = r.id
JOIN apartments a ON r.apartment_id = a.id
WHERE c.Contract_status = 'active'
  AND c.notification_sent = 0
  AND c.end_date >= CURDATE()
";

$result = mysqli_query($conn, $sql);

while ($row = mysqli_fetch_assoc($result)) {
    $daysRemaining   = (int)$row['days_remaining'];
    $duration        = (int)$row['contract_duration'];
    $studentId       = $row['student_id'];
    $contractId      = $row['contract_id'];
    $buildingName    = $row['building_name'];
    $sendNotification = false;
    $message         = '';

    // مدة أسبوع (1-7 أيام) — إشعار في اليوم الرابع من النهاية
    if ($duration <= 7 && $daysRemaining <= 4) {
        $sendNotification = true;
        $message = "عقدك في $buildingName سينتهي خلال $daysRemaining أيام. هل تريد التمديد؟";
    }
    // مدة شهر (8-30 يوم) — إشعار قبل أسبوعين
    elseif ($duration <= 30 && $daysRemaining <= 14) {
        $sendNotification = true;
        $message = "عقدك في $buildingName سينتهي خلال $daysRemaining أيام. هل تريد التمديد؟";
    }
    // مدة أكثر من شهر — إشعار قبل 15-20 يوم
    elseif ($duration > 30 && $daysRemaining <= 20) {
        $sendNotification = true;
        $message = "عقدك في $buildingName سينتهي خلال $daysRemaining أيام. هل تريد التمديد؟";
    }

    if ($sendNotification) {
        // أضف الإشعار لجدول notifications
        $insertSql = "
            INSERT INTO notifications (user_id, contract_id, message)
            VALUES ($studentId, $contractId, '$message')
        ";
        mysqli_query($conn, $insertSql);

        // علّم العقد بأن الإشعار أُرسل
        $updateSql = "
            UPDATE contracts 
            SET notification_sent = 1 
            WHERE id = $contractId
        ";
        mysqli_query($conn, $updateSql);

        $notifications[] = [
            'contract_id' => $contractId,
            'student_id'  => $studentId,
            'message'     => $message,
        ];
    }
}

echo json_encode([
    "status"        => true,
    "notifications" => $notifications,
    "count"         => count($notifications),
]);
?>