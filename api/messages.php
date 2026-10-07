<?php
/**
 * API: الرسائل
 * POST → إرسال رسالة داخل محادثة
 *        Body: { "conversation_id": 1, "content": "السلام عليكم" }
 * GET  → عرض رسائل محادثة (?conversation_id=X) وتحديد رسائل الطرف الثاني كمقروءة
 * الرابط: /wasla/api/messages.php
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require_once '../config/database.php';
require_once '../models/Conversation.php';
require_once '../models/Message.php';
require_once '../models/Notification.php';
require_once '../middleware/auth_middleware.php';

$current_user = verifyToken();

$database = new Database();
$db = $database->connect();
$conversationModel = new Conversation($db);
$message = new Message($db);

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $data = json_decode(file_get_contents("php://input"));

    if (empty($data->conversation_id) || empty(trim($data->content ?? ''))) {
        http_response_code(400);
        echo json_encode(["message" => "الرجاء تحديد المحادثة وكتابة الرسالة"]);
        exit();
    }

    $conversation = $conversationModel->getById($data->conversation_id);

    // لازم المحادثة تكون موجودة، وأنا طرف فيها
    if (!$conversation || !$conversationModel->isParticipant($conversation, $current_user->id)) {
        http_response_code(403);
        echo json_encode(["message" => "ليس لديك صلاحية على هذه المحادثة"]);
        exit();
    }

    $message->conversation_id = $data->conversation_id;
    $message->sender_id = $current_user->id;
    $message->content = $data->content;

    if ($message->create()) {
        // إشعار للطرف الثاني برسالة جديدة
        $other_id = $conversationModel->getOtherParticipantId($conversation, $current_user->id);
        $notification = new Notification($db);
        $notification->user_id = $other_id;
        $notification->content_type = 'message';
        $notification->content_id = $message->id;
        $notification->create();

        http_response_code(201);
        echo json_encode([
            "message" => "تم إرسال الرسالة",
            "sent_message" => [
                "id" => $message->id,
                "content" => $message->content
            ]
        ]);
    } else {
        http_response_code(500);
        echo json_encode(["message" => "حدث خطأ أثناء إرسال الرسالة"]);
    }

} elseif ($method === 'GET') {
    if (empty($_GET['conversation_id'])) {
        http_response_code(400);
        echo json_encode(["message" => "الرجاء تحديد conversation_id"]);
        exit();
    }

    $conversation = $conversationModel->getById($_GET['conversation_id']);

    if (!$conversation || !$conversationModel->isParticipant($conversation, $current_user->id)) {
        http_response_code(403);
        echo json_encode(["message" => "ليس لديك صلاحية على هذه المحادثة"]);
        exit();
    }

    $messages = $message->getAllByConversation($_GET['conversation_id']);

    // لما أفتح المحادثة، رسائل الطرف الثاني تصير مقروءة
    $message->markAsRead($_GET['conversation_id'], $current_user->id);

    http_response_code(200);
    echo json_encode(["messages" => $messages]);

} else {
    http_response_code(405);
    echo json_encode(["message" => "الطريقة غير مدعومة"]);
}
