<?php
/**
 * API: الإشعارات
 * GET   → عرض إشعارات المستخدم الحالي (مع عنوان المحتوى)
 * PATCH → ?id=X لتحديد إشعار كمقروء، أو ?all=1 لتحديد الكل
 * الرابط: /wasla/api/notifications.php
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, PATCH");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require_once '../config/database.php';
require_once '../models/Notification.php';
require_once '../middleware/auth_middleware.php';

$current_user = verifyToken();

$database = new Database();
$db = $database->connect();
$notification = new Notification($db);

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $notifications = $notification->getAllByUserDetailed($current_user->id);

    http_response_code(200);
    echo json_encode(["notifications" => $notifications]);

} elseif ($method === 'PATCH') {
    if (!empty($_GET['all'])) {
        $notification->markAllAsRead($current_user->id);

        http_response_code(200);
        echo json_encode(["message" => "تم تحديد كل الإشعارات كمقروءة"]);

    } elseif (!empty($_GET['id'])) {
        $notification->markAsRead($_GET['id'], $current_user->id);

        http_response_code(200);
        echo json_encode(["message" => "تم تحديد الإشعار كمقروء"]);

    } else {
        http_response_code(400);
        echo json_encode(["message" => "الرجاء تحديد id الإشعار أو all=1"]);
    }

} else {
    http_response_code(405);
    echo json_encode(["message" => "الطريقة غير مدعومة"]);
}