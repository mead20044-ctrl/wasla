<?php
/**
 * API: الواجبات
 * POST → إضافة واجب جديد (الإدارة أو المعلم، والمعلم لفصوله ومواده فقط)
 * GET  → عرض الواجبات
 *        - admin/teacher: يحتاج ?class_id=X (والمعلم لفصوله فقط)
 *        - parent: يرجع تلقائيًا واجبات كل أبنائه
 * الرابط: /wasla/api/assignments.php
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require_once '../config/database.php';
require_once '../models/Assignment.php';
require_once '../models/Notification.php';
require_once '../middleware/auth_middleware.php';
require_once '../middleware/permissions.php';

$current_user = verifyToken();

$database = new Database();
$db = $database->connect();
$assignment = new Assignment($db);

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    verifyRole($current_user, ['admin', 'teacher']);

    $data = json_decode(file_get_contents("php://input"));

    if (empty($data->class_id) || empty($data->subject_id) || empty($data->title)) {
        http_response_code(400);
        echo json_encode(["message" => "الرجاء تحديد الفصل والمادة وعنوان الواجب"]);
        exit();
    }

    // الفصل والمادة لازم يكونون من مدرسته، والمعلم لازم يدرّسهم
    verifyPublishAccess($db, $current_user, $data->class_id, $data->subject_id, true);

    $assignment->class_id = $data->class_id;
    $assignment->subject_id = $data->subject_id;
    $assignment->created_by = $current_user->id;
    $assignment->title = $data->title;
    $assignment->description = $data->description ?? '';
    $assignment->due_date = $data->due_date ?? null;

    if ($assignment->create()) {
        $notification = new Notification($db);
        $notification->notifyClassParents($assignment->class_id, 'assignment', $assignment->id);

        http_response_code(201);
        echo json_encode([
            "message" => "تم إضافة الواجب بنجاح",
            "assignment" => [
                "id" => $assignment->id,
                "title" => $assignment->title
            ]
        ]);
    } else {
        http_response_code(500);
        echo json_encode(["message" => "حدث خطأ أثناء إضافة الواجب"]);
    }

} elseif ($method === 'GET') {

    if ($current_user->role === 'parent') {
        $assignments = $assignment->getAllByParent($current_user->id);
    } else {
        if (empty($_GET['class_id'])) {
            http_response_code(400);
            echo json_encode(["message" => "الرجاء تحديد class_id"]);
            exit();
        }

        verifyClassAccess($db, $current_user, $_GET['class_id']);
        $assignments = $assignment->getAllByClass($_GET['class_id']);
    }

    http_response_code(200);
    echo json_encode(["assignments" => $assignments]);

} else {
    http_response_code(405);
    echo json_encode(["message" => "الطريقة غير مدعومة"]);
}