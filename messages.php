<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Content-Type: application/json");

include 'db.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method == 'GET') {
    // جلب قائمة المحادثات
    if (isset($_GET['action']) && $_GET['action'] == 'conversations') {
        $user_id = $_GET['user_id'];

        $sql = "SELECT 
                    u.id as user_id,
                    u.name,
                    m.Message_content as last_message,
                    m.Time_of_transmission as last_time,
                    m.Sender_id
                FROM messages m
                JOIN users u ON (
                    CASE 
                        WHEN m.Sender_id = $user_id THEN u.id = m.receiver_id
                        ELSE u.id = m.Sender_id
                    END
                )
                WHERE m.id IN (
                    SELECT MAX(id) FROM messages
                    WHERE Sender_id = $user_id OR receiver_id = $user_id
                    GROUP BY LEAST(Sender_id, receiver_id), GREATEST(Sender_id, receiver_id)
                )
                ORDER BY m.Time_of_transmission DESC";

        $result = mysqli_query($conn, $sql);
        $conversations = [];

        while ($row = mysqli_fetch_assoc($result)) {
            $conversations[] = $row;
        }

        echo json_encode(['status' => true, 'data' => $conversations]);
    }

    // جلب رسائل محادثة معينة
    if (isset($_GET['action']) && $_GET['action'] == 'chat') {
        $user_id = $_GET['user_id'];
        $other_id = $_GET['other_id'];

        $sql = "SELECT m.*, u.name as sender_name 
                FROM messages m
                JOIN users u ON m.Sender_id = u.id
                WHERE (m.Sender_id = $user_id AND m.receiver_id = $other_id)
                   OR (m.Sender_id = $other_id AND m.receiver_id = $user_id)
                ORDER BY m.Time_of_transmission ASC";

        $result = mysqli_query($conn, $sql);
        $messages = [];

        while ($row = mysqli_fetch_assoc($result)) {
            $messages[] = $row;
        }

        echo json_encode(['status' => true, 'data' => $messages]);
    }
}

// إرسال رسالة جديدة
if ($method == 'POST') {
    $body = json_decode(file_get_contents("php://input"), true);

    $sender_id = $body['sender_id'];
    $receiver_id = $body['receiver_id'];
    $content = mysqli_real_escape_string($conn, $body['content']);

    $sql = "INSERT INTO messages (Sender_id, receiver_id, Message_content) 
            VALUES ($sender_id, $receiver_id, '$content')";

    if (mysqli_query($conn, $sql)) {
        echo json_encode(['status' => true, 'message' => 'تم الإرسال']);
    } else {
        echo json_encode(['status' => false, 'message' => 'فشل الإرسال']);
    }
}
?>