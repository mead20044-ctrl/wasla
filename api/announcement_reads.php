<?php
/**
 * API: «تم الاطلاع» على الإعلانات
 * POST { announcement_id } (ولي الأمر)
 *      → تسجيل إنه اطلع على الإعلان
 * GET (ولي الأمر)
 *      → أرقام الإعلانات اللي اطلع عليها: { read_ids: [..] }
 * GET ?announcement_id=X (الإدارة أو المعلم)
 *      → من اطلع ومن لم يطّلع من أولياء أمور فصل الإعلان
 *        (والمعلم لفصوله فقط)
 * الرابط: /wasla/api/announcement_reads.php
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require_once '../config/database.php';
require_once '../models/AnnouncementRead.php';
require_once '../middleware/auth_middleware.php';
require_once '../middleware/permissions.php';

$current_user = verifyToken();

$database = new Database();
$db = $database->connect();
$reads = new AnnouncementRead($db);

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    verifyRole($current_user, ['parent']);

    $data = json_decode(file_get_contents("php://input"));

    if (empty($data->announcement_id)) {
        http_response_code(400);
        echo json_encode(["message" => "الرجاء تحديد الإعلان"]);
        exit();
    }

    $announcement = $reads->findAnnouncement($data->announcement_id);

    if (!$announcement) {
        denyAccess(404, "الإعلان غير موجود");
    }

    // لازم يكون له ابن بفصل الإعلان
    if (!$reads->parentHasChildInClass($current_user->id, $announcement['class_id'])) {
        denyAccess(403, "هذا الإعلان ليس لفصل أحد أبنائك");
    }

    if ($reads->markRead($announcement['id'], $current_user->id)) {
        http_response_code(200);
        echo json_encode(["message" => "تم تسجيل اطلاعك على الإعلان"]);
    } else {
        http_response_code(500);
        echo json_encode(["message" => "حدث خطأ أثناء التسجيل"]);
    }

} elseif ($method === 'GET') {

    if ($current_user->role === 'parent') {
        http_response_code(200);
        echo json_encode(["read_ids" => $reads->getReadIdsByParent($current_user->id)]);
        exit();
    }

    // الإدارة والمعلم
    if (empty($_GET['announcement_id'])) {
        http_response_code(400);
        echo json_encode(["message" => "الرجاء تحديد announcement_id"]);
        exit();
    }

    $announcement = $reads->findAnnouncement($_GET['announcement_id']);

    if (!$announcement) {
        denyAccess(404, "الإعلان غير موجود");
    }

    // الفصل من مدرسته، والمعلم لازم يدرّس هذا الفصل
    verifyClassAccess($db, $current_user, $announcement['class_id']);

    $parents = $reads->getSummary($announcement['id'], $announcement['class_id']);

    $read_count = 0;

    foreach ($parents as $parent) {
        if ($parent['read_at'] !== null) {
            $read_count++;
        }
    }

    http_response_code(200);
    echo json_encode([
        "announcement" => [
            "id" => $announcement['id'],
            "title" => $announcement['title'],
            "is_urgent" => $announcement['is_urgent']
        ],
        "total" => count($parents),
        "read_count" => $read_count,
        "parents" => $parents
    ]);

} else {
    http_response_code(405);
    echo json_encode(["message" => "الطريقة غير مدعومة"]);
}