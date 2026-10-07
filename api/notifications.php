<?php
/**
 * API: الإشعارات
 * GET   → عرض كل إشعارات المستخدم الحالي
 * PATCH → تحديد إشعار معين كمقروء (?id=X)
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
    // كل مستخدم يشوف إشعاراته هو بس (ما يحتاج تحديد دور معين)
    $notifications = $notification->getAllByUser($current_user->id);

    http_response_code(200);
    echo json_encode(["notifications" => $notifications]);

} elseif ($method === 'PATCH') {
    if (empty($_GET['id'])) {
        http_response_code(400);
        echo json_encode(["message" => "الرجاء تحديد id الإشعار"]);
        exit();
    }

    if ($notification->markAsRead($_GET['id'], $current_user->id)) {
        http_response_code(200);
        echo json_encode(["message" => "تم تحديد الإشعار كمقروء"]);
    } else {
        http_response_code(500);
        echo json_encode(["message" => "حدث خطأ أثناء التحديث"]);
    }

} else {
    http_response_code(405);
    echo json_encode(["message" => "الطريقة غير مدعومة"]);
}
