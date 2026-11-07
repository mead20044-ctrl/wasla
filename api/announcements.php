<?php
/**
 * API: الإعلانات
 * POST → إضافة إعلان جديد (الإدارة أو المعلم، والمعلم لفصوله فقط)
 * GET  → عرض الإعلانات
 *        - admin/teacher: يحتاج ?class_id=X (والمعلم لفصوله فقط)
 *        - parent: يرجع تلقائيًا إعلانات كل أبنائه
 * الرابط: /wasla/api/announcements.php
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require_once '../config/database.php';
require_once '../models/Announcement.php';
require_once '../models/Notification.php';
require_once '../middleware/auth_middleware.php';
require_once '../middleware/permissions.php';

$current_user = verifyToken();

$database = new Database();
$db = $database->connect();
$announcement = new Announcement($db);

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    verifyRole($current_user, ['admin', 'teacher']);

    $data = json_decode(file_get_contents("php://input"));

    if (empty($data->class_id) || empty($data->title)) {
        http_response_code(400);
        echo json_encode(["message" => "الرجاء تحديد الفصل وعنوان الإعلان"]);
        exit();
    }

    // المادة اختيارية بالإعلان، لكن لو انحددت لازم تكون مسندة للمعلم
    verifyPublishAccess($db, $current_user, $data->class_id, $data->subject_id ?? null, false);

    $announcement->class_id = $data->class_id;
    $announcement->subject_id = $data->subject_id ?? null;
    $announcement->created_by = $current_user->id;
    $announcement->title = $data->title;
    $announcement->content = $data->content ?? '';
    $announcement->is_urgent = $data->is_urgent ?? false;

    if ($announcement->create()) {
        // ننشئ إشعار تلقائي لكل أولياء أمور هذا الفصل
        $notification = new Notification($db);
        $notification->notifyClassParents($announcement->class_id, 'announcement', $announcement->id);

        http_response_code(201);
        echo json_encode([
            "message" => "تم نشر الإعلان بنجاح",
            "announcement" => [
                "id" => $announcement->id,
                "title" => $announcement->title
            ]
        ]);
    } else {
        http_response_code(500);
        echo json_encode(["message" => "حدث خطأ أثناء نشر الإعلان"]);
    }

} elseif ($method === 'GET') {

    if ($current_user->role === 'parent') {
        $announcements = $announcement->getAllByParent($current_user->id);
    } else {
        if (empty($_GET['class_id'])) {
            http_response_code(400);
            echo json_encode(["message" => "الرجاء تحديد class_id"]);
            exit();
        }

        verifyClassAccess($db, $current_user, $_GET['class_id']);
        $announcements = $announcement->getAllByClass($_GET['class_id']);
    }

    http_response_code(200);
    echo json_encode(["announcements" => $announcements]);

} else {
    http_response_code(405);
    echo json_encode(["message" => "الطريقة غير مدعومة"]);
}