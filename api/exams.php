<?php
/**
 * API: الاختبارات
 * POST → إضافة اختبار جديد (الإدارة أو المعلم، والمعلم لفصوله ومواده فقط)
 * GET  → عرض الاختبارات
 *        - admin/teacher: يحتاج ?class_id=X (والمعلم لفصوله فقط)
 *        - parent: يرجع تلقائيًا اختبارات كل أبنائه
 * الرابط: /wasla/api/exams.php
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require_once '../config/database.php';
require_once '../models/Exam.php';
require_once '../models/Notification.php';
require_once '../middleware/auth_middleware.php';
require_once '../middleware/permissions.php';

$current_user = verifyToken();

$database = new Database();
$db = $database->connect();
$exam = new Exam($db);

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    verifyRole($current_user, ['admin', 'teacher']);

    $data = json_decode(file_get_contents("php://input"));

    if (empty($data->class_id) || empty($data->subject_id) || empty($data->title)) {
        http_response_code(400);
        echo json_encode(["message" => "الرجاء تحديد الفصل والمادة وعنوان الاختبار"]);
        exit();
    }

    // الفصل والمادة لازم يكونون من مدرسته، والمعلم لازم يدرّسهم
    verifyPublishAccess($db, $current_user, $data->class_id, $data->subject_id, true);

    $exam->class_id = $data->class_id;
    $exam->subject_id = $data->subject_id;
    $exam->created_by = $current_user->id;
    $exam->title = $data->title;
    $exam->exam_date = $data->exam_date ?? null;
    $exam->exam_time = $data->exam_time ?? null;
    $exam->scope = $data->scope ?? '';

    if ($exam->create()) {
        $notification = new Notification($db);
        $notification->notifyClassParents($exam->class_id, 'exam', $exam->id);

        http_response_code(201);
        echo json_encode([
            "message" => "تم إضافة الاختبار بنجاح",
            "exam" => [
                "id" => $exam->id,
                "title" => $exam->title
            ]
        ]);
    } else {
        http_response_code(500);
        echo json_encode(["message" => "حدث خطأ أثناء إضافة الاختبار"]);
    }

} elseif ($method === 'GET') {

    if ($current_user->role === 'parent') {
        $exams = $exam->getAllByParent($current_user->id);
    } else {
        if (empty($_GET['class_id'])) {
            http_response_code(400);
            echo json_encode(["message" => "الرجاء تحديد class_id"]);
            exit();
        }

        verifyClassAccess($db, $current_user, $_GET['class_id']);
        $exams = $exam->getAllByClass($_GET['class_id']);
    }

    http_response_code(200);
    echo json_encode(["exams" => $exams]);

} else {
    http_response_code(405);
    echo json_encode(["message" => "الطريقة غير مدعومة"]);
}