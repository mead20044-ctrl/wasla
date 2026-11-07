<?php
/**
 * API: ربط المعلم بفصوله ومواده
 * GET    → الإدارة: كل ارتباطات المدرسة (أو ?teacher_id=X لمعلم معين)
 *          المعلم: ارتباطاته هو فقط
 * POST   → إضافة ارتباط جديد (الإدارة فقط): { teacher_id, class_id, subject_id }
 * DELETE → حذف ارتباط (الإدارة فقط): ?id=X
 * الرابط: /wasla/api/teacher_assignments.php
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, DELETE");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require_once '../config/database.php';
require_once '../models/TeacherSubject.php';
require_once '../middleware/auth_middleware.php';

$current_user = verifyToken();
verifyRole($current_user, ['admin', 'teacher']);

if (empty($current_user->school_id)) {
    http_response_code(400);
    echo json_encode(["message" => "الحساب غير مرتبط بمدرسة"]);
    exit();
}

$database = new Database();
$db = $database->connect();
$teaching = new TeacherSubject($db);

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if ($current_user->role === 'teacher') {
        // المعلم يشوف ارتباطاته بس
        $teacher_id = $current_user->id;
    } else {
        $teacher_id = !empty($_GET['teacher_id']) ? $_GET['teacher_id'] : null;
    }

    $rows = $teaching->getAllBySchool($current_user->school_id, $teacher_id);

    http_response_code(200);
    echo json_encode(["teaching" => $rows]);

} elseif ($method === 'POST') {
    verifyRole($current_user, ['admin']);

    $data = json_decode(file_get_contents("php://input"));

    if (empty($data->teacher_id) || empty($data->class_id) || empty($data->subject_id)) {
        http_response_code(400);
        echo json_encode(["message" => "الرجاء تحديد المعلم والفصل والمادة"]);
        exit();
    }

    if (!$teaching->teacherInSchool($data->teacher_id, $current_user->school_id)) {
        http_response_code(404);
        echo json_encode(["message" => "المعلم غير موجود بهذه المدرسة"]);
        exit();
    }

    if (!$teaching->classInSchool($data->class_id, $current_user->school_id)) {
        http_response_code(404);
        echo json_encode(["message" => "الفصل غير موجود بهذه المدرسة"]);
        exit();
    }

    if (!$teaching->subjectInSchool($data->subject_id, $current_user->school_id)) {
        http_response_code(404);
        echo json_encode(["message" => "المادة غير موجودة بهذه المدرسة"]);
        exit();
    }

    if ($teaching->exists($data->teacher_id, $data->class_id, $data->subject_id)) {
        http_response_code(409);
        echo json_encode(["message" => "هذا الارتباط موجود مسبقًا"]);
        exit();
    }

    if ($teaching->create($data->teacher_id, $data->class_id, $data->subject_id)) {
        http_response_code(201);
        echo json_encode(["message" => "تم ربط المعلم بالفصل والمادة"]);
    } else {
        http_response_code(500);
        echo json_encode(["message" => "حدث خطأ أثناء الربط"]);
    }

} elseif ($method === 'DELETE') {
    verifyRole($current_user, ['admin']);

    if (empty($_GET['id'])) {
        http_response_code(400);
        echo json_encode(["message" => "الرجاء تحديد id الارتباط"]);
        exit();
    }

    if ($teaching->delete($_GET['id'], $current_user->school_id) > 0) {
        http_response_code(200);
        echo json_encode(["message" => "تم حذف الارتباط"]);
    } else {
        http_response_code(404);
        echo json_encode(["message" => "الارتباط غير موجود"]);
    }

} else {
    http_response_code(405);
    echo json_encode(["message" => "الطريقة غير مدعومة"]);
}